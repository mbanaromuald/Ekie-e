<?php

namespace App\Libraries;

use Config\Database;

/**
 * Migrations automatiques et idempotentes : une base déjà en production est mise à niveau au premier chargement de page
 * après le déploiement (aucune manipulation SQL à faire). La version appliquée est mémorisée dans settings.schema_version.
 */
class Migrator
{
    public const VERSION = 9;
    private static bool $ran = false;

    public static function run(): void
    {
        if (self::$ran) {
            return;
        }
        self::$ran = true;
        try {
            $db = Database::connect();
            $row = $db->query("SELECT v FROM settings WHERE k='schema_version'")->getRowArray();
            $from = $row ? (int) $row['v'] : 0;
            if ($from >= self::VERSION) {
                return;
            }
            if (! (int) $db->query("SELECT GET_LOCK('ekiee_migrate', 10) l")->getRow('l')) {
                return;
            }
            try {
                self::apply($db, $from);
                $db->query("INSERT INTO settings (k,v) VALUES ('schema_version',?) ON DUPLICATE KEY UPDATE v=VALUES(v)", [(string) self::VERSION]);
            } finally {
                $db->query("SELECT RELEASE_LOCK('ekiee_migrate')");
            }
        } catch (\Throwable $e) {
            log_message('error', 'Migrator: ' . $e->getMessage());
        }
    }

    private static function col($db, string $table, string $col, string $ddl): void
    {
        if (! $db->query('SHOW COLUMNS FROM `' . $table . '` LIKE ?', [$col])->getNumRows()) {
            $db->query('ALTER TABLE `' . $table . '` ADD COLUMN `' . $col . '` ' . $ddl);
            if (! $db->query('SHOW COLUMNS FROM `' . $table . '` LIKE ?', [$col])->getNumRows()) { // en production une erreur SQL ne lève pas d'exception : on vérifie
                throw new \RuntimeException('Colonne ' . $table . '.' . $col . ' non créée (droit ALTER manquant ?). Exécutez dans phpMyAdmin : ALTER TABLE ' . $table . ' ADD COLUMN ' . $col . ' ' . $ddl . ';');
            }
        }
    }

    private static function apply($db, int $from): void
    {
        if ($from < 1) {
            self::v1($db);
        }
        if ($from < 2) {
            self::v2($db);
        }
        if ($from < 3) {
            self::v3($db);
        }
        if ($from < 4) {
            self::v4($db);
        }
        if ($from < 5) {
            self::v5($db);
        }
        if ($from < 6) {
            self::v6($db);
        }
        if ($from < 7) {
            self::v7($db);
        }
        if ($from < 8) {
            self::v8($db);
        }
        if ($from < 9) {
            self::v9($db);
        }
    }

