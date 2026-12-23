<?php

namespace App\Libraries;

/**
 * Paiement en espèces : le pro paie en main propre (bureau, agent Ekié-e…) selon les consignes affichées.
 * Le paiement reste « en attente » jusqu'à sa validation par un administrateur (Admin › Paiements › Encaissé).
 * Activation : cocher « Espèces » dans Admin › Paramètres › Passerelles ; consignes dans « cash_instructions ».
 */
class Cash implements PaymentGateway
{
    public function name(): string
    {
        return 'cash';
    }

    public function label(): string
    {
        return t('cash.label');
    }

    public function methods(): array
    {
        return [['id' => 'CASH', 'label' => t('cash.label'), 'desc' => t('cash.desc'), 'icon' => '💵', 'countries' => null, 'group' => 'main']];
    }

    public function configured(): bool
    {
        return true;
    }

    public function charge(float $xaf, string $localCurrency): array
    {
        // Le prix est annoncé dans la devise du pays du pro quand le taux est connu (ex. ariary à Madagascar).
        $cur = strtoupper($localCurrency);
        if ($cur !== '' && ! in_array($cur, ['XAF', 'XOF'], true) && ($v = Fx::fromXaf($xaf, $cur)) !== null) {
            return [$cur === 'MGA' ? round($v / 100) * 100 : round($v, 2), $cur];
        }
        return [$xaf, 'XAF'];
    }

    public function collect(float $amount, string $currency, string $phone, string $countryIso, string $operator, string $description, string $externalRef): array
    {
        return ['ok' => true, 'reference' => $externalRef, 'ussd_code' => null, 'operator' => 'CASH', 'error' => ''];
    }

    public function status(string $reference, string $externalRef): ?array
    {
        return null; // seule la validation d'un administrateur change le statut
    }

    public function verifyWebhook(string $rawBody, \CodeIgniter\HTTP\IncomingRequest $req, array $params): bool
    {
        return false; // aucun webhook pour les espèces
    }
}
