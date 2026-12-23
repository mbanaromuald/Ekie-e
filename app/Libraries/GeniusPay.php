<?php

namespace App\Libraries;

/**
 * Connecteur GeniusPay (https://geniuspay.ci) — API Marchand v1, documentation : https://geniuspay.ci/docs/api
 *
 * .env :
 *   geniuspay.apiKey        = 'pk_sandbox_…' ou 'pk_live_…'   (en-tête X-API-Key)
 *   geniuspay.apiSecret     = 'sk_sandbox_…' ou 'sk_live_…'   (en-tête X-API-Secret)
 *   geniuspay.webhookSecret = 'whsec_…'                        (signature des webhooks)
 *   geniuspay.baseUrl       = https://geniuspay.ci/api/v1/merchant   (défaut)
 *   geniuspay.webhookTolerance = 300   (secondes de tolérance sur l'horodatage du webhook ; 0 = pas de contrôle)
 *
 * Les montants sont envoyés en XOF (parité fixe 1 XAF = 1 XOF). Le mode sandbox/live est déterminé par les clés.
 */
class GeniusPay implements PaymentGateway
{
    public function name(): string
    {
        return 'geniuspay';
    }

    public function label(): string
    {
        return 'GeniusPay';
    }

    /** Opérateurs PawaPay (documentation GeniusPay) : code => [libellé, pays ISO2] */
    private const OPERATORS = [
        'MTN_MOMO_BEN' => ['MTN Mobile Money — Bénin', 'BJ'], 'MOOV_BEN' => ['Moov Money — Bénin', 'BJ'],
        'MTN_MOMO_CMR' => ['MTN Mobile Money — Cameroun', 'CM'], 'ORANGE_CMR' => ['Orange Money — Cameroun', 'CM'],
        'WAVE_CIV' => ['Wave — Côte d\'Ivoire', 'CI'], 'ORANGE_CIV' => ['Orange Money — Côte d\'Ivoire', 'CI'], 'MTN_MOMO_CIV' => ['MTN Mobile Money — Côte d\'Ivoire', 'CI'], 'MOOV_CIV' => ['Moov Money — Côte d\'Ivoire', 'CI'],
        'AIRTEL_COD' => ['Airtel Money — RD Congo', 'CD'], 'ORANGE_COD' => ['Orange Money — RD Congo', 'CD'], 'VODACOM_MPESA_COD' => ['Vodacom M-Pesa — RD Congo', 'CD'],
        'AIRTEL_GAB' => ['Airtel Money — Gabon', 'GA'], 'MPESA_KEN' => ['M-Pesa — Kenya', 'KE'],
        'AIRTEL_COG' => ['Airtel Money — Congo', 'CG'], 'MTN_MOMO_COG' => ['MTN Mobile Money — Congo', 'CG'],
        'AIRTEL_RWA' => ['Airtel Money — Rwanda', 'RW'], 'MTN_MOMO_RWA' => ['MTN Mobile Money — Rwanda', 'RW'],
        'FREE_SEN' => ['Free Money — Sénégal', 'SN'], 'ORANGE_SEN' => ['Orange Money — Sénégal', 'SN'], 'ORANGE_SLE' => ['Orange Money — Sierra Leone', 'SL'],
        'AIRTEL_UGA' => ['Airtel Money — Ouganda', 'UG'], 'MTN_MOMO_UGA' => ['MTN Mobile Money — Ouganda', 'UG'],
        'MTN_MOMO_ZMB' => ['MTN Mobile Money — Zambie', 'ZM'], 'ZAMTEL_ZMB' => ['Zamtel — Zambie', 'ZM'],
    ];
    /** Devise locale PawaPay par pays (les autres pays sont en XOF) */
    private const LOCAL_CUR = ['CM' => 'XAF', 'GA' => 'XAF', 'CG' => 'XAF', 'CD' => 'USD', 'KE' => 'KES', 'RW' => 'RWF', 'SL' => 'SLE', 'UG' => 'UGX', 'ZM' => 'ZMW'];

