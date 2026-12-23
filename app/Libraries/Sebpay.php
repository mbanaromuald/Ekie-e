<?php

namespace App\Libraries;

/**
 * Connecteur SebPay (https://sebpay.africa) — Checkout hébergé (redirection vers la page de paiement SebPay).
 *
 * Flux : création d'une « checkout session » -> redirection du professionnel vers checkout_url ->
 * retour sur le site + webhook signé -> le statut est TOUJOURS revérifié auprès de l'API avant d'activer un forfait.
 *
 * .env :
 *   sebpay.apiKey        = 'pk_test_…' ou 'pk_live_…'   (clé publique)
 *   sebpay.apiSecret     = 'sk_test_…' ou 'sk_live_…'   (clé secrète — sert aussi à vérifier la signature des webhooks)
 *   sebpay.baseUrl       = URL de base de l'API v1 (sandbox pour les clés pk_test_, live pour pk_live_) — voir votre dashboard SebPay
 *   sebpay.checkoutPath  = /checkout-sessions        (défaut ; chemin de création d'une session, la lecture = chemin + /{id})
 *   sebpay.authScheme    = keys | bearer             (défaut keys : en-têtes X-API-Key + X-API-Secret ; bearer : Authorization: Bearer <clé secrète>)
 *   sebpay.currency      = XAF | XOF                 (défaut XAF ; 1 XAF = 1 XOF)
 *
 * Webhook : l'URL de rappel (callback_url) est envoyée avec chaque session -> https://votre-domaine.com/payment/webhook
 * (route déjà existante, partagée avec les autres passerelles). Signature : HMAC-SHA256 du corps brut, en-tête X-Sebpay-Signature.
 */
class Sebpay implements PaymentGateway
{
    public function name(): string
    {
        return 'sebpay';
    }

    public function label(): string
    {
        return 'SebPay';
    }

    public function methods(): array
    {
        // Page de paiement hébergée : le client y choisit son opérateur / son mode de paiement.
        return [
            ['id' => '', 'label' => 'SebPay', 'desc' => '', 'icon' => '🧾', 'countries' => null, 'group' => 'main'],
        ];
    }

    private function cfg(string $k, string $d = ''): string
    {
        return (string) env('sebpay.' . $k, $d);
    }

    public function configured(): bool
    {
        return $this->cfg('apiKey') !== '' && $this->cfg('apiSecret') !== '' && $this->cfg('baseUrl') !== '';
    }

    public function charge(float $xaf, string $localCurrency): array
    {
        $cur = strtoupper($this->cfg('currency', 'XAF'));
        return [$xaf, in_array($cur, ['XAF', 'XOF'], true) ? $cur : 'XAF']; // 1 XAF = 1 XOF : pas de conversion
    }