    /** Version 9 : notifications push sur le téléphone (nouvelle table) + opportunités proposées par les pros (motif de refus). */
    private static function v9($db): void
    {
        $db->query('CREATE TABLE IF NOT EXISTS push_subscriptions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, endpoint TEXT NOT NULL, endpoint_hash CHAR(64) NOT NULL,
  p256dh VARCHAR(120) NOT NULL, auth VARCHAR(40) NOT NULL, ua VARCHAR(190) NOT NULL DEFAULT \'\',
  created_at DATETIME NOT NULL, last_ok_at DATETIME NULL,
  UNIQUE KEY uq_push_endpoint (endpoint_hash), KEY idx_push_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        if (! $db->query("SHOW TABLES LIKE 'push_subscriptions'")->getNumRows()) {
            throw new \RuntimeException('Table push_subscriptions non créée (droit CREATE manquant ?) : exécutez le SQL du guide de mise à jour v14 dans phpMyAdmin.');
        }
        self::col($db, 'announcements', 'review_note', "VARCHAR(255) NOT NULL DEFAULT ''");
    }

    /** Version 8 : langue malgache (noms des catégories, métiers et pays). */
    private static function v8($db): void
    {
        foreach (['categories', 'professions', 'countries'] as $t) { self::col($db, $t, 'name_mg', "VARCHAR(90) NOT NULL DEFAULT ''"); }
        foreach (SeedNames::CATEGORIES_MG as $slug => $mg) { $db->query("UPDATE categories SET name_mg=? WHERE slug=? AND name_mg=''", [$mg, $slug]); }
        foreach (SeedNames::PROFESSIONS_MG as $slug => $mg) { $db->query("UPDATE professions SET name_mg=? WHERE slug=? AND name_mg=''", [$mg, $slug]); }
        foreach (SeedNames::COUNTRIES_MG as $iso => $mg) { $db->query("UPDATE countries SET name_mg=? WHERE iso=? AND name_mg=''", [$mg, $iso]); }
        // Tout ce qui n'est pas encore traduit reprend le nom français (modifiable dans Admin › Métiers / Catégories)
        foreach (['categories', 'professions', 'countries'] as $t) { $db->query("UPDATE `$t` SET name_mg=name_fr WHERE name_mg=''"); }
    }

    /** Version 7 : rubrique Annonces (opportunités). Crée UNE nouvelle table ; ne modifie aucune table ni donnée existante. */
    private static function v7($db): void
    {
        $db->query('CREATE TABLE IF NOT EXISTS announcements (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, title VARCHAR(190) NOT NULL, body TEXT NOT NULL,
  country_id INT UNSIGNED NULL, city_id INT UNSIGNED NULL, profession_id INT UNSIGNED NULL,
  budget VARCHAR(80) NOT NULL DEFAULT \'\', contact_name VARCHAR(120) NOT NULL DEFAULT \'\', contact_phone VARCHAR(20) NOT NULL DEFAULT \'\',
  status VARCHAR(10) NOT NULL DEFAULT \'draft\', published_at DATETIME NULL, expires_at DATE NULL, author_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL, updated_at DATETIME NULL,
  KEY idx_ann_pub (status,published_at), KEY idx_ann_city (city_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        if (! $db->query("SHOW TABLES LIKE 'announcements'")->getNumRows()) { // création refusée (droits MySQL ?) : la migration sera rejouée
            throw new \RuntimeException('Table announcements non créée : exécutez database/schema.sql (bloc Annonces) dans phpMyAdmin.');
        }
    }

    /** Version 6 : revérifie (avec contrôle de réussite) les colonnes des versions 4 et 5, au cas où une modification silencieusement refusée aurait marqué la base « à jour ». */
    private static function v6($db): void
    {
        self::col($db, 'profiles', 'quartier', "VARCHAR(100) NOT NULL DEFAULT ''");
        self::col($db, 'users', 'guest_email', 'VARCHAR(150) NULL');
    }

    /** Version 5 : e-mail du client sans compte (reçoit son lien personnel). Ajoute UNE colonne facultative à users ; aucune donnée existante n'est modifiée. */
    private static function v5($db): void
    {
        self::col($db, 'users', 'guest_email', 'VARCHAR(150) NULL');
    }

    /** Version 4 : quartier du professionnel (précision géographique). Ajoute UNE colonne facultative à profiles ; aucune donnée existante n'est modifiée. */
    private static function v4($db): void
    {
        self::col($db, 'profiles', 'quartier', "VARCHAR(100) NOT NULL DEFAULT ''");
    }

    /** Version 3 : Ékie-news (actualités + comptes désinscrits). Crée deux NOUVELLES tables ; ne modifie aucune table ni donnée existante. */
    private static function v3($db): void
    {
        $db->query('CREATE TABLE IF NOT EXISTS news_posts (
          id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, slug VARCHAR(160) NOT NULL, title VARCHAR(190) NOT NULL,
          excerpt VARCHAR(300) NOT NULL DEFAULT \'\', body MEDIUMTEXT NOT NULL, cover VARCHAR(190) NULL,
          status VARCHAR(10) NOT NULL DEFAULT \'draft\', published_at DATETIME NULL, author_id INT UNSIGNED NULL,
          mail_status VARCHAR(10) NOT NULL DEFAULT \'none\', mail_total INT UNSIGNED NOT NULL DEFAULT 0, mail_sent INT UNSIGNED NOT NULL DEFAULT 0,
          mail_failed INT UNSIGNED NOT NULL DEFAULT 0, mail_last_id INT UNSIGNED NOT NULL DEFAULT 0, mail_at DATETIME NULL,
          created_at DATETIME NOT NULL, updated_at DATETIME NULL,
          UNIQUE KEY uq_news_slug (slug), KEY idx_news_pub (status,published_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        $db->query('CREATE TABLE IF NOT EXISTS news_optouts (
          user_id INT UNSIGNED NOT NULL PRIMARY KEY, created_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        foreach (['news_posts', 'news_optouts'] as $t) {
            if (! $db->query("SHOW TABLES LIKE '" . $t . "'")->getNumRows()) { // création refusée (droits MySQL ?) : la migration sera rejouée
                throw new \RuntimeException('Table ' . $t . ' non créée : exécutez database/schema.sql (bloc Ékie-news) dans phpMyAdmin.');
            }
        }
    }

    /** Version 2 : signalements à l'administrateur (problème, faux compte professionnel). Ne touche à aucune donnée existante. */
    private static function v2($db): void
    {
        $db->query('CREATE TABLE IF NOT EXISTS reports (
          id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, kind VARCHAR(12) NOT NULL DEFAULT \'problem\', reporter_id INT UNSIGNED NULL,
          reporter_name VARCHAR(160) NOT NULL DEFAULT \'\', reporter_contact VARCHAR(160) NOT NULL DEFAULT \'\',
          target_profile_id INT UNSIGNED NULL, target_user_id INT UNSIGNED NULL, target_label VARCHAR(190) NOT NULL DEFAULT \'\',
          message TEXT NOT NULL, status VARCHAR(12) NOT NULL DEFAULT \'new\', admin_note VARCHAR(500) NULL, handled_by INT UNSIGNED NULL,
          lang CHAR(2) NOT NULL DEFAULT \'fr\', ip VARCHAR(45) NULL, created_at DATETIME NOT NULL, updated_at DATETIME NULL,
          KEY idx_rep_status (status,created_at), KEY idx_rep_target (target_user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        if (! $db->query("SHOW TABLES LIKE 'reports'")->getNumRows()) { // création refusée (droits MySQL ?) : on n'enregistre pas la version, la migration sera rejouée
            throw new \RuntimeException('Table reports non créée : exécutez database/schema.sql (bloc reports) dans phpMyAdmin.');
        }
    }

    /** Version 1 : arabe, émojis des métiers, contacts sans compte, vérification d'inscription, demandes hors zone, Culture. */
    private static function v1($db): void
    {
        // ---- Langue arabe, émojis des métiers
        foreach (['categories', 'professions', 'countries'] as $t) { self::col($db, $t, 'name_ar', "VARCHAR(90) NOT NULL DEFAULT ''"); }
        self::col($db, 'professions', 'icon', "VARCHAR(16) NOT NULL DEFAULT ''");

        // ---- Utilisateurs : vérification du compte, contacts sans compte
        self::col($db, 'users', 'verified_at', 'DATETIME NULL');
        self::col($db, 'users', 'is_guest', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::col($db, 'users', 'guest_token', 'CHAR(40) NULL');
        self::col($db, 'users', 'guest_contact', 'VARCHAR(20) NULL');
        self::col($db, 'users', 'notify_via', "VARCHAR(10) NOT NULL DEFAULT ''");
        if (! $db->query("SHOW INDEX FROM `users` WHERE Column_name='guest_token'")->getNumRows()) {
            $db->query('ALTER TABLE `users` ADD UNIQUE KEY uq_user_guest_token (guest_token)');
        }
        $db->query('UPDATE users SET verified_at=created_at WHERE verified_at IS NULL'); // comptes existants : déjà vérifiés

        // ---- Demandes hors zone (leads) : message du client, signature, relances
        self::col($db, 'leads', 'message', 'TEXT NULL');
        self::col($db, 'leads', 'agreement', "VARCHAR(10) NOT NULL DEFAULT 'waiver'");
        self::col($db, 'leads', 'signed_name', 'VARCHAR(160) NULL');
        self::col($db, 'leads', 'signed_at', 'DATETIME NULL');
        self::col($db, 'leads', 'notified_at', 'DATETIME NULL');
        self::col($db, 'leads', 'notified_count', 'SMALLINT UNSIGNED NOT NULL DEFAULT 0');
        self::col($db, 'leads', 'converted_at', 'DATETIME NULL');
        self::col($db, 'leads', 'conversation_id', 'INT UNSIGNED NULL');

        // ---- SMS / WhatsApp
        self::col($db, 'sms_outbox', 'channel', "VARCHAR(10) NOT NULL DEFAULT 'sms'");

        // ---- Codes de vérification à l'inscription
        $db->query('CREATE TABLE IF NOT EXISTS otp_codes (
          id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, channel VARCHAR(10) NOT NULL, code_hash CHAR(64) NOT NULL,
          attempts TINYINT UNSIGNED NOT NULL DEFAULT 0, ip VARCHAR(45) NULL, expires_at DATETIME NOT NULL, used_at DATETIME NULL, created_at DATETIME NOT NULL,
          KEY idx_otp_user (user_id,used_at), CONSTRAINT fk_otp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        // ---- Catégorie « Artisanat » → « Culture »
        if (! $db->query("SELECT id FROM categories WHERE slug='culture'")->getNumRows()) {
            $db->query("UPDATE categories SET slug='culture', icon='🎭', name_fr='Culture', name_en='Culture', name_pt='Cultura', name_es='Cultura' WHERE slug='artisanat'");
        }

        // ---- Noms arabes + émojis des données d'origine ; le reste reprend le nom français tant qu'il n'est pas traduit
        foreach (SeedNames::CATEGORIES as $slug => $ar) { $db->query("UPDATE categories SET name_ar=? WHERE slug=? AND name_ar=''", [$ar, $slug]); }
        foreach (SeedNames::PROFESSIONS as $slug => $ar) { $db->query("UPDATE professions SET name_ar=? WHERE slug=? AND name_ar=''", [$ar, $slug]); }
        foreach (SeedNames::COUNTRIES as $iso => $ar) { $db->query("UPDATE countries SET name_ar=? WHERE iso=? AND name_ar=''", [$ar, $iso]); }
        foreach (['categories', 'professions', 'countries'] as $t) { $db->query("UPDATE `$t` SET name_ar=name_fr WHERE name_ar=''"); }

        // ---- Réglages par défaut
        foreach (['works_visibility' => 'plan', 'signup_verify' => '1', 'wa_driver' => 'log', 'wa_cloud_template' => 'ekiee_code', 'wa_cloud_lang' => 'fr', 'wa_http_body' => 'to={to}&message={message}'] as $k => $v) {
            $db->query('INSERT IGNORE INTO settings (k,v) VALUES (?,?)', [$k, $v]);
        }
    }
}