    public function methods(): array
    {
        $uemoa = ['CI', 'SN', 'ML', 'BF', 'BJ', 'TG', 'NE', 'GW'];
        $m = [
            ['id' => '', 'label' => 'pm.checkout', 'desc' => 'pm.checkout_d', 'icon' => '🧾', 'countries' => null, 'group' => 'main'],
            ['id' => 'wave', 'label' => 'Wave', 'desc' => '', 'icon' => '🌊', 'countries' => $uemoa, 'group' => 'main'],
            ['id' => 'orange_money', 'label' => 'Orange Money', 'desc' => '', 'icon' => '🟠', 'countries' => ['SN', 'CI', 'ML', 'BF', 'CD', 'CG', 'SL', 'GA'], 'group' => 'main'],
            ['id' => 'mtn_money', 'label' => 'MTN Mobile Money', 'desc' => '', 'icon' => '🟡', 'countries' => ['CI', 'BF', 'CM', 'CG', 'CD', 'RW', 'UG', 'ZM'], 'group' => 'main'],
            ['id' => 'moov_money', 'label' => 'Moov Money', 'desc' => '', 'icon' => '🔵', 'countries' => ['CI', 'TG', 'BF'], 'group' => 'main'],
            ['id' => 'airtel_money', 'label' => 'Airtel Money', 'desc' => '', 'icon' => '🔴', 'countries' => ['CD', 'CG', 'KE', 'RW', 'UG', 'ZM'], 'group' => 'main'],
            ['id' => 'paystack', 'label' => 'Paystack', 'desc' => 'pm.paystack_d', 'icon' => '💳', 'countries' => ['CI', 'GH', 'NG', 'KE', 'ZA'], 'group' => 'main'],
            ['id' => 'card', 'label' => 'pm.card', 'desc' => 'pm.card_d', 'icon' => '💳', 'countries' => null, 'group' => 'main'],
            ['id' => 'pawapay', 'label' => 'pm.pawapay', 'desc' => 'pm.pawapay_d', 'icon' => '📲', 'countries' => ['BJ', 'CM', 'CI', 'CD', 'GA', 'KE', 'CG', 'RW', 'SN', 'SL', 'UG', 'ZM'], 'group' => 'main'],
        ];
        foreach (self::OPERATORS as $code => [$label, $iso]) {
            $m[] = ['id' => 'pawapay:' . $code, 'label' => $label, 'desc' => '', 'icon' => '📱', 'countries' => [$iso], 'group' => 'operators'];
        }
        return $m;
    }

    private function cfg(string $k, string $d = ''): string
    {
        return (string) env('geniuspay.' . $k, $d);
    }

    public function configured(): bool
    {
        return $this->cfg('apiKey') !== '' && $this->cfg('apiSecret') !== '';
    }

    public function charge(float $xaf, string $localCurrency): array
    {
        return [$xaf, 'XOF']; // 1 XAF = 1 XOF ; GeniusPay convertit pour le payeur
    }

