<?php

namespace App\Libraries;

/**
 * Connecteur WorldMobile Money (https://worldmobile.money) — agrégateur Mobile Money (50+ pays).
 *
 * ⚠ La documentation de l'API n'est pas publique : elle est remise après validation du compte marchand.
 * Ce connecteur est donc entièrement paramétrable dans .env (URL, authentification, chemins, signature du webhook).
 * Il suit le schéma REST habituel des agrégateurs ; à ajuster avec la documentation fournie par WorldMobile Money :
 *
 *   wmm.baseUrl         = 'https://…'            URL racine de l'API
 *   wmm.apiKey          = '…'   wmm.apiSecret = '…'
 *   wmm.authScheme      = Bearer | Basic | none   (none : la clé est envoyée telle quelle dans l'en-tête wmm.authHeader)
 *   wmm.authHeader      = Authorization
 *   wmm.collectPath     = '/payments/collect'     (POST JSON)
 *   wmm.statusPath      = '/payments/{reference}' (GET ; {reference} est remplacé)
 *   wmm.webhookSecret   = '…'  wmm.signatureHeader = X-Signature   (HMAC-SHA256 du corps, hexadécimal)
 *   wmm.extra           = '{"merchant_id":"…"}'   champs JSON supplémentaires à envoyer à la collecte
 */
class WorldMobileMoney implements PaymentGateway
{
    private const OK = ['SUCCESSFUL', 'SUCCESS', 'SUCCEEDED', 'COMPLETED', 'PAID', 'APPROVED', 'CONFIRMED'];
    private const KO = ['FAILED', 'FAILURE', 'CANCELLED', 'CANCELED', 'EXPIRED', 'REJECTED', 'DECLINED', 'ERROR', 'TIMEOUT'];

    public function name(): string
    {
        return 'wmm';
    }

    public function label(): string
    {
        return 'WorldMobile Money';
    }

    /** Modes de paiement : liste JSON dans .env (wmm.methods) ou liste par défaut. */
    public function methods(): array
    {
        $cfg = json_decode($this->cfg('methods', ''), true);
        if (is_array($cfg) && $cfg) {
            return array_map(static fn ($x) => ['id' => (string) ($x['id'] ?? ''), 'label' => (string) ($x['label'] ?? $x['id'] ?? ''), 'desc' => '', 'icon' => '📲', 'countries' => $x['countries'] ?? null, 'group' => 'main'], $cfg);
        }
        return [
            ['id' => '', 'label' => 'pm.auto', 'desc' => 'pm.auto_d', 'icon' => '📲', 'countries' => null, 'group' => 'main'],
            ['id' => 'MTN', 'label' => 'MTN Mobile Money', 'desc' => '', 'icon' => '🟡', 'countries' => null, 'group' => 'main'],
            ['id' => 'ORANGE', 'label' => 'Orange Money', 'desc' => '', 'icon' => '🟠', 'countries' => null, 'group' => 'main'],
            ['id' => 'AIRTEL', 'label' => 'Airtel Money', 'desc' => '', 'icon' => '🔴', 'countries' => null, 'group' => 'main'],
            ['id' => 'MOOV', 'label' => 'Moov Money', 'desc' => '', 'icon' => '🔵', 'countries' => null, 'group' => 'main'],
            ['id' => 'WAVE', 'label' => 'Wave', 'desc' => '', 'icon' => '🌊', 'countries' => null, 'group' => 'main'],
            ['id' => 'MPESA', 'label' => 'M-Pesa', 'desc' => '', 'icon' => '🟢', 'countries' => null, 'group' => 'main'],
        ];
    }

    public function charge(float $xaf, string $localCurrency): array
    {
        $v = Fx::fromXaf($xaf, $localCurrency);
        if ($v === null) {
            return [$xaf, 'XAF'];
        }
        return [$v >= 100 ? (float) ceil($v) : round($v, 2), strtoupper($localCurrency)];
    }

    private function cfg(string $k, string $d = ''): string
    {
        return (string) env('wmm.' . $k, $d);
    }

    public function configured(): bool
    {
        return $this->cfg('baseUrl') !== '' && $this->cfg('apiKey') !== '';
    }

