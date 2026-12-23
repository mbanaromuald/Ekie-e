<?php

namespace App\Libraries;

/**
 * Connecteur Airtel Money Madagascar — API Airtel Africa (developers.airtel.africa), produit « Collection ».
 *
 * Flux : jeton OAuth (POST /auth/oauth2/token, client_credentials) -> demande de paiement poussée sur le téléphone
 * (POST /merchant/v1/payments/, en-têtes X-Country: MG, X-Currency: MGA) : le client valide avec son code Airtel Money ->
 * statut revérifié (GET /standard/v1/payments/{id}) : TS = réussi, TF/TE = échoué, autre = en cours.
 *
 * Réglages (Admin › Paramètres › Madagascar, sinon .env) :
 *   airtelmg_client_id / airtelmg.clientId
 *   airtelmg_client_secret / airtelmg.clientSecret
 *   airtelmg_sandbox / airtelmg.sandbox     1 = https://openapiuat.airtel.africa, 0 = https://openapi.airtel.africa
 */
class AirtelMoneyMg implements PaymentGateway
{
    use MgGatewayConfig;

    public function name(): string
    {
        return 'airtelmg';
    }

    public function label(): string
    {
        return 'Airtel Money Madagascar';
    }

    public function methods(): array
    {
        return [['id' => 'AIRTEL_MG', 'label' => 'Airtel Money', 'desc' => '', 'icon' => '🔴', 'countries' => ['MG'], 'group' => 'main']];
    }

    public function configured(): bool
    {
        return $this->cfg('client_id') !== '' && $this->cfg('client_secret') !== '';
    }

    private function base(): string
    {
        return $this->cfg('sandbox', '1') === '1' ? 'https://openapiuat.airtel.africa' : 'https://openapi.airtel.africa';
    }

    public function charge(float $xaf, string $localCurrency): array
    {
        return [self::toMga($xaf), 'MGA'];
    }

    private function token(): string
    {
        $ck = 'airtelmg_tok_' . md5($this->base() . $this->cfg('client_id'));
        $t = self::cacheGet($ck);
        if ($t !== '') {
            return $t;
        }
        $r = self::http('POST', $this->base() . '/auth/oauth2/token', json_encode(['client_id' => $this->cfg('client_id'), 'client_secret' => $this->cfg('client_secret'), 'grant_type' => 'client_credentials']), ['Content-Type: application/json', 'Accept: */*']);
        $tok = (string) ($r['json']['access_token'] ?? '');
        if ($tok !== '') {
            self::cachePut($ck, $tok, max(60, (int) ($r['json']['expires_in'] ?? 180) - 30));
        }
        return $tok;
    }

    private function headers(string $tok): array
    {
        return ['Authorization: Bearer ' . $tok, 'Content-Type: application/json', 'Accept: */*', 'X-Country: MG', 'X-Currency: MGA'];
    }

    public function collect(float $amount, string $currency, string $phone, string $countryIso, string $operator, string $description, string $externalRef): array
    {
        $tok = $this->token();
        if ($tok === '') {
            return ['ok' => false, 'error' => 'Airtel Money : authentification refusée (client_id / client_secret ?)'];
        }
        $body = [
            'reference' => mb_substr($description, 0, 64),
            'subscriber' => ['country' => 'MG', 'currency' => 'MGA', 'msisdn' => ltrim(self::localMsisdn($phone), '0')], // numéro sans indicatif ni 0
            'transaction' => ['amount' => (int) round($amount), 'country' => 'MG', 'currency' => 'MGA', 'id' => $externalRef],
        ];
        $r = self::http('POST', $this->base() . '/merchant/v1/payments/', json_encode($body), $this->headers($tok));
        $ok = $r['ok'] && (($r['json']['status']['success'] ?? false) === true || ($r['json']['status']['success'] ?? '') === 'true');
        if (! $ok) {
            return ['ok' => false, 'error' => 'Airtel Money : ' . self::errorText($r)];
        }
        // L'identifiant de suivi Airtel est l'id de transaction que nous avons fourni.
        return ['ok' => true, 'reference' => $externalRef, 'ussd_code' => null, 'operator' => 'AIRTEL_MG', 'error' => ''];
    }

    public function status(string $reference, string $externalRef): ?array
    {
        if (($tok = $this->token()) === '') {
            return null;
        }
        $r = self::http('GET', $this->base() . '/standard/v1/payments/' . rawurlencode($externalRef), null, $this->headers($tok));
        $s = strtoupper((string) ($r['json']['data']['transaction']['status'] ?? ''));
        if (! $r['ok'] || $s === '') {
            return null;
        }
        if ($s === 'TS') {
            return ['status' => 'SUCCESSFUL', 'amount' => null, 'reason' => null];
        }
        return in_array($s, ['TF', 'TE'], true)
            ? ['status' => 'FAILED', 'amount' => null, 'reason' => 'Airtel Money : ' . (string) ($r['json']['data']['transaction']['message'] ?? $s)]
            : ['status' => 'PENDING', 'amount' => null, 'reason' => null];
    }

    public function verifyWebhook(string $rawBody, \CodeIgniter\HTTP\IncomingRequest $req, array $params): bool
    {
        return true; // signal seulement : le statut est revérifié par status()
    }
}
