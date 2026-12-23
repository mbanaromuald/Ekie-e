<?php

namespace App\Libraries;

use Config\Database;

/**
 * Notifications « push » vers le téléphone (application installée ou navigateur), même quand Ekié-e est fermé :
 * le téléphone sonne et vibre comme pour un SMS.
 *
 * Norme Web Push (RFC 8030), authentification VAPID (RFC 8292) et chiffrement du message aes128gcm (RFC 8291),
 * faits avec l'extension OpenSSL de PHP : aucune bibliothèque à installer.
 * Les clés VAPID sont créées automatiquement au premier besoin et gardées dans la table settings.
 */
class WebPush
{
    /** Clé publique VAPID (base64url), transmise au navigateur pour l'abonnement. '' si OpenSSL ne gère pas les courbes elliptiques. */
    public static function publicKey(): string
    {
        return self::keys()['public'] ?? '';
    }

    /** Envoie la notification à tous les appareils abonnés de l'utilisateur. Ne lève jamais d'exception. */
    public static function toUser(int $userId, array $payload): void
    {
        try {
            $db = Database::connect();
            if (! $db->tableExists('push_subscriptions')) {
                return;
            }
            $subs = $db->table('push_subscriptions')->where('user_id', $userId)->get()->getResultArray();
            if (! $subs || ! self::keys()) {
                return;
            }
            $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            foreach ($subs as $s) {
                $code = self::send($s, $json);
                if ($code === 404 || $code === 410) { // abonnement expiré ou retiré du téléphone
                    $db->table('push_subscriptions')->where('id', (int) $s['id'])->delete();
                } elseif ($code >= 200 && $code < 300) {
                    $db->table('push_subscriptions')->where('id', (int) $s['id'])->update(['last_ok_at' => date('Y-m-d H:i:s')]);
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'WebPush : ' . $e->getMessage());
        }
    }

    /** Envoie un message chiffré à un abonnement ; renvoie le code HTTP du service push (0 si échec réseau). */
    public static function send(array $sub, string $payload): int
    {
        $body = self::encrypt($payload, self::b64d($sub['p256dh']), self::b64d($sub['auth']));
        $k = self::keys();
        $u = parse_url($sub['endpoint']);
        $jwt = self::jwt(['aud' => $u['scheme'] . '://' . $u['host'], 'exp' => time() + 12 * 3600, 'sub' => 'mailto:' . (setting('contact_email', '') ?: 'contact@ekiee.com')], $k['private']);
        $ch = curl_init($sub['endpoint']);
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_HTTPHEADER => ['Content-Type: application/octet-stream', 'Content-Encoding: aes128gcm', 'TTL: 86400', 'Urgency: high',
                'Authorization: vapid t=' . $jwt . ', k=' . $k['public']],
        ]);
        $res = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($code >= 400 || $res === false) {
            log_message('error', 'WebPush HTTP ' . $code . ' ' . ($res === false ? curl_error($ch) : mb_substr((string) $res, 0, 200)));
        }
        curl_close($ch);
        return $code;
    }

    /** Chiffrement aes128gcm (RFC 8291) : en-tête (sel, taille d'enregistrement, clé publique éphémère) + texte chiffré. */
    public static function encrypt(string $plain, string $uaPublic, string $authSecret): string
    {
        $eph = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $asPublic = self::rawPublic($eph);
        $shared = openssl_pkey_derive(self::pemPublic($uaPublic), $eph, 32);
        if ($shared === false) {
            throw new \RuntimeException('clé du navigateur invalide');
        }
        $ikm = hash_hkdf('sha256', $shared, 32, "WebPush: info\0" . $uaPublic . $asPublic, $authSecret);
        $salt = random_bytes(16);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
        $cipher = openssl_encrypt($plain . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);
        return $salt . pack('N', 4096) . chr(65) . $asPublic . $cipher . $tag;
    }

    /** Jeton VAPID signé ES256 (signature brute r||s de 64 octets, comme l'exige JWT). */
    public static function jwt(array $claims, string $pem): string
    {
        $data = self::b64e('{"typ":"JWT","alg":"ES256"}') . '.' . self::b64e(json_encode($claims, JSON_UNESCAPED_SLASHES));
        openssl_sign($data, $der, $pem, OPENSSL_ALGO_SHA256);
        // DER : 30 len 02 lenR R 02 lenS S -> R et S sur 32 octets chacun
        $o = 3; $lr = ord($der[$o]); $r = substr($der, $o + 1, $lr); $o += 1 + $lr + 1; $ls = ord($der[$o]); $s = substr($der, $o + 1, $ls);
        $fix = static fn (string $x): string => str_pad(ltrim($x, "\0"), 32, "\0", STR_PAD_LEFT);
        return $data . '.' . self::b64e($fix($r) . $fix($s));
    }

    /** Clés VAPID : créées une fois, puis lues dans settings (vapid_private en PEM, vapid_public en base64url). */
    private static function keys(): array
    {
        static $k = null;
        if ($k !== null) {
            return $k;
        }
        $priv = (string) setting('vapid_private', '');
        $pub = (string) setting('vapid_public', '');
        if ($priv === '' || $pub === '') {
            $key = @openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
            if (! $key || ! openssl_pkey_export($key, $priv)) {
                log_message('error', 'WebPush : OpenSSL ne peut pas créer de clé EC (prime256v1).');
                return $k = [];
            }
            $pub = self::b64e(self::rawPublic($key));
            $db = Database::connect();
            foreach (['vapid_private' => $priv, 'vapid_public' => $pub] as $kk => $v) {
                $db->query('INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)', [$kk, $v]);
            }
        }
        return $k = ['private' => $priv, 'public' => $pub];
    }

    private static function rawPublic($key): string
    {
        $d = openssl_pkey_get_details($key)['ec'];
        return "\x04" . str_pad($d['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['y'], 32, "\0", STR_PAD_LEFT);
    }

    /** Clé publique brute (65 octets) -> PEM SubjectPublicKeyInfo P-256. */
    private static function pemPublic(string $raw)
    {
        $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $raw;
        return openssl_pkey_get_public("-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n");
    }

    public static function b64e(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }

    public static function b64d(string $s): string
    {
        return (string) base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4));
    }
}
