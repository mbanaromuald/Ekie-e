<?php

namespace App\Libraries;

use Config\Database;

/**
 * Code de vérification à l'inscription, envoyé par SMS, WhatsApp ou e-mail (au choix de la personne).
 * Seuls les canaux réellement utilisables sont proposés : tant qu'aucun n'est configuré, l'inscription n'exige aucun code.
 */
class Otp
{
    public const TTL = 900;
    public const MAX_TRIES = 5;

    private static function h(string $code, int $uid): string
    {
        return hash_hmac('sha256', $code . '|' . $uid, 'ekiee-otp|' . (string) (config('Encryption')->key ?? '') . '|' . (string) env('app.baseURL', ''));
    }

    /** Canaux d'envoi utilisables. */
    public static function channels(bool $hasEmail = true): array
    {
        $c = [];
        if ((string) setting('sms_driver', 'log') === 'http' && setting('sms_http_url', '') !== '') { $c[] = 'sms'; }
        if (WhatsApp::enabled()) { $c[] = 'whatsapp'; }
        if ($hasEmail && (string) env('email.protocol', '') !== '') { $c[] = 'email'; }
        return $c;
    }

    /** La vérification est-elle exigée pour cette personne ? */
    public static function required(bool $hasEmail = true): bool
    {
        return (string) setting('signup_verify', '1') === '1' && self::channels($hasEmail) !== [];
    }

    /** @return string 'sent' | 'too_many' | 'bad_channel' | 'failed' (la passerelle a refusé l'envoi) */
    public static function send(array $user, string $channel, string $ip): string
    {
        $db = Database::connect();
        if (! in_array($channel, self::channels(! empty($user['email'])), true)) {
            return 'bad_channel';
        }
        $since = date('Y-m-d H:i:s', time() - 3600);
        if ((int) $db->query('SELECT COUNT(*) c FROM otp_codes WHERE user_id=? AND created_at>?', [$user['id'], $since])->getRow()->c >= 5
            || (int) $db->query('SELECT COUNT(*) c FROM otp_codes WHERE ip=? AND created_at>?', [$ip, $since])->getRow()->c >= 12) {
            return 'too_many';
        }
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $db->table('otp_codes')->where(['user_id' => $user['id'], 'used_at' => null])->update(['used_at' => date('Y-m-d H:i:s')]); // un seul code valable à la fois
        $db->table('otp_codes')->insert([
            'user_id' => $user['id'], 'channel' => $channel, 'code_hash' => self::h($code, (int) $user['id']), 'ip' => $ip,
            'expires_at' => date('Y-m-d H:i:s', time() + self::TTL), 'created_at' => date('Y-m-d H:i:s'),
        ]);
        $failed = false;
        Notifier::inLang((string) $user['lang'], static function () use ($user, $channel, $code, &$failed): void {
            $text = t('otp.msg', ['code' => $code]);
            if ($channel === 'sms') {
                $failed = Sms::send('+' . $user['phone'], $text, 'otp')['status'] === 'failed';
            } elseif ($channel === 'whatsapp') {
                WhatsApp::send('+' . $user['phone'], $text, $code);
            } else {
                Mailer::send($user['email'], t('otp.mail_subject'), view('emails/otp', ['code' => $code, 'name' => $user['first_name']]));
            }
        });
        return $failed ? 'failed' : 'sent';
    }

    public static function verify(int $userId, string $code): bool
    {
        $db = Database::connect();
        $r = $db->query('SELECT * FROM otp_codes WHERE user_id=? AND used_at IS NULL AND expires_at>NOW() AND attempts<? ORDER BY id DESC LIMIT 1', [$userId, self::MAX_TRIES])->getRowArray();
        if (! $r || ! preg_match('/^\d{6}$/', $code)) {
            return false;
        }
        if (! hash_equals($r['code_hash'], self::h($code, $userId))) {
            $db->query('UPDATE otp_codes SET attempts=attempts+1 WHERE id=?', [$r['id']]);
            return false;
        }
        $db->table('otp_codes')->where('user_id', $userId)->where('used_at', null)->update(['used_at' => date('Y-m-d H:i:s')]);
        $db->table('users')->where('id', $userId)->update(['verified_at' => date('Y-m-d H:i:s')]);
        return true;
    }

    /** Destination masquée affichée à l'utilisateur (+237 6•• ••• 12, j•••@mail.com). */
    public static function mask(array $user, string $channel): string
    {
        if ($channel === 'email') {
            [$a, $b] = array_pad(explode('@', (string) $user['email'], 2), 2, '');
            return mb_substr($a, 0, 1) . '•••@' . $b;
        }
        $p = (string) $user['phone'];
        return '+' . mb_substr($p, 0, 3) . ' ••• ' . mb_substr($p, -2);
    }
}
