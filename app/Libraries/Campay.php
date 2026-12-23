<?php

namespace App\Libraries;

/**
 * Client Campay (https://documenter.getpostman.com/view/2391374/T1LV8PVA)
 * Config .env : campay.env=demo|prod, campay.username, campay.password, campay.webhookKey
 */
class Campay implements PaymentGateway
{
    public function name(): string
    {
        return 'campay';
    }

    public function label(): string
    {
        return 'Campay';
    }

    public function methods(): array
    {
        return [
            ['id' => '', 'label' => 'pm.auto', 'desc' => 'pm.auto_d', 'icon' => '📲', 'countries' => ['CM'], 'group' => 'main'],
            ['id' => 'MTN', 'label' => 'MTN Mobile Money', 'desc' => '', 'icon' => '🟡', 'countries' => ['CM'], 'group' => 'main'],
            ['id' => 'ORANGE', 'label' => 'Orange Money', 'desc' => '', 'icon' => '🟠', 'countries' => ['CM'], 'group' => 'main'],
            ['id' => 'link', 'label' => 'pm.link', 'desc' => 'pm.link_d', 'icon' => '🧾', 'countries' => null, 'group' => 'main'],
        ];
    }

    public function charge(float $xaf, string $localCurrency): array
    {
        return [$xaf, 'XAF'];
    }

    private string $base;

    public function __construct()
    {
        $this->base = env('campay.env', 'demo') === 'prod' ? 'https://www.campay.net/api' : 'https://demo.campay.net/api';
    }

    public function configured(): bool
    {
        return (string) env('campay.username', '') !== '' && (string) env('campay.password', '') !== '';
    }

    private function call(string $method, string $path, ?array $body = null, ?string $token = null): array
    {
        $ch = curl_init($this->base . $path);
        $h = ['Content-Type: application/json', 'Accept: application/json'];
        if ($token) {
            $h[] = 'Authorization: Token ' . $token;
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => $h, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_CUSTOMREQUEST => $method,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($raw === false) {
            return ['ok' => false, 'code' => 0, 'data' => [], 'error' => $err ?: 'network'];
        }
        $data = json_decode((string) $raw, true);
        return ['ok' => $code >= 200 && $code < 300, 'code' => $code, 'data' => is_array($data) ? $data : [], 'error' => ''];
    }

    private function token(): ?string
    {
        $file = WRITEPATH . 'cache/campay_token.json';
        if (is_file($file)) {
            $c = json_decode((string) file_get_contents($file), true);
            if (is_array($c) && ($c['exp'] ?? 0) > time() && ($c['env'] ?? '') === env('campay.env', 'demo')) {
                return $c['token'];
            }
        }
        $r = $this->call('POST', '/token/', ['username' => env('campay.username'), 'password' => env('campay.password')]);
        $tok = $r['data']['token'] ?? null;
        if ($tok) {
            file_put_contents($file, json_encode(['token' => $tok, 'exp' => time() + 3000, 'env' => env('campay.env', 'demo')]), LOCK_EX);
        }
        return $tok;
    }

    public function collect(float $amount, string $currency, string $phone, string $countryIso, string $operator, string $description, string $externalRef): array
    {
        $tok = $this->token();
        if (! $tok) {
            return ['ok' => false, 'error' => 'auth'];
        }
        if ($operator === 'link') {
            // Page de paiement hébergée par Campay (Mobile Money ou carte bancaire) : le client y choisit son mode
            $r = $this->call('POST', '/get_payment_link/', [
                'amount' => (string) (int) round($amount), 'currency' => 'XAF', 'description' => mb_substr($description, 0, 120),
                'external_reference' => $externalRef, 'redirect_url' => base_url('pro-area/pay/' . $externalRef), 'failure_redirect_url' => base_url('pro-area/pay/' . $externalRef),
            ], $tok);
            $url = (string) ($r['data']['link'] ?? $r['data']['url'] ?? '');
            if (! $r['ok'] || $url === '') {
                return ['ok' => false, 'error' => (string) ($r['data']['message'] ?? $r['data']['detail'] ?? $r['error'] ?: 'collect_failed')];
            }
            return ['ok' => true, 'reference' => (string) ($r['data']['reference'] ?? ''), 'ussd_code' => null, 'operator' => 'campay_link', 'redirect_url' => $url, 'error' => ''];
        }
        $r = $this->call('POST', '/collect/', [
            'amount' => (string) (int) round($amount), 'currency' => 'XAF', 'from' => $phone,
            'description' => mb_substr($description, 0, 120), 'external_reference' => $externalRef,
        ], $tok);
        if (! $r['ok'] || empty($r['data']['reference'])) {
            return ['ok' => false, 'error' => (string) ($r['data']['message'] ?? $r['data']['detail'] ?? $r['error'] ?: 'collect_failed')];
        }
        return ['ok' => true, 'reference' => $r['data']['reference'], 'ussd_code' => $r['data']['ussd_code'] ?? null, 'operator' => $r['data']['operator'] ?? null, 'error' => ''];
    }

    public function status(string $reference, string $externalRef): ?array
    {
        $tok = $this->token();
        if (! $tok || $reference === '') {
            return null;
        }
        $r = $this->call('GET', '/transaction/' . rawurlencode($reference) . '/', null, $tok);
        if (! $r['ok'] || empty($r['data']['status'])) {
            return null;
        }
        return ['status' => strtoupper((string) $r['data']['status']), 'amount' => isset($r['data']['amount']) ? (float) $r['data']['amount'] : null, 'reason' => $r['data']['reason'] ?? null];
    }

    public function verifyWebhook(string $rawBody, \CodeIgniter\HTTP\IncomingRequest $req, array $params): bool
    {
        return (string) env('campay.webhookKey', '') === '' || $this->verifySignature((string) ($params['signature'] ?? ''));
    }

    /** Vérifie la signature JWT (HS256) envoyée par le webhook Campay */
    public function verifySignature(string $jwt): bool
    {
        $key = (string) env('campay.webhookKey', '');
        $p = explode('.', $jwt);
        if ($key === '' || count($p) !== 3) {
            return false;
        }
        $sig = rtrim(strtr(base64_encode(hash_hmac('sha256', $p[0] . '.' . $p[1], $key, true)), '+/', '-_'), '=');
        return hash_equals($sig, $p[2]);
    }
}
