<?php

namespace App\Libraries;

use Config\Database;

class Notifier
{
    /** Notification dans l'app + SMS si l'utilisateur n'a pas de smartphone (sms_only). Texte déjà traduit. */
    public static function to(int $userId, string $type, string $title, string $body = '', ?string $link = null, bool $sms = true, bool $read = false): void
    {
        $db = Database::connect();
        $db->table('notifications')->insert(['user_id' => $userId, 'type' => mb_substr($type, 0, 30), 'title' => mb_substr($title, 0, 160), 'body' => mb_substr($body, 0, 500), 'link' => $link, 'read_at' => $read ? date('Y-m-d H:i:s') : null, 'created_at' => date('Y-m-d H:i:s')]);
        if (! $read) { // le téléphone sonne et vibre, même application fermée
            WebPush::toUser($userId, ['t' => mb_substr($title, 0, 160), 'b' => mb_substr($body, 0, 300), 'u' => base_url(ltrim((string) ($link ?: 'notifications'), '/')), 'tag' => 'ek-' . $db->insertID(), 'sec' => $type === 'security']);
        }
        if ($sms) {
            $u = $db->table('users')->select('phone,sms_only,is_guest,guest_token,guest_email,lang')->where('id', $userId)->get()->getRowArray();
            if ($u) {
                if ((int) $u['is_guest'] === 1) {
                    // Client sans compte : lien direct vers la conversation PAR E-MAIL (jamais de SMS ni de WhatsApp).
                    if ($link && $u['guest_email']) {
                        Guests::emailLink($u, $link, $title, $body);
                    }
                } elseif ($u['phone'] && (int) $u['sms_only'] === 1) {
                    Sms::send('+' . $u['phone'], 'Ekié-e: ' . $title . ($body ? ' - ' . $body : ''));
                }
            }
        }
    }

    /** Exécute $fn avec la langue du destinataire (pour que la notification soit lue dans sa langue). */
    public static function inLang(string $lang, callable $fn): mixed
    {
        $svc = service('language');
        $prev = $svc->getLocale();
        $svc->setLocale(in_array($lang, ['fr', 'en', 'pt', 'es', 'ar', 'mg'], true) ? $lang : 'fr');
        try {
            return $fn();
        } finally {
            $svc->setLocale($prev);
        }
    }

    /**
     * Notifie un utilisateur d'une opération, dans SA langue : $titleKey / $bodyKey sont des clés de traduction.
     * Ne lève jamais d'exception : une notification ratée ne doit pas faire échouer l'opération.
     */
    public static function user(int $userId, string $type, string $titleKey, array $vars = [], ?string $bodyKey = null, ?string $link = null, bool $sms = true, bool $read = false): void
    {
        try {
            $u = Database::connect()->table('users')->select('lang')->where('id', $userId)->get()->getRowArray();
            if (! $u) {
                return;
            }
            [$title, $body] = self::inLang((string) $u['lang'], static function () use ($titleKey, $bodyKey, $vars) {
                foreach ($vars as $k => $v) { // « xxx_k » : la valeur est une clé de traduction, rendue dans la langue du destinataire
                    if (str_ends_with((string) $k, '_k')) { $vars[substr((string) $k, 0, -2)] = t((string) $v); }
                }
                return [t($titleKey, $vars), $bodyKey ? t($bodyKey, $vars) : ''];
            });
            self::to($userId, $type, $title, $body, $link, $sms, $read);
        } catch (\Throwable $e) {
            log_message('error', 'Notifier::user ' . $e->getMessage());
        }
    }

    /** Notifie tous les administrateurs actifs (sauf $except, en général celui qui a fait l'opération). */
    public static function admins(string $type, string $titleKey, array $vars = [], ?string $bodyKey = null, ?string $link = null, int $except = 0): void
    {
        try {
            if ($except > 0 && ! isset($vars['admin'])) { $vars['admin'] = self::name($except); }
            $rows = Database::connect()->query("SELECT id FROM users WHERE role='admin' AND status='active' AND id<>?", [$except])->getResultArray();
            foreach ($rows as $a) {
                self::user((int) $a['id'], $type, $titleKey, $vars, $bodyKey, $link, false);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Notifier::admins ' . $e->getMessage());
        }
    }

    /** Prénom + nom d'un utilisateur (pour les notifications). */
    public static function name(int $userId): string
    {
        $u = Database::connect()->table('users')->select('first_name,last_name')->where('id', $userId)->get()->getRowArray();
        return $u ? trim($u['first_name'] . ' ' . $u['last_name']) : '#' . $userId;
    }
}
