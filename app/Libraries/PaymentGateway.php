<?php

namespace App\Libraries;

/** Contrat commun des passerelles Mobile Money (World Mobile Money, Campay). */
interface PaymentGateway
{
    public function name(): string;

    public function label(): string;

    /** Modes de paiement proposés par cette passerelle. @return array<int,array{id:string,label:string,desc:string,icon:string,countries:?array,group:string}> */
    public function methods(): array;

    /** Montant et devise réellement facturés pour un prix en XAF (devise du pays du payeur). @return array{0:float,1:string} */
    public function charge(float $xaf, string $localCurrency): array;

    public function configured(): bool;

    /** @return array{ok:bool,reference?:string,ussd_code?:?string,operator?:?string,error:string} */
    public function collect(float $amount, string $currency, string $phone, string $countryIso, string $operator, string $description, string $externalRef): array;

    /** @return array{status:string,amount:?float,reason:?string}|null  status = PENDING | SUCCESSFUL | FAILED */
    public function status(string $reference, string $externalRef): ?array;

    /** Authenticité d'une notification entrante (le statut est de toute façon revérifié via status()). */
    public function verifyWebhook(string $rawBody, \CodeIgniter\HTTP\IncomingRequest $req, array $params): bool;
}