    /** @return array{ok:bool,code:int,data:array,error:string,raw:string} */
    private function call(string $method, string $path, ?array $body = null): array
    {
        $h = ['Content-Type: application/json', 'Accept: application/json'];
        if (strtolower($this->cfg('authScheme', 'keys')) === 'bearer') {
            $h[] = 'Authorization: Bearer ' . $this->cfg('apiSecret');
        } else {
            $h[] = 'X-API-Key: ' . $this->cfg('apiKey');
            $h[] = 'X-API-Secret: ' . $this->cfg('apiSecret');
        }
        $ch = curl_init(rtrim($this->cfg('baseUrl'), '/') . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_HTTPHEADER => $h,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($raw === false) {
            return ['ok' => false, 'code' => 0, 'data' => [], 'error' => $err ?: 'network', 'raw' => ''];
        }
        $json = json_decode((string) $raw, true);
        $json = is_array($json) ? $json : [];
        // La réponse peut être « à plat » ou enveloppée dans « data »
        $data = isset($json['data']) && is_array($json['data']) ? $json['data'] : $json;
        $msg = '';
        if (isset($json['errors']) && is_array($json['errors'])) {
            $msg = (string) ($json['errors']['message'] ?? $json['errors']['code'] ?? '');
        }
        if ($msg === '') {
            $msg = is_string($json['message'] ?? null) ? (string) $json['message'] : '';
        }
        return ['ok' => $code >= 200 && $code < 300, 'code' => $code, 'data' => $data, 'error' => $msg, 'raw' => mb_substr(trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $raw))), 0, 160)];
    }

    private function path(): string
    {
        return '/' . trim($this->cfg('checkoutPath', '/checkout-sessions'), '/');
    }

    public function collect(float $amount, string $currency, string $phone, string $countryIso, string $operator, string $description, string $externalRef): array
    {
        $payload = [
            'amount' => (int) round($amount),
            'currency' => $currency,
            'redirect_url' => base_url('pro-area/pay/' . $externalRef),
            'external_reference' => $externalRef,
            'callback_url' => base_url('payment/webhook'),
            'metadata' => ['external_reference' => $externalRef, 'source' => 'ekiee'],
        ];
        $r = $this->call('POST', $this->path(), $payload);
        $url = (string) ($r['data']['checkout_url'] ?? '');
        if (! $r['ok'] || $url === '') {
            // Détail conservé dans payments.error (visible dans Admin › Paiements) et dans writable/logs : code HTTP + réponse de SebPay.
            $err = trim(($r['code'] > 0 ? 'HTTP ' . $r['code'] : 'reseau') . ' ' . ($r['error'] !== '' ? $r['error'] : $r['raw']));
            log_message('error', 'SebPay collect : ' . $err . ' (url ' . rtrim($this->cfg('baseUrl'), '/') . $this->path() . ')');
            return ['ok' => false, 'error' => $err];
        }
        // Identifiant de session ; à défaut on garde notre référence (la lecture accepte aussi external_reference).
        $ref = (string) ($r['data']['id'] ?? $r['data']['checkout_session_id'] ?? '');
        return ['ok' => true, 'reference' => $ref !== '' ? $ref : $externalRef, 'ussd_code' => null, 'operator' => 'sebpay', 'redirect_url' => $url, 'error' => ''];
    }

    public function status(string $reference, string $externalRef): ?array
    {
        $id = $reference !== '' ? $reference : $externalRef;
        if ($id === '') {
            return null;
        }
        $r = $this->call('GET', $this->path() . '/' . rawurlencode($id));
        $s = strtolower((string) ($r['data']['transaction_status'] ?? $r['data']['status'] ?? ''));
        if (! $r['ok'] || $s === '') {
            return null;
        }
        if ($s === 'approved') {
            $st = 'SUCCESSFUL';
        } elseif (in_array($s, ['rejected', 'failed', 'declined', 'cancelled', 'canceled', 'expired'], true)) {
            $st = 'FAILED';
        } else {
            $st = 'PENDING';
        }
        // Le montant n'est contrôlé que s'il est exprimé dans la devise facturée (sinon on ne compare pas).
        $amount = null;
        if (isset($r['data']['amount']) && is_numeric($r['data']['amount']) && in_array(strtoupper((string) ($r['data']['currency'] ?? '')), ['XAF', 'XOF'], true)) {
            $amount = (float) $r['data']['amount'];
        }
        return ['status' => $st, 'amount' => $amount, 'reason' => $s];
    }

    /** Signature : HMAC-SHA256 du corps BRUT avec la clé secrète, en-tête X-Sebpay-Signature (hexadécimal ou base64). */
    public function verifyWebhook(string $rawBody, \CodeIgniter\HTTP\IncomingRequest $req, array $params): bool
    {
        $secret = $this->cfg('apiSecret');
        $sig = trim((string) $req->getHeaderLine('X-Sebpay-Signature'));
        if ($secret === '' || $sig === '' || $rawBody === '') {
            return false;
        }
        if (stripos($sig, 'sha256=') === 0) {
            $sig = substr($sig, 7);
        }
        $bin = hash_hmac('sha256', $rawBody, $secret, true);
        return hash_equals(bin2hex($bin), strtolower($sig)) || hash_equals(base64_encode($bin), $sig);
    }
}