    private function headers(): array
    {
        $h = ['Content-Type: application/json', 'Accept: application/json'];
        $key = $this->cfg('apiKey');
        $name = $this->cfg('authHeader', 'Authorization');
        switch (strtolower($this->cfg('authScheme', 'Bearer'))) {
            case 'basic':
                $h[] = $name . ': Basic ' . base64_encode($key . ':' . $this->cfg('apiSecret'));
                break;
            case 'none':
                $h[] = $name . ': ' . $key;
                if ($this->cfg('apiSecret') !== '' && $this->cfg('secretHeader') !== '') {
                    $h[] = $this->cfg('secretHeader') . ': ' . $this->cfg('apiSecret');
                }
                break;
            default:
                $h[] = $name . ': Bearer ' . $key;
        }
        return $h;
    }

    private function call(string $method, string $path, ?array $body = null): array
    {
        $ch = curl_init(rtrim($this->cfg('baseUrl'), '/') . $path);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_HTTPHEADER => $this->headers(), CURLOPT_CUSTOMREQUEST => $method, CURLOPT_SSL_VERIFYPEER => true]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        $d = $raw === false ? [] : (json_decode((string) $raw, true) ?: []);
        if (isset($d['data']) && is_array($d['data'])) {
            $d = $d['data'] + $d; // aplatit l'enveloppe { data: {...} }
        }
        return ['ok' => $raw !== false && $code >= 200 && $code < 300, 'code' => $code, 'data' => $d, 'error' => $err];
    }

    private static function pick(array $d, array $keys): ?string
    {
        foreach ($keys as $k) {
            if (isset($d[$k]) && is_scalar($d[$k]) && (string) $d[$k] !== '') {
                return (string) $d[$k];
            }
        }
        return null;
    }

    public function collect(float $amount, string $currency, string $phone, string $countryIso, string $operator, string $description, string $externalRef): array
    {
        $extra = json_decode($this->cfg('extra', '{}'), true);
        $payload = [
            'amount' => $amount, 'currency' => $currency, 'phone' => $phone, 'phone_number' => $phone, 'country' => $countryIso,
            'operator' => $operator, 'reference' => $externalRef, 'description' => mb_substr($description, 0, 120),
            'callback_url' => base_url('payment/webhook'),
        ] + (is_array($extra) ? $extra : []);
        $r = $this->call('POST', $this->cfg('collectPath', '/payments/collect'), $payload);
        $ref = self::pick($r['data'], ['reference', 'transaction_id', 'transactionId', 'id', 'payment_id', 'tx_ref']);
        if (! $r['ok'] || ! $ref) {
            return ['ok' => false, 'error' => (string) (self::pick($r['data'], ['message', 'error', 'detail']) ?? ($r['error'] ?: 'collect_failed'))];
        }
        return ['ok' => true, 'reference' => $ref, 'ussd_code' => self::pick($r['data'], ['ussd_code', 'ussd', 'instructions']), 'operator' => self::pick($r['data'], ['operator', 'provider']) ?? $operator, 'error' => ''];
    }

    public function status(string $reference, string $externalRef): ?array
    {
        $path = str_replace('{reference}', rawurlencode($reference !== '' ? $reference : $externalRef), $this->cfg('statusPath', '/payments/{reference}'));
        $r = $this->call('GET', $path);
        $s = strtoupper((string) self::pick($r['data'], ['status', 'state', 'payment_status', 'transaction_status']));
        if (! $r['ok'] || $s === '') {
            return null;
        }
        $st = in_array($s, self::OK, true) ? 'SUCCESSFUL' : (in_array($s, self::KO, true) ? 'FAILED' : 'PENDING');
        $amt = self::pick($r['data'], ['amount', 'amount_paid']);
        return ['status' => $st, 'amount' => $amt !== null ? (float) $amt : null, 'reason' => self::pick($r['data'], ['reason', 'message', 'failure_reason'])];
    }

    public function verifyWebhook(string $rawBody, \CodeIgniter\HTTP\IncomingRequest $req, array $params): bool
    {
        $secret = $this->cfg('webhookSecret');
        if ($secret === '') {
            return true; // le statut est de toute façon revérifié auprès de l'API
        }
        $sig = trim((string) $req->getHeaderLine($this->cfg('signatureHeader', 'X-Signature')));
        $sig = preg_replace('/^sha256=/i', '', $sig);
        return $sig !== '' && hash_equals(hash_hmac('sha256', $rawBody, $secret), strtolower($sig));
    }
}
