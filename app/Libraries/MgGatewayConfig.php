<?php

namespace App\Libraries;

/** Outils communs aux connecteurs malgaches (MVola, Orange Money, Airtel Money). */
trait MgGatewayConfig
{
    /** Réglage du back-office (« mvola_merchant »…) sinon .env (« mvola.merchant »). */
    protected function cfg(string $k, string $d = ''): string
    {
        $v = trim((string) setting($this->name() . '_' . $k, ''));
        if ($v !== '') {
            return $v;
        }
        $camel = lcfirst(str_replace('_', '', ucwords($k, '_')));
        return trim((string) env($this->name() . '.' . $camel, $d));
    }

    /** Prix en ariary arrondi à 100 Ar, à partir du prix en FCFA (taux du jour, voir Fx). */
    protected static function toMga(float $xaf): float
    {
        $mga = (float) Fx::fromXaf($xaf, 'MGA'); // taux du jour, sinon taux de secours de Fx
        return max(100.0, round($mga / 100) * 100);
    }

    /** Numéro au format local malgache attendu par les opérateurs : 0341234567. */
    protected static function localMsisdn(string $phone): string
    {
        $d = preg_replace('/\D/', '', $phone) ?? '';
        if (str_starts_with($d, '261')) {
            $d = substr($d, 3);
        }
        return strlen($d) === 9 ? '0' . $d : $d;
    }

    protected static function notifyUrl(string $externalRef): string
    {
        return base_url('payment/webhook?external_reference=' . rawurlencode($externalRef));
    }

    /** @return array{ok:bool,code:int,json:array,raw:string} */
    protected static function http(string $method, string $url, ?string $body, array $headers): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        $json = is_string($raw) ? json_decode($raw, true) : null;
        if ($raw === false || $code >= 300) {
            log_message('error', 'Paiement Madagascar ' . $method . ' ' . parse_url($url, PHP_URL_PATH) . ' : HTTP ' . $code . ' ' . ($err ?: mb_substr((string) $raw, 0, 300)));
        }
        return ['ok' => $raw !== false && $code >= 200 && $code < 300, 'code' => $code, 'json' => is_array($json) ? $json : [], 'raw' => $raw === false ? $err : mb_substr(trim(strip_tags((string) $raw)), 0, 160)];
    }

    protected static function errorText(array $r): string
    {
        $j = $r['json'];
        foreach ([$j['errorDescription'] ?? null, $j['message'] ?? null, $j['status']['message'] ?? null, $j['error_description'] ?? null, $j['fault']['message'] ?? null, $j['description'] ?? null] as $m) {
            if (is_string($m) && $m !== '') {
                return $m;
            }
        }
        return 'HTTP ' . $r['code'] . ($r['raw'] !== '' ? ' — ' . $r['raw'] : '');
    }

    protected static function cacheGet(string $k): string
    {
        try {
            $v = cache($k);
            return is_string($v) ? $v : '';
        } catch (\Throwable $e) {
            return ''; // cache indisponible : nouveau jeton à chaque appel
        }
    }

    protected static function cachePut(string $k, string $v, int $ttl): void
    {
        try {
            cache()->save($k, $v, $ttl);
        } catch (\Throwable $e) {
            // cache indisponible
        }
    }
}
