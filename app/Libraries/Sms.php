<?php

namespace App\Libraries;

use Config\Database;

/**
 * File d'envoi SMS. Driver « log » : les SMS sont seulement consignés (Admin › SMS / WhatsApp).
 * Driver « http » : appel d'une passerelle SMS configurable dans Admin › Paramètres :
 *  - URL : peut contenir les variables (appel GET si le corps est vide) ;
 *  - corps : formulaire (a=b&c=d) ou JSON (s'il commence par { ou [) ;
 *  - en-têtes : « Bearer … », « Basic … » (→ Authorization) ou « Nom: valeur » ; plusieurs en-têtes séparés par ||.
 * Variables : {to} = +237677123456 · {to_digits} = 237677123456 · {to_local} = 677123456 · {message} · {from} (expéditeur :
 * « sms_from_otp » pour les codes de vérification, sinon « sms_from »).
 * « sms_only_dial » (ex. 237) limite l'envoi aux numéros de ces indicatifs ; les autres sont refusés sans appeler la passerelle.
 */
class Sms
{
    /** @return array{status:string,response:string} */
    public static function send(string $phone, string $message, string $kind = ''): array
    {
        $db = Database::connect();
        $db->table('sms_outbox')->insert(['phone' => $phone, 'body' => mb_substr($message, 0, 450), 'status' => 'queued', 'created_at' => date('Y-m-d H:i:s')]);
        $id = $db->insertID();
        $s = static fn (string $k): string => (string) ($db->table('settings')->where('k', $k)->get()->getRow('v') ?? '');
        $url = trim($s('sms_http_url'));
        if ($s('sms_driver') !== 'http' || $url === '') {
            return ['status' => 'queued', 'response' => 'driver_log'];
        }
        // Formats du numéro : avec +, chiffres seuls, sans indicatif pays
        $digits = (string) preg_replace('/\D+/', '', $phone);
        $only = array_filter(array_map('trim', explode(',', $s('sms_only_dial'))));
        if ($only) {
            $okDial = false;
            foreach ($only as $d) { if (str_starts_with($digits, (string) preg_replace('/\D+/', '', $d))) { $okDial = true; break; } }
            if (! $okDial) {
                $db->table('sms_outbox')->where('id', $id)->update(['status' => 'failed', 'response' => 'pays non couvert par la passerelle']);
                return ['status' => 'failed', 'response' => 'pays non couvert par la passerelle'];
            }
        }
        $local = $digits;
        $dials = array_map('strval', array_column($db->query('SELECT DISTINCT dial FROM countries')->getResultArray(), 'dial'));
        usort($dials, static fn ($a, $b) => strlen($b) <=> strlen($a));
        foreach ($dials as $d) {
            if ($d !== '' && str_starts_with($digits, $d) && strlen($digits) > strlen($d) + 5) {
                $local = substr($digits, strlen($d));
                break;
            }
        }
        $from = $kind === 'otp' && trim($s('sms_from_otp')) !== '' ? trim($s('sms_from_otp')) : trim($s('sms_from'));
        $raw = ['{to}' => '+' . $digits, '{to_digits}' => $digits, '{to_local}' => $local, '{message}' => $message, '{from}' => $from];
        $tpl = trim($s('sms_http_body'));
        $json = $tpl !== '' && ($tpl[0] === '{' || $tpl[0] === '[');
        $urlEnc = static fn ($v) => rawurlencode((string) $v);
        $jsonEnc = static fn ($v) => substr((string) json_encode((string) $v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 1, -1);
        $url = strtr($url, array_map($urlEnc, $raw));
        $post = $tpl !== '';
        $body = $post ? strtr($tpl, array_map($json ? $jsonEnc : $urlEnc, $raw)) : '';
        $h = [];
        if ($post) {
            $h[] = $json ? 'Content-Type: application/json' : 'Content-Type: application/x-www-form-urlencoded';
        }
        foreach (preg_split('/\|\||\r\n|\r|\n/', $s('sms_http_auth')) ?: [] as $line) {
            $line = trim($line);
            if ($line !== '') {
                $h[] = preg_match('/^[A-Za-z][A-Za-z0-9\-]*:\s*\S/', $line) ? $line : 'Authorization: ' . $line;
            }
        }
        $ch = curl_init($url);
        $opts = [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_HTTPHEADER => $h];
        if ($post) {
            $opts[CURLOPT_POST] = true;
            $opts[CURLOPT_POSTFIELDS] = $body;
        }
        curl_setopt_array($ch, $opts);
        $res = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        $ok = $res !== false && $code < 300;
        // Certaines passerelles répondent 200 même en cas d'erreur : on repère les réponses d'erreur courantes
        if ($ok && preg_match('/^\s*(ERR|ERROR|FAIL)|"success"\s*:\s*false|"status"\s*:\s*false|"status"\s*:\s*"(error|failed|fail)"/i', (string) $res)) {
            $ok = false;
        }
        $resp = $res === false ? 'réseau : ' . $err : 'HTTP ' . $code . ' ' . trim((string) $res);
        $db->table('sms_outbox')->where('id', $id)->update(['status' => $ok ? 'sent' : 'failed', 'response' => mb_substr($resp, 0, 250)]);
        return ['status' => $ok ? 'sent' : 'failed', 'response' => mb_substr($resp, 0, 250)];
    }
}
