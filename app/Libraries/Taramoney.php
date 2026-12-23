<?php

namespace App\Libraries;

/**
 * Connecteur TaraMoney (https://taramoney.com) — deux modes :
 *   • Mobile Money direct (POST /mobilepay) : le professionnel reçoit la demande de paiement sur son téléphone (Cameroun) ;
 *   • Lien de paiement   (POST /paymentlinks) : page TaraMoney hébergée (redirection) — Mobile Money, carte bancaire…
 *
 * Notre identifiant de paiement (external_reference, unique) sert de « productId » TaraMoney. Le statut est TOUJOURS revérifié
 * auprès de l'API (POST /transactions/status) avant d'activer un forfait : la notification (webhook) n'est qu'un signal.
 *
 * .env :
 *   taramoney.apiKey      = clé API publique (Dashboard TaraMoney › API)
 *   taramoney.businessId  = identifiant d'entreprise
 *   taramoney.baseUrl     = (facultatif) défaut https://www.dklo.co/api/tara
 *
 * Notification : l'URL est envoyée avec chaque paiement -> https://votre-domaine.com/payment/webhook (HTTPS obligatoire côté TaraMoney).
 */
class Taramoney implements PaymentGateway
{
    public function name(): string
    {
        return 'taramoney';
    }

    public function label(): string
    {
        return 'TaraMoney';
    }

    public function methods(): array
    {
        return [
            ['id' => '', 'label' => 'TaraMoney · Mobile Money', 'desc' => '', 'icon' => '📲', 'countries' => ['CM'], 'group' => 'main'],
            ['id' => 'link', 'label' => 'TaraMoney · Lien de paiement', 'desc' => '', 'icon' => '🧾', 'countries' => null, 'group' => 'main'],
        ];
    }

    private function cfg(string $k, string $d = ''): string
    {
        return (string) env('taramoney.' . $k, $d);
    }

    public function configured(): bool
    {
        return $this->cfg('apiKey') !== '' && $this->cfg('businessId') !== '';
    }

    private function base(): string
    {
        return rtrim($this->cfg('baseUrl', 'https://www.dklo.co/api/tara'), '/');
    }

    /** Prix en FCFA (entier) : le montant du forfait en XAF est facturé tel quel (1 XAF = 1 XOF). */
    public function charge(float $xaf, string $localCurrency): array
    {
        return [$xaf, 'XAF'];
    }

    /** @return array{ok:bool,code:int,json:array,error:string,raw:string} */
    private function post(string $path, array $body): array
    {
        $body = ['apiKey' => $this->cfg('apiKey'), 'businessId' => $this->cfg('businessId')] + $body;
        $ch = curl_init($this->base() . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_POST => true, CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_POSTFIELDS => json_encode($body),
        ]);
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($raw === false) {
            return ['ok' => false, 'code' => 0, 'json' => [], 'error' => $err ?: 'network', 'raw' => ''];
        }
        $json = json_decode((string) $raw, true);
        $json = is_array($json) ? $json : [];
        $msg = '';
        foreach (['message', 'error', 'status'] as $k) {
            if (isset($json[$k]) && is_string($json[$k]) && $json[$k] !== '') {
                $msg = $json[$k];
                break;
            }
        }
        return [
            'ok' => $code >= 200 && $code < 300, 'code' => $code, 'json' => $json, 'error' => $msg,
            'raw' => mb_substr(trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $raw))), 0, 160),
        ];
    }

    private function fail(array $r, string $what): array
    {
        // Détail conservé dans payments.error (Admin › Paiements) et dans writable/logs : code HTTP + réponse de TaraMoney.
        $err = trim(($r['code'] > 0 ? 'HTTP ' . $r['code'] : 'reseau') . ' ' . ($r['error'] !== '' ? $r['error'] : $r['raw']));
        log_message('error', 'TaraMoney ' . $what . ' : ' . $err . ' (api ' . $this->base() . ')');
        return ['ok' => false, 'error' => $err];
    }

    public function collect(float $amount, string $currency, string $phone, string $countryIso, string $operator, string $description, string $externalRef): array
    {
        $price = (int) round($amount);
        $name = mb_substr($description !== '' ? $description : 'Ekie', 0, 100);
        $hook = base_url('payment/webhook');
        if ($operator === 'link') {
            // Page de paiement TaraMoney : le client y choisit son mode (Mobile Money, carte…)
            $back = base_url('pro-area/pay/' . $externalRef);
            $r = $this->post('/paymentlinks', [
                'productId' => $externalRef, 'productName' => $name, 'productPrice' => $price, 'productDescription' => $name,
                'successUrl' => $back, 'errorUrl' => $back, 'webHookUrl' => $hook,
            ]);
            $url = (string) ($r['json']['generalLink'] ?? '');
            if (! $r['ok'] || $url === '') {
                return $this->fail($r, 'paymentlinks');
            }
            return ['ok' => true, 'reference' => $externalRef, 'ussd_code' => null, 'operator' => 'taramoney_link', 'redirect_url' => $url, 'error' => ''];
        }
        // Mobile Money direct : demande de paiement envoyée au téléphone (numéro avec indicatif, sans « + »)
        $r = $this->post('/mobilepay', [
            'productId' => $externalRef, 'productName' => $name, 'productPrice' => $price,
            'phoneNumber' => preg_replace('/\D+/', '', $phone), 'webHookUrl' => $hook,
        ]);
        if (! $r['ok'] || strtoupper((string) ($r['json']['status'] ?? '')) !== 'SUCCESS') {
            return $this->fail($r, 'mobilepay');
        }
        return ['ok' => true, 'reference' => $externalRef, 'ussd_code' => null, 'operator' => (string) ($r['json']['vendor'] ?? 'taramoney'), 'redirect_url' => null, 'error' => ''];
    }

    public function status(string $reference, string $externalRef): ?array
    {
        $id = $externalRef !== '' ? $externalRef : $reference;
        if ($id === '') {
            return null;
        }
        $r = $this->post('/transactions/status', ['productId' => $id]);
        $s = strtoupper((string) ($r['json']['status'] ?? ''));
        if (! $r['ok'] || $s === '') {
            return null;
        }
        if ($s === 'SUCCESS') {
            $st = 'SUCCESSFUL';
        } elseif (in_array($s, ['FAILURE', 'FAILED'], true)) {
            $st = 'FAILED';
        } else {
            $st = 'PENDING'; // PENDING ou statut inconnu : jamais d'activation sur un statut incertain
        }
        return ['status' => $st, 'amount' => null, 'reason' => strtolower($s)]; // TaraMoney ne renvoie pas le montant : pas de comparaison
    }

    /**
     * La notification contient businessId, productId, paymentId, status… Elle n'est qu'un signal : aucun forfait n'est activé
     * sans la revérification du statut auprès de l'API (status()). On refuse seulement les notifications qui n'ont pas la forme
     * attendue ou qui ne portent pas notre identifiant d'entreprise.
     */
    public function verifyWebhook(string $rawBody, \CodeIgniter\HTTP\IncomingRequest $req, array $params): bool
    {
        $biz = (string) ($params['businessId'] ?? '');
        return $this->cfg('businessId') !== '' && $biz !== '' && hash_equals($this->cfg('businessId'), $biz)
            && isset($params['productId']) && is_scalar($params['productId']) && (string) $params['productId'] !== '';
    }
}