    private function call(string $method, string $path, ?array $body = null): array
    {
        $ch = curl_init(rtrim($this->cfg('baseUrl', 'https://geniuspay.ci/api/v1/merchant'), '/') . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => ['X-API-Key: ' . $this->cfg('apiKey'), 'X-API-Secret: ' . $this->cfg('apiSecret'), 'Content-Type: application/json', 'Accept: application/json'],
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        $d = $raw === false ? [] : (json_decode((string) $raw, true) ?: []);
        return ['ok' => $raw !== false && $code >= 200 && $code < 300 && ($d['success'] ?? true) !== false, 'code' => $code, 'data' => $d['data'] ?? [], 'error' => (string) ($d['error']['message'] ?? $err)];
    }

    public function collect(float $amount, string $currency, string $phone, string $countryIso, string $operator, string $description, string $externalRef): array
    {
        $method = $operator; $provider = '';
        if (str_starts_with($method, 'pawapay:')) { $provider = substr($method, 8); $method = 'pawapay'; }
        $payload = [
            'amount' => (int) round($amount), 'currency' => 'XOF', 'description' => mb_substr($description, 0, 200),
            'customer' => ['phone' => '+' . ltrim($phone, '+'), 'country' => $countryIso],
            'success_url' => base_url('pro-area/pay/' . $externalRef), 'error_url' => base_url('pro-area/pay/' . $externalRef),
            'metadata' => ['external_reference' => $externalRef, 'source' => 'ekiee'],
        ];
        if ($method !== '' && $method !== 'checkout') {
            $payload['payment_method'] = $method;
            if ($method === 'pawapay') {
                if ($provider !== '' && isset(self::OPERATORS[$provider])) { $payload['mmo_provider'] = $provider; }
                // PawaPay : montant dans la devise locale du pays (conversion automatique vers XOF côté GeniusPay)
                $cur = self::LOCAL_CUR[$countryIso] ?? 'XOF';
                if ($cur !== 'XOF' && $cur !== 'XAF') {
                    $v = Fx::fromXaf($amount, $cur);
                    if ($v !== null) { $payload['amount'] = $v >= 100 ? (int) ceil($v) : round($v, 2); $payload['currency'] = $cur; }
                } elseif ($cur === 'XAF') { $payload['currency'] = 'XAF'; }
            }
        }
        $r = $this->call('POST', '/payments', $payload);
        if ((! $r['ok'] || empty($r['data']['reference'])) && isset($payload['payment_method'])) {
            // Repli : page de paiement GeniusPay (le client y choisit son mode de paiement)
            unset($payload['payment_method'], $payload['mmo_provider']);
            $payload['amount'] = (int) round($amount); $payload['currency'] = 'XOF';
            $r = $this->call('POST', '/payments', $payload);
        }
        $ref = (string) ($r['data']['reference'] ?? '');
        if (! $r['ok'] || $ref === '') {
            return ['ok' => false, 'error' => $r['error'] ?: 'collect_failed'];
        }
        $url = (string) ($r['data']['payment_url'] ?? $r['data']['checkout_url'] ?? '');
        return ['ok' => true, 'reference' => $ref, 'ussd_code' => null, 'operator' => $r['data']['gateway'] ?? ($operator !== '' ? $operator : 'checkout'), 'redirect_url' => $url !== '' ? $url : null, 'error' => ''];
    }

    public function status(string $reference, string $externalRef): ?array
    {
        if ($reference === '') {
            return null;
        }
        $r = $this->call('GET', '/payments/' . rawurlencode($reference));
        $s = strtolower((string) ($r['data']['status'] ?? ''));
        if (! $r['ok'] || $s === '') {
            return null;
        }
        $st = $s === 'completed' ? 'SUCCESSFUL' : (in_array($s, ['failed', 'cancelled', 'expired', 'refunded'], true) ? 'FAILED' : 'PENDING');
        return ['status' => $st, 'amount' => isset($r['data']['amount']) ? (float) $r['data']['amount'] : null, 'reason' => $s];
    }

    /** Signature : HMAC-SHA256(timestamp + "." + corps, whsec_…) et horodatage de moins de 5 minutes. */
    public function verifyWebhook(string $rawBody, \CodeIgniter\HTTP\IncomingRequest $req, array $params): bool
    {
        $secret = $this->cfg('webhookSecret');
        if ($secret === '') {
            return true; // le statut est de toute façon revérifié via l'API avant toute activation
        }
        $sig = trim((string) $req->getHeaderLine('X-Webhook-Signature'));
        $ts = (string) $req->getHeaderLine('X-Webhook-Timestamp');
        $tol = (int) $this->cfg('webhookTolerance', '300'); // secondes ; 0 = ne pas contrôler l'horodatage (les relances GeniusPay peuvent arriver tard)
        if ($sig === '' || ! ctype_digit($ts) || ($tol > 0 && abs(time() - (int) $ts) > $tol)) {
            return false;
        }
        $decoded = json_decode($rawBody, true);
        foreach ([$rawBody, is_array($decoded) ? json_encode($decoded) : ''] as $body) {
            if ($body !== '' && hash_equals(hash_hmac('sha256', $ts . '.' . $body, $secret), $sig)) {
                return true;
            }
        }
        return false;
    }
}
