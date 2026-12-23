<?php

namespace App\Libraries;

/**
 * Connecteur CinetPay (https://cinetpay.net) — API v1, page de paiement hébergée (redirection).
 *
 * Flux : connexion (POST /v1/oauth/login -> jeton Bearer) -> création du paiement (POST /v1/payment -> payment_url) ->
 * redirection du professionnel -> retour sur le site + notification (webhook). Le statut est TOUJOURS revérifié auprès de l'API
 * (GET /v1/payment/{merchant_transaction_id}) avant d'activer un forfait : la notification n'est qu'un signal.
 *
 * .env :
 *   cinetpay.apiKey      = 'sk_test_…' ou 'sk_live_…'   (clé API du compte marchand ; UN compte = UN pays)
 *   cinetpay.apiPassword = mot de passe API du même compte
 *   cinetpay.currency    = XAF | XOF                    (défaut XAF ; doit correspondre au pays du compte)
 *   cinetpay.baseUrl     = (facultatif) force l'URL de l'API ; sinon : sk_test_ -> https://api.cinetpay.net (sandbox), sinon https://api.cinetpay.co (production)
 *
 * Notification : l'URL est envoyée avec chaque paiement -> https://votre-domaine.com/payment/webhook (route partagée avec les autres passerelles).
 */
class Cinetpay implements PaymentGateway
{
    private string $authError = '';

    public function name(): string
    {
        return 'cinetpay';
    }

    public function label(): string
    {
        return 'CinetPay';
    }

    public function methods(): array
    {
        // Page de paiement hébergée : le client y choisit son opérateur Mobile Money / sa carte.
        return [
            ['id' => '', 'label' => 'CinetPay', 'desc' => '', 'icon' => '💳', 'countries' => null, 'group' => 'main'],
        ];
    }

    private function cfg(string $k, string $d = ''): string
    {
        return (string) env('cinetpay.' . $k, $d);
    }

    public function configured(): bool
    {
        return $this->cfg('apiKey') !== '' && $this->cfg('apiPassword') !== '';
    }

    private function base(): string
    {
        $u = rtrim($this->cfg('baseUrl'), '/');
        if ($u !== '') {
            return $u;
        }
        return str_starts_with($this->cfg('apiKey'), 'sk_test_') ? 'https://api.cinetpay.net' : 'https://api.cinetpay.co';
    }

    public function charge(float $xaf, string $localCurrency): array
    {
        $cur = strtoupper($this->cfg('currency', 'XAF'));
        return [$xaf, in_array($cur, ['XAF', 'XOF'], true) ? $cur : 'XAF']; // 1 XAF = 1 XOF : pas de conversion
    }

