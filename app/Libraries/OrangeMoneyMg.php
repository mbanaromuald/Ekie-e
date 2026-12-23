<?php

namespace App\Libraries;

/**
 * Connecteur Orange Money Madagascar — API « Orange Money Web Payment » (developer.orange.com).
 *
 * Flux : jeton OAuth (POST https://api.orange.com/oauth/v3/token, en-tête « Authorization: Basic … » fourni par Orange)
 * -> création du paiement (POST /orange-money-webpay/{pays}/v1/webpayment -> payment_url, pay_token) -> le pro est redirigé
 * vers la page Orange Money et valide avec son code -> retour sur le site + notification -> statut TOUJOURS revérifié
 * (POST /orange-money-webpay/{pays}/v1/transactionstatus avec order_id, amount, pay_token).
 *
 * Réglages (Admin › Paramètres › Madagascar, sinon .env) :
 *   orangemg_auth_header / orangemg.authHeader     en-tête d'autorisation complet donné par Orange (« Basic xxxx »)
 *   orangemg_merchant_key / orangemg.merchantKey   clé marchand
 *   orangemg_sandbox / orangemg.sandbox            1 = environnement « dev » (devise de test OUV), 0 = production Madagascar (MGA)
 */
class OrangeMoneyMg implements PaymentGateway
{
    use MgGatewayConfig;

    public function name(): string
    {
        return 'orangemg';
    }

    public function label(): string
    {
        return 'Orange Money Madagascar';
    }

    public function methods(): array
    {
        return [['id' => 'ORANGE_MG', 'label' => 'Orange Money', 'desc' => '', 'icon' => '🟠', 'countries' => ['MG'], 'group' => 'main']];
    }

    public function configured(): bool
    {
        return $this->cfg('auth_header') !== '' && $this->cfg('merchant_key') !== '';
    }

    private function sandbox(): bool
    {
        return $this->cfg('sandbox', '1') === '1';
    }

    private function api(string $op): string
    {
        return 'https://api.orange.com/orange-money-webpay/' . ($this->sandbox() ? 'dev' : 'mg') . '/v1/' . $op;
    }

    public function charge(float $xaf, string $localCurrency): array
    {
        return [self::toMga($xaf), 'MGA'];
    }

    private function token(): string
    {
        $ck = 'orangemg_tok_' . md5($this->cfg('auth_header'));
        $t = self::cacheGet($ck);
        if ($t !== '') {
            return $t;
        }
        $auth = $this->cfg('auth_header');
        $auth = stripos($auth, 'basic ') === 0 ? $auth : 'Basic ' . $auth;
        $r = self::http('POST', 'https://api.orange.com/oauth/v3/token', 'grant_type=client_credentials', ['Authorization: ' . $auth, 'Content-Type: application/x-www-form-urlencoded', 'Accept: application/json']);
        $tok = (string) ($r['json']['access_token'] ?? '');
        if ($tok !== '') {
            self::cachePut($ck, $tok, max(60, (int) ($r['json']['expires_in'] ?? 3600) - 120));
        }
        return $tok;
    }

    private function headers(string $tok): array
    {
        return ['Authorization: Bearer ' . $tok, 'Content-Type: application/json', 'Accept: application/json'];
    }

    public function collect(float $amount, string $currency, string $phone, string $countryIso, string $operator, string $description, string $externalRef): array
    {
        $tok = $this->token();
        if ($tok === '') {
            return ['ok' => false, 'error' => 'Orange Money : authentification refusée (en-tête d\'autorisation ?)'];
        }
        $back = base_url('pro-area/pay/' . $externalRef);
        $body = [
            'merchant_key' => $this->cfg('merchant_key'), 'currency' => $this->sandbox() ? 'OUV' : 'MGA', 'order_id' => $externalRef,
            'amount' => (int) round($amount), 'return_url' => $back, 'cancel_url' => $back, 'notif_url' => self::notifyUrl($externalRef),
            'lang' => cur_lang() === 'en' ? 'en' : 'fr', 'reference' => mb_substr($description, 0, 30),
        ];
        $r = self::http('POST', $this->api('webpayment'), json_encode($body), $this->headers($tok));
        $url = (string) ($r['json']['payment_url'] ?? '');
        $pay = (string) ($r['json']['pay_token'] ?? '');
        if (! $r['ok'] || $url === '' || $pay === '') {
            return ['ok' => false, 'error' => 'Orange Money : ' . self::errorText($r)];
        }
        // gateway_reference = pay_token : indispensable pour revérifier le statut
        return ['ok' => true, 'reference' => $pay, 'ussd_code' => null, 'operator' => 'ORANGE_MG', 'redirect_url' => $url, 'error' => ''];
    }

    public function status(string $reference, string $externalRef): ?array
    {
        if ($reference === '' || ($tok = $this->token()) === '') {
            return null;
        }
        $amount = (float) (\Config\Database::connect()->table('payments')->select('amount')->where('external_reference', $externalRef)->get()->getRow('amount') ?? 0);
        $r = self::http('POST', $this->api('transactionstatus'), json_encode(['order_id' => $externalRef, 'amount' => (int) round($amount), 'pay_token' => $reference]), $this->headers($tok));
        $s = strtoupper((string) ($r['json']['status'] ?? ''));
        if (! $r['ok'] || $s === '') {
            return null;
        }
        if ($s === 'SUCCESS') {
            return ['status' => 'SUCCESSFUL', 'amount' => null, 'reason' => null];
        }
        return in_array($s, ['FAILED', 'EXPIRED'], true) ? ['status' => 'FAILED', 'amount' => null, 'reason' => 'Orange Money : ' . strtolower($s)] : ['status' => 'PENDING', 'amount' => null, 'reason' => null];
    }

    public function verifyWebhook(string $rawBody, \CodeIgniter\HTTP\IncomingRequest $req, array $params): bool
    {
        return true; // la notification n'est qu'un signal : le statut est revérifié par status() avec le pay_token
    }
}
