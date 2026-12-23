<?php

namespace App\Libraries;

use Config\Database;

/**
 * Mot de passe oublié : un code à 6 chiffres (SMS ou e-mail) et, par e-mail, un lien à usage unique.
 * Codes et jetons ne sont jamais stockés en clair ; 5 essais maximum par demande, validité 30 minutes.
 */
class PasswordReset
{
    public const TTL = 1800;
    public const MAX_TRIES = 5;

    public static function ensureTable(): void
    {
        Database::connect()->query('CREATE TABLE IF NOT EXISTS password_resets (
          id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, token_hash CHAR(64) NOT NULL, code_hash CHAR(64) NOT NULL,
          attempts TINYINT UNSIGNED NOT NULL DEFAULT 0, ip VARCHAR(45) NULL, expires_at DATETIME NOT NULL, used_at DATETIME NULL, created_at DATETIME NOT NULL,
          KEY idx_pr_user (user_id,used_at), KEY idx_pr_token (token_hash), CONSTRAINT fk_pr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }

    private static function h(string $v, string $salt = ''): string
    {
        return hash_hmac('sha256', $v . '|' . $salt, 'ekiee-pr|' . (string) (config('Encryption')->key ?? '') . '|' . (string) env('app.baseURL', ''));
    }

    /** Retrouve un compte par e-mail ou téléphone (même logique que la connexion). */
    public static function findUser(string $ident): ?array
    {
        $db = Database::connect();
        $ident = trim($ident);
        if ($ident === '') {
            return null;
        }
        if (str_contains($ident, '@')) {
            return $db->table('users')->where('email', mb_strtolower($ident))->get()->getRowArray() ?: null;
        }
        $d = preg_replace('/\D+/', '', $ident);
        if (strlen((string) $d) < 8) {
            return null;
        }
        $rows = $db->query('SELECT * FROM users WHERE phone=? OR phone LIKE ? LIMIT 2', [$d, '%' . ltrim((string) $d, '0')])->getResultArray();
        foreach ($rows as $r) {
            if ($r['phone'] === $d) {
                return $r;
            }
        }
        return count($rows) === 1 ? $rows[0] : null;
    }

    /** @return string 'sent' | 'too_many' (jamais d'indication sur l'existence du compte) */
    public static function request(string $ident, string $ip): string
    {
        self::ensureTable();
        $db = Database::connect();
        $db->table('password_resets')->where('created_at <', date('Y-m-d H:i:s', time() - 86400))->delete();
        if ((int) $db->query('SELECT COUNT(*) c FROM password_resets WHERE ip=? AND created_at>?', [$ip, date('Y-m-d H:i:s', time() - 900)])->getRow()->c >= 5) {
            return 'too_many';
        }
        $user = self::findUser($ident);
        // Trace de la demande même si le compte n'existe pas (limite par IP) : on enregistre une ligne neutre rattachée à aucun compte → ignorée
        if (! $user || $user['status'] !== 'active') {
            return 'sent';
        }
        if ((int) $db->query('SELECT COUNT(*) c FROM password_resets WHERE user_id=? AND created_at>?', [$user['id'], date('Y-m-d H:i:s', time() - 3600)])->getRow()->c >= 5) {
            return 'sent';
        }
        $token = bin2hex(random_bytes(24));
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $now = date('Y-m-d H:i:s');
        $db->table('password_resets')->insert([
            'user_id' => $user['id'], 'token_hash' => self::h($token), 'code_hash' => self::h($code, (string) $user['id']),
            'ip' => $ip, 'expires_at' => date('Y-m-d H:i:s', time() + self::TTL), 'created_at' => $now,
        ]);
        $viaEmail = str_contains($ident, '@');
        Notifier::inLang((string) $user['lang'], static function () use ($user, $code, $token, $viaEmail): void {
            if (($viaEmail || ! $user['phone']) && $user['email']) {
                $link = base_url('reset-password/' . $token);
                Mailer::send($user['email'], t('pr.mail_subject'), view('emails/password_reset', ['code' => $code, 'link' => $link, 'name' => $user['first_name']]));
            }
            if (! $viaEmail && $user['phone']) {
                Sms::send('+' . $user['phone'], t('pr.sms', ['code' => $code]), 'otp');
                if ($user['email']) {
                    Mailer::send($user['email'], t('pr.mail_subject'), view('emails/password_reset', ['code' => $code, 'link' => base_url('reset-password'), 'name' => $user['first_name']]));
                }
            }
        });
        return 'sent';
    }

    /** Une demande encore valable pour ce lien (sans consommer d'essai). */
    public static function peekToken(string $token): bool
    {
        self::ensureTable();
        return (bool) Database::connect()->query('SELECT id FROM password_resets WHERE token_hash=? AND used_at IS NULL AND expires_at>NOW() AND attempts<?', [self::h($token), self::MAX_TRIES])->getRowArray();
    }

    /** @return array|null la demande + 'user' si le lien ou le code sont bons ; sinon null (et un essai de moins). */
    public static function verify(string $token, string $ident, string $code): ?array
    {
        self::ensureTable();
        $db = Database::connect();
        if ($token !== '') {
            $r = $db->query('SELECT * FROM password_resets WHERE token_hash=? AND used_at IS NULL AND expires_at>NOW() AND attempts<? LIMIT 1', [self::h($token), self::MAX_TRIES])->getRowArray();
            if (! $r) {
                return null;
            }
            $r['user'] = $db->table('users')->where('id', $r['user_id'])->get()->getRowArray();
            return $r['user'] && $r['user']['status'] === 'active' ? $r : null;
        }
        $user = self::findUser($ident);
        if (! $user || $user['status'] !== 'active' || ! preg_match('/^\d{6}$/', $code)) {
            return null;
        }
        $r = $db->query('SELECT * FROM password_resets WHERE user_id=? AND used_at IS NULL AND expires_at>NOW() AND attempts<? ORDER BY id DESC LIMIT 1', [$user['id'], self::MAX_TRIES])->getRowArray();
        if (! $r) {
            return null;
        }
        if (! hash_equals($r['code_hash'], self::h($code, (string) $user['id']))) {
            $db->query('UPDATE password_resets SET attempts=attempts+1 WHERE id=?', [$r['id']]);
            return null;
        }
        $r['user'] = $user;
        return $r;
    }

    public static function complete(array $reset, string $newPassword): void
    {
        $db = Database::connect();
        $now = date('Y-m-d H:i:s');
        $db->table('users')->where('id', $reset['user_id'])->update(['password_hash' => password_hash($newPassword, PASSWORD_DEFAULT), 'updated_at' => $now]);
        $db->table('password_resets')->where('user_id', $reset['user_id'])->where('used_at', null)->update(['used_at' => $now]);
        $u = $reset['user'];
        Notifier::user((int) $u['id'], 'security', 'n.pwd_changed', [], 'n.pwd_changed_b', '/notifications', true);
        Notifier::admins('security', 'a.pwd_reset', ['name' => $u['first_name'] . ' ' . $u['last_name']], null, '/admin/users/' . $u['id']);
    }
}