    /** @return array{ok:bool,code:int,json:array,error:string,raw:string} */
    private function http(string $method, string $path, ?array $body, ?string $bearer): array
    {
        $h = ['Content-Type: application/json', 'Accept: application/json'];
        if ($bearer !== null) {
            $h[] = 'Authorization: Bearer ' . $bearer;
        }
        $ch = curl_init($this->base() . $path);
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
            return ['ok' => false, 'code' => 0, 'json' => [], 'error' => $err ?: 'network', 'raw' => ''];
        }
        $json = json_decode((string) $raw, true);
        $json = is_array($json) ? $json : [];
        $msg = '';
        foreach (['description', 'message', 'status'] as $k) {
            if (isset($json[$k]) && is_string($json[$k]) && $json[$k] !== '') {
                $msg = $json[$k];
                break;
            }
        }
        if (isset($json['code']) && is_scalar($json['code'])) {
            $msg = trim('[' . $json['code'] . '] ' . $msg);
        }
        return [
            'ok' => $code >= 200 && $code < 300, 'code' => $code, 'json' => $json, 'error' => $msg,
            'raw' => mb_substr(trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $raw))), 0, 160),
        ];
    }

    /** Jeton Bearer (mis en cache ; renouvelé automatiquement s'il est refusé). */
    private function token(bool $fresh = false): string
    {
        $ck = 'cinetpay_tok_' . md5($this->base() . $this->cfg('apiKey'));
        if (! $fresh) {
            try {
                $t = cache($ck);
                if (is_string($t) && $t !== '') {
                    return $t;
                }
            } catch (\Throwable $e) {
                // cache indisponible : on se reconnecte à chaque appel
            }
        }
        $r = $this->http('POST', '/v1/oauth/login', ['api_key' => $this->cfg('apiKey'), 'api_password' => $this->cfg('apiPassword')], null);
        $t = (string) ($r['json']['access_token'] ?? $r['json']['data']['access_token'] ?? '');
        if ($t === '') {
            $this->authError = 'login ' . ($r['code'] > 0 ? 'HTTP ' . $r['code'] : 'reseau') . ' ' . ($r['error'] !== '' ? $r['error'] : $r['raw']);
            return '';
        }
        try {
            cache()->save($ck, $t, 3000);
        } catch (\Throwable $e) {
            // ignoré
        }
        return $t;
    }

    /** Appel authentifié ; un jeton refusé (401) est renouvelé une fois. */
    private function api(string $method, string $path, ?array $body = null): array
    {
        $r = ['ok' => false, 'code' => 0, 'json' => [], 'error' => 'auth', 'raw' => ''];
        for ($try = 0; $try < 2; $try++) {
            $tok = $this->token($try > 0);
            if ($tok === '') {
                return ['ok' => false, 'code' => 0, 'json' => [], 'error' => $this->authError, 'raw' => ''];
            }
            $r = $this->http($method, $path, $body, $tok);
            if ($r['code'] !== 401) {
                return $r;
            }
        }
        return $r;
    }

    /** Identité du professionnel connecté (CinetPay demande nom, prénom et e-mail du payeur). */
    private function customer(): array
    {
        $u = [];
        try {
            $u = db_connect()->table('users')->select('first_name,last_name,email')->where('id', (int) uid())->get()->getRowArray() ?: [];
        } catch (\Throwable $e) {
            // valeurs par défaut ci-dessous
        }
        $mail = trim((string) ($u['email'] ?? ''));
        if ($mail === '' || ! filter_var($mail, FILTER_VALIDATE_EMAIL)) {
            $host = (string) (parse_url(base_url(), PHP_URL_HOST) ?: 'ekiee.local');
            $mail = 'pro' . (int) uid() . '@' . $host; // comptes inscrits par téléphone : adresse technique
        }
        return [
            'first' => trim((string) ($u['first_name'] ?? '')) ?: 'Ekie',
            'last' => trim((string) ($u['last_name'] ?? '')) ?: 'Pro',
            'mail' => $mail,
        ];
    }

    public function collect(float $amount, string $currency, string $phone, string $countryIso, string $operator, string $description, string $externalRef): array
    {
        $c = $this->customer();
        $back = base_url('pro-area/pay/' . $externalRef);
        $lang = cur_lang();
        $payload = [
            'currency' => $currency,
            'merchant_transaction_id' => $externalRef,
            'amount' => (int) round($amount),
            'lang' => in_array($lang, ['fr', 'en'], true) ? $lang : 'fr',
            'designation' => mb_substr($description !== '' ? $description : 'Ekie', 0, 120),
            'client_email' => $c['mail'],
            'client_first_name' => $c['first'],
            'client_last_name' => $c['last'],
            'success_url' => $back,
            'failed_url' => $back,
            'notify_url' => base_url('payment/webhook'),
        ];
        $r = $this->api('POST', '/v1/payment', $payload);
        $d = isset($r['json']['data']) && is_array($r['json']['data']) ? $r['json']['data'] + $r['json'] : $r['json'];
        $url = (string) ($d['payment_url'] ?? '');
        if (! $r['ok'] || $url === '') {
            // Détail conservé dans payments.error (Admin › Paiements) et dans writable/logs : code HTTP + réponse de CinetPay.
            $err = $r['error'] !== '' && $r['code'] === 0 && str_starts_with($r['error'], 'login') ? $r['error']
                : trim(($r['code'] > 0 ? 'HTTP ' . $r['code'] : 'reseau') . ' ' . ($r['error'] !== '' ? $r['error'] : $r['raw']));
            log_message('error', 'CinetPay collect : ' . $err . ' (api ' . $this->base() . ')');
            return ['ok' => false, 'error' => $err];
        }
        // La notification et la vérification utilisent notre identifiant (merchant_transaction_id) : c'est la référence conservée.
        return ['ok' => true, 'reference' => $externalRef, 'ussd_code' => null, 'operator' => 'cinetpay', 'redirect_url' => $url, 'error' => ''];
    }

    public function status(string $reference, string $externalRef): ?array
    {
        $id = $externalRef !== '' ? $externalRef : $reference;
        if ($id === '') {
            return null;
        }
        $r = $this->api('GET', '/v1/payment/' . rawurlencode($id));
        $j = $r['json'];
        $d = isset($j['data']) && is_array($j['data']) ? $j['data'] + $j : $j;
        $s = strtoupper((string) ($d['status'] ?? ''));
        if (! $r['ok'] || $s === '') {
            return null;
        }
        if ($s === 'SUCCESS') {
            $st = 'SUCCESSFUL';
        } elseif (in_array($s, ['FAILED', 'INSUFFICIENT_BALANCE', 'REFUSED', 'CANCELED', 'CANCELLED'], true)) {
            $st = 'FAILED';
        } else {
            $st = 'PENDING'; // INITIATED, PENDING, EXPIRED… (jamais d'activation sur un statut incertain)
        }
        // Le montant n'est contrôlé que s'il est exprimé dans la devise facturée (sinon on ne compare pas).
        $amount = null;
        if (isset($d['amount']) && is_numeric($d['amount']) && in_array(strtoupper((string) ($d['currency'] ?? '')), ['XAF', 'XOF'], true)) {
            $amount = (float) $d['amount'];
        }
        return ['status' => $st, 'amount' => $amount, 'reason' => strtolower($s)];
    }

    /**
     * La notification CinetPay contient merchant_transaction_id, transaction_id et notify_token. Elle n'est qu'un signal :
     * aucun forfait n'est activé sans la revérification du statut auprès de l'API (status()). On refuse seulement les
     * notifications qui n'ont pas la forme attendue.
     */
    public function verifyWebhook(string $rawBody, \CodeIgniter\HTTP\IncomingRequest $req, array $params): bool
    {
        return isset($params['merchant_transaction_id'], $params['notify_token'])
            && is_scalar($params['merchant_transaction_id']) && (string) $params['merchant_transaction_id'] !== ''
            && is_scalar($params['notify_token']) && (string) $params['notify_token'] !== '';
    }
}
