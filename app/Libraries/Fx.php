<?php

namespace App\Libraries;

/**
 * Conversion automatique du FCFA (XAF) en euro et dollar.
 * - EUR : parité fixe officielle 1 EUR = 655,957 XAF.
 * - USD et autres devises : taux du marché (open.er-api.com), mis en cache 12 h ; repli sur le dernier taux connu.
 * Taux © ExchangeRate-API (https://www.exchangerate-api.com).
 */
class Fx
{
    public const EUR_XAF = 655.957;
    private const FALLBACK_USD = 1.08; // dollars pour 1 euro, utilisé seulement si aucun taux n'a jamais pu être récupéré
    private const FALLBACK_MGA = 5100; // ariary pour 1 euro, même usage (tarifs affichés à Madagascar)
    private const TTL = 43200;

    /** @return array{rates:array<string,float>,updated:int,approx:bool} taux pour 1 EUR */
    public static function rates(): array
    {
        static $mem = null;
        if ($mem !== null) {
            return $mem;
        }
        $file = WRITEPATH . 'cache/fx.json';
        $c = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        $fresh = is_array($c) && ($c['next_try'] ?? 0) > time();
        if (! $fresh) {
            $rates = self::fetch();
            if ($rates) {
                $c = ['rates' => $rates, 'updated' => time(), 'next_try' => time() + self::TTL];
            } else {
                $c = is_array($c) ? $c : ['rates' => ['USD' => self::FALLBACK_USD], 'updated' => 0];
                $c['next_try'] = time() + 1800; // on réessaie dans 30 min
            }
            @file_put_contents($file, json_encode($c), LOCK_EX);
        }
        return $mem = ['rates' => $c['rates'], 'updated' => (int) ($c['updated'] ?? 0), 'approx' => empty($c['updated'])];
    }

    private static function fetch(): ?array
    {
        if (! function_exists('curl_init')) {
            return null;
        }
        $ch = curl_init('https://open.er-api.com/v6/latest/EUR');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 4, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_FOLLOWLOCATION => true]);
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $d = $raw ? json_decode((string) $raw, true) : null;
        return ($code === 200 && ($d['result'] ?? '') === 'success' && ! empty($d['rates']['USD'])) ? array_map('floatval', $d['rates']) : null;
    }

    /** Montant en XAF converti dans une devise ; null si le taux est inconnu. */
    public static function fromXaf(float $xaf, string $cur): ?float
    {
        $cur = strtoupper($cur);
        if ($cur === 'XAF' || $cur === 'XOF') {
            return $xaf; // parité 1 XAF = 1 XOF
        }
        $eur = $xaf / self::EUR_XAF;
        if ($cur === 'EUR') {
            return $eur;
        }
        $r = self::rates()['rates'][$cur] ?? ($cur === 'MGA' ? self::FALLBACK_MGA : null);
        return $r ? $eur * $r : null;
    }

    /** Valeurs pour le JavaScript : montant en EUR / USD / MGA pour 1 XAF. */
    public static function forJs(): array
    {
        return ['eur' => 1 / self::EUR_XAF, 'usd' => (self::rates()['rates']['USD'] ?? self::FALLBACK_USD) / self::EUR_XAF, 'mga' => (self::rates()['rates']['MGA'] ?? self::FALLBACK_MGA) / self::EUR_XAF, 'approx' => self::rates()['approx']];
    }
}
