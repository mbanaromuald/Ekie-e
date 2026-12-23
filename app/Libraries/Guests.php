<?php

namespace App\Libraries;

use Config\Database;

/**
 * Contact sans inscription : toute personne peut écrire à un professionnel. En coulisses elle reçoit une identité « invité »
 * (compte client sans mot de passe, ni e-mail, ni téléphone de connexion) retrouvée par un cookie ou un lien personnel.
 * Les numéros et e-mails de connexion restent libres : l'invité n'empêche jamais de créer un compte pro avec le même numéro.
 */
class Guests
{
    public const COOKIE = 'ek_g';

    /** Crée l'identité invité. @return array la ligne users */
    public static function create(string $fullName, string $phone, int $countryId, int $cityId, string $lang): array
    {
        $db = Database::connect();
        $parts = preg_split('/\s+/u', trim($fullName), 2);
        $now = date('Y-m-d H:i:s');
        $db->table('users')->insert([
            'role' => 'client', 'first_name' => mb_substr($parts[0], 0, 80), 'last_name' => mb_substr($parts[1] ?? '-', 0, 80), 'email' => null, 'phone' => null,
            'password_hash' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), 'country_id' => $countryId, 'city_id' => $cityId, 'lang' => $lang,
            'is_guest' => 1, 'guest_token' => bin2hex(random_bytes(20)), 'guest_contact' => $phone, 'notify_via' => '', 'verified_at' => $now, 'disclaimer_at' => $now, 'created_at' => $now,
        ]);
        return $db->table('users')->where('id', (int) $db->insertID())->get()->getRowArray();
    }

    public static function login(array $u): void
    {
        session()->set(['user_id' => (int) $u['id'], 'role' => $u['role'], 'name' => $u['first_name'], 'lang' => $u['lang'], 'guest' => 1]);
    }

    /** Retrouve l'invité d'après le cookie (appelé à chaque requête sans session). */
    public static function restore($request): void
    {
        if (session('user_id')) {
            return;
        }
        $tok = (string) $request->getCookie(self::COOKIE);
        if (! preg_match('/^[a-f0-9]{40}$/', $tok)) {
            return;
        }
        $u = Database::connect()->table('users')->where(['guest_token' => $tok, 'is_guest' => 1, 'status' => 'active'])->get()->getRowArray();
        if ($u) {
            self::login($u);
        }
    }

    public static function cookie(array $u): array
    {
        $secure = str_starts_with((string) base_url(), 'https://');
        try {
            $secure = $secure || service('request')->isSecure(); // (la fonction is_https() n'existe pas sur toutes les installations)
        } catch (\Throwable $e) {
            // on garde la valeur déduite de l'adresse du site
        }
        return ['name' => self::COOKIE, 'value' => $u['guest_token'], 'expire' => 60 * 60 * 24 * 365, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $secure];
    }

    public static function link(array $u, string $to = ''): string
    {
        return base_url('g/' . $u['guest_token'] . ($to !== '' ? '?to=' . rawurlencode($to) : ''));
    }

    /**
     * Envoie PAR E-MAIL le lien personnel de l'invité (jamais par SMS) : le lien ouvre directement $to sans mot de passe.
     * Le texte du message ($title, $body) est déjà traduit ; le reste de l'e-mail est rédigé dans la langue de l'invité.
     */
    public static function emailLink(array $guest, string $to, string $title, string $body = ''): bool
    {
        $mail = trim((string) ($guest['guest_email'] ?? ''));
        if ($mail === '' || empty($guest['guest_token'])) {
            return false;
        }
        $url = self::link($guest, $to);
        try {
            return (bool) Notifier::inLang((string) ($guest['lang'] ?? 'fr'), static fn () => Mailer::send(
                $mail,
                'Ekié-e · ' . $title,
                view('emails/guest_link', ['title' => $title, 'body' => $body, 'url' => $url])
            ));
        } catch (\Throwable $e) {
            log_message('error', 'Guests::emailLink : ' . $e->getMessage());
            return false;
        }
    }
}
