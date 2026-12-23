<?php

namespace App\Libraries;

/**
 * Connecteur MVola (Telma, Madagascar) — API « Merchant Pay » 1.0.0.
 *
 * Flux : jeton OAuth (POST /token, client_credentials, scope EXT_INT_MVOLA_SCOPE) -> demande de paiement
 * (POST /mvola/mm/transactions/type/merchantpay/1.0.0/) : le client valide sur son téléphone avec son code MVola ->
 * statut revérifié (GET …/status/{serverCorrelationId}) ; MVola rappelle aussi l'URL de notification (PUT).
 *
 * Réglages (Admin › Paramètres › Madagascar, sinon .env) :
 *   mvola_consumer_key / mvola.consumerKey      clé du portail développeur MVola
 *   mvola_consumer_secret / mvola.consumerSecret
 *   mvola_merchant / mvola.merchant             numéro MVola marchand (ex. 0343500004)
 *   mvola_partner / mvola.partner               nom de la société (50 caractères max.)
 *   mvola_sandbox / mvola.sandbox               1 = https://devapi.mvola.mg, 0 = https://api.mvola.mg
 */
class Mvola implements PaymentGateway
{
    use MgGatewayConfig;

    private const PATH = '/mvola/mm/transactions/type/merchantpay/1.0.0';

    public function name(): string
    {
        return 'mvola';
    }

    public function label(): string
    {
        return 'MVola';
    }

    public function methods(): array
    {
        return [['id' => 'MVOLA', 'label' => 'MVola', 'desc' => '', 'icon' => '🟡', 'countries' => ['MG'], 'group' => 'main']];
    }

    public function configured(): bool
    {
        return $this->cfg('consumer_key') !== '' && $this->cfg('consumer_secret') !== '' && $this->cfg('merchant') !== '';
    }

    private function base(): string
    {
        return $this->cfg('sandbox', '1') === '1' ? 'https://devapi.mvola.mg' : 'https://api.mvola.mg';
    }

    public function charge(float $xaf, string $localCurrency): array
    {
        return [self::toMga($xaf), 'MGA'];
    }

    private function token(): string
    {
        $ck = 'mvola_tok_' . md5($this->base() . $this->cfg('consumer_key'));
        $t = self::cacheGet($ck);
        if ($t !== '') {
            return $t;
        }
        $r = self::http('POST', $this->base() . '/token', 'grant_type=client_credentials&scope=EXT_INT_MVOLA_SCOPE', [
            'Authorization: Basic ' . base64_encode($this->cfg('consumer_key') . ':' . $this->cfg('consumer_secret')),
            'Content-Type: application/x-www-form-urlencoded', 'Cache-Control: no-cache',
        ]);
        $tok = (string) ($r['json']['access_token'] ?? '');
        if ($tok !== '') {
            self::cachePut($ck, $tok, max(60, (int) ($r['json']['expires_in'] ?? 3600) - 120));
        }
        return $tok;
    }

    private function headers(string $tok, ?string $callback = null): array
    {
        $h = [
            'Authorization: Bearer ' . $tok, 'Version: 1.0', 'X-CorrelationID: ' . bin2hex(random_bytes(12)),
            'UserLanguage: ' . (cur_lang() === 'mg' ? 'MG' : 'FR'), 'UserAccountIdentifier: msisdn;' . self::localMsisdn($this->cfg('merchant')),
            'partnerName: ' . $this->partner(), 'Content-Type: application/json', 'Accept: application/json', 'Cache-Control: no-cache',
        ];
        if ($callback !== null) {
            $h[] = 'X-Callback-URL: ' . $callback;
        }
        return $h;
    }

    /** Nom de la société : lettres, chiffres, espace et - . _ , seulement (règle MVola), 50 caractères max. */
    private function partner(): string
    {
        $n = preg_replace('/[^A-Za-z0-9 \-._,]/', '', $this->cfg('partner', 'Ekiee')) ?: 'Ekiee';
        return mb_substr($n, 0, 50);
    }

    public function collect(float $amount, string $currency, string $phone, string $countryIso, string $operator, string $description, string $externalRef): array
    {
        $tok = $this->token();
        if ($tok === '') {
            return ['ok' => false, 'error' => 'MVola : authentification refusée (clés du portail développeur ?)'];
        }
        $body = [
            'amount' => (string) (int) round($amount), 'currency' => 'Ar',
            'descriptionText' => mb_substr(preg_replace('/[^A-Za-z0-9 \-._,]/', '', $description) ?: 'Ekiee', 0, 50),
            'requestingOrganisationTransactionReference' => $externalRef, 'originalTransactionReference' => $externalRef,
            'requestDate' => gmdate('Y-m-d\TH:i:s.v\Z'),
            'debitParty' => [['key' => 'msisdn', 'value' => self::localMsisdn($phone)]],
            'creditParty' => [['key' => 'msisdn', 'value' => self::localMsisdn($this->cfg('merchant'))]],
            'metadata' => [['key' => 'partnerName', 'value' => $this->partner()]],
        ];
        $r = self::http('POST', $this->base() . self::PATH . '/', json_encode($body), $this->headers($tok, self::notifyUrl($externalRef)));
        $sid = (string) ($r['json']['serverCorrelationId'] ?? '');
        if (! $r['ok'] || $sid === '') {
            return ['ok' => false, 'error' => 'MVola : ' . self::errorText($r)];
        }
        return ['ok' => true, 'reference' => $sid, 'ussd_code' => null, 'operator' => 'MVOLA', 'error' => ''];
    }

    public function status(string $reference, string $externalRef): ?array
    {
        if ($reference === '' || ($tok = $this->token()) === '') {
            return null;
        }
        $r = self::http('GET', $this->base() . self::PATH . '/status/' . rawurlencode($reference), null, $this->headers($tok));
        $s = strtolower((string) ($r['json']['status'] ?? ''));
        if (! $r['ok'] || $s === '') {
            return null;
        }
        return ['status' => $s === 'completed' ? 'SUCCESSFUL' : ($s === 'failed' ? 'FAILED' : 'PENDING'), 'amount' => null, 'reason' => $s === 'failed' ? 'MVola : paiement refusé ou annulé' : null];
    }

    public function verifyWebhook(string $rawBody, \CodeIgniter\HTTP\IncomingRequest $req, array $params): bool
    {
        return true; // pas de signature côté MVola : le statut est de toute façon revérifié par status()
    }
}
