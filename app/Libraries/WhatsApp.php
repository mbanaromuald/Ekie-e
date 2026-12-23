<?php

namespace App\Libraries;

use Config\Database;

/**
 * Envoi WhatsApp. Réglage « wa_driver » :
 *  - log   : le message est seulement consigné (Admin › SMS / WhatsApp) ;
 *  - cloud : WhatsApp Business Cloud API de Meta (modèle de message « authentification » pour les codes) ;
 *  - http  : passerelle WhatsApp quelconque (URL + corps avec {to} et {message}).
 */
class WhatsApp
{
    public static function enabled(): bool
    {
        $d = (string) setting('wa_driver', 'log');
        return ($d === 'cloud' && setting('wa_cloud_phone_id', '') !== '' && setting('wa_cloud_token', '') !== '')
            || ($d === 'http' && setting('wa_http_url', '') !== '');
    }

    /** @param string|null $code  non nul : message d'authentification (modèle approuvé) ; sinon texte libre */
    public static function send(string $phone, string $message, ?string $code = null): bool
    {
        $db = Database::connect();
        $db->table('sms_outbox')->insert(['phone' => $phone, 'body' => mb_substr($message, 0, 450), 'status' => 'queued', 'channel' => 'whatsapp', 'created_at' => date('Y-m-d H:i:s')]);
        $id = $db->insertID();
        if (! self::enabled()) {
            return false;
        }
        $to = preg_replace('/\D+/', '', $phone);
        if ((string) setting('wa_driver', 'log') === 'cloud') {
            $url = 'https://graph.facebook.com/v21.0/' . rawurlencode((string) setting('wa_cloud_phone_id', '')) . '/messages';
            $payload = ['messaging_product' => 'whatsapp', 'to' => $to];
            if ($code !== null) {
                $payload += ['type' => 'template', 'template' => ['name' => (string) setting('wa_cloud_template', 'ekiee_code'), 'language' => ['code' => (string) setting('wa_cloud_lang', 'fr')],
                    'components' => [
                        ['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $code]]],
                        ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [['type' => 'text', 'text' => $code]]],
                    ]]];
            } else {
                $payload += ['type' => 'text', 'text' => ['body' => mb_substr($message, 0, 1000)]];
            }
            $headers = ['Content-Type: application/json', 'Authorization: Bearer ' . setting('wa_cloud_token', '')];
            $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
        } else {
            $url = (string) setting('wa_http_url', '');
            $body = strtr((string) setting('wa_http_body', 'to={to}&message={message}'), ['{to}' => rawurlencode($to), '{message}' => rawurlencode($message)]);
            $headers = ['Content-Type: application/x-www-form-urlencoded'];
            if (setting('wa_http_auth', '') !== '') {
                $headers[] = 'Authorization: ' . setting('wa_http_auth', '');
            }
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_HTTPHEADER => $headers]);
        $res = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $ok = $res !== false && $http < 300;
        $db->table('sms_outbox')->where('id', $id)->update(['status' => $ok ? 'sent' : 'failed', 'response' => mb_substr((string) $res, 0, 250)]);
        return $ok;
    }
}
