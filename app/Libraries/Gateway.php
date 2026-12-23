<?php

namespace App\Libraries;

class Gateway
{
    public const ALL = ['geniuspay' => GeniusPay::class, 'wmm' => WorldMobileMoney::class, 'campay' => Campay::class, 'sebpay' => Sebpay::class, 'cinetpay' => Cinetpay::class, 'taramoney' => Taramoney::class, 'mvola' => Mvola::class, 'orangemg' => OrangeMoneyMg::class, 'airtelmg' => AirtelMoneyMg::class, 'cash' => Cash::class];

    public static function make(?string $name = null): PaymentGateway
    {
        $name = $name ?: (string) env('payment.driver', 'geniuspay');
        $class = self::ALL[$name] ?? WorldMobileMoney::class;
        return new $class();
    }

    /** Passerelles activées par l'admin (réglage « gateways_enabled ») ET configurées (clés présentes). @return array<string,PaymentGateway> */
    public static function available(): array
    {
        $enabled = array_filter(array_map('trim', explode(',', setting('gateways_enabled', 'geniuspay,wmm,campay'))));
        $out = [];
        foreach (self::ALL as $k => $class) {
            $g = new $class();
            if (in_array($k, $enabled, true) && $g->configured()) {
                $out[$k] = $g;
            }
        }
        return $out;
    }

    /** Modes de paiement de toutes les passerelles disponibles. @return array<string,array{label:string,methods:array}> */
    public static function catalog(): array
    {
        $out = [];
        foreach (self::available() as $k => $g) { $out[$k] = ['label' => $g->label(), 'methods' => $g->methods()]; }
        return $out;
    }

    /** Valide un choix « passerelle:mode » ; renvoie [passerelle, identifiant du mode] ou null. */
    public static function parseChoice(string $choice): ?array
    {
        $avail = self::available();
        [$gw, $mid] = array_pad(explode(':', $choice, 2), 2, '');
        if (! isset($avail[$gw])) { return null; }
        foreach ($avail[$gw]->methods() as $m) { if ($m['id'] === $mid) { return [$gw, $mid]; } }
        return null;
    }

    /** Passerelle préselectionnée : celle de .env (payment.driver) si disponible, sinon la première. */
    public static function default(array $available): ?string
    {
        $d = (string) env('payment.driver', '');
        return isset($available[$d]) ? $d : (array_key_first($available) ?: null);
    }
}
