-- Ekié-e : schéma MySQL 5.7+/8 / MariaDB 10.3+ (utf8mb4, InnoDB)
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS countries (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  iso CHAR(2) NOT NULL UNIQUE,
  name_fr VARCHAR(90) NOT NULL, name_en VARCHAR(90) NOT NULL, name_pt VARCHAR(90) NOT NULL, name_es VARCHAR(90) NOT NULL, name_ar VARCHAR(90) NOT NULL DEFAULT '',
  dial VARCHAR(6) NOT NULL, currency CHAR(3) NOT NULL DEFAULT 'XAF', active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS cities (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  country_id INT UNSIGNED NOT NULL, name VARCHAR(90) NOT NULL,
  UNIQUE KEY uq_city (country_id,name),
  CONSTRAINT fk_city_country FOREIGN KEY (country_id) REFERENCES countries(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, slug VARCHAR(40) NOT NULL UNIQUE, icon VARCHAR(16) NOT NULL, sort INT NOT NULL DEFAULT 0,
  name_fr VARCHAR(90) NOT NULL, name_en VARCHAR(90) NOT NULL, name_pt VARCHAR(90) NOT NULL, name_es VARCHAR(90) NOT NULL, name_ar VARCHAR(90) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS professions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, category_id INT UNSIGNED NOT NULL, slug VARCHAR(60) NOT NULL UNIQUE,
  name_fr VARCHAR(90) NOT NULL, name_en VARCHAR(90) NOT NULL, name_pt VARCHAR(90) NOT NULL, name_es VARCHAR(90) NOT NULL, name_ar VARCHAR(90) NOT NULL DEFAULT '', icon VARCHAR(16) NOT NULL DEFAULT '',
  status ENUM('active','pending') NOT NULL DEFAULT 'active', created_by INT UNSIGNED NULL, created_at DATETIME NULL,
  KEY idx_prof_cat (category_id), KEY idx_prof_status (status),
  CONSTRAINT fk_prof_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role ENUM('client','pro','agent','admin') NOT NULL DEFAULT 'client',
  first_name VARCHAR(80) NOT NULL, last_name VARCHAR(80) NOT NULL,
  email VARCHAR(150) NULL UNIQUE, phone VARCHAR(20) NULL UNIQUE, password_hash VARCHAR(255) NOT NULL,
  country_id INT UNSIGNED NULL, city_id INT UNSIGNED NULL, nationality CHAR(2) NULL, lang CHAR(2) NOT NULL DEFAULT 'fr',
  avatar VARCHAR(190) NULL, disclaimer_at DATETIME NULL, sms_only TINYINT(1) NOT NULL DEFAULT 0, status ENUM('active','blocked') NOT NULL DEFAULT 'active',
  created_by INT UNSIGNED NULL, is_demo TINYINT(1) NOT NULL DEFAULT 0, last_login DATETIME NULL,
  verified_at DATETIME NULL, is_guest TINYINT(1) NOT NULL DEFAULT 0, guest_token CHAR(40) NULL UNIQUE, guest_contact VARCHAR(20) NULL, notify_via VARCHAR(10) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL, updated_at DATETIME NULL,
  KEY idx_user_role (role),
  CONSTRAINT fk_user_country FOREIGN KEY (country_id) REFERENCES countries(id) ON DELETE SET NULL,
  CONSTRAINT fk_user_city FOREIGN KEY (city_id) REFERENCES cities(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS profiles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL UNIQUE, profession_id INT UNSIGNED NOT NULL,
  country_id INT UNSIGNED NOT NULL, city_id INT UNSIGNED NOT NULL,
  headline VARCHAR(160) NOT NULL DEFAULT '', bio TEXT NULL, years_exp TINYINT UNSIGNED NOT NULL DEFAULT 0,
  verified TINYINT(1) NOT NULL DEFAULT 0, visible TINYINT(1) NOT NULL DEFAULT 1,
  jobs_done INT UNSIGNED NOT NULL DEFAULT 0, rating_avg DECIMAL(3,2) NOT NULL DEFAULT 0, reviews_count INT UNSIGNED NOT NULL DEFAULT 0,
  stars TINYINT UNSIGNED NOT NULL DEFAULT 0, views INT UNSIGNED NOT NULL DEFAULT 0, is_demo TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL, updated_at DATETIME NULL,
  KEY idx_prof_search (visible,profession_id,city_id), KEY idx_prof_country (country_id), KEY idx_prof_stars (stars,rating_avg),
  CONSTRAINT fk_pf_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_pf_prof FOREIGN KEY (profession_id) REFERENCES professions(id),
  CONSTRAINT fk_pf_country FOREIGN KEY (country_id) REFERENCES countries(id),
  CONSTRAINT fk_pf_city FOREIGN KEY (city_id) REFERENCES cities(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS profile_media (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, profile_id INT UNSIGNED NOT NULL, type ENUM('image','video') NOT NULL,
  path VARCHAR(190) NOT NULL, caption VARCHAR(160) NOT NULL DEFAULT '', created_at DATETIME NOT NULL, KEY idx_media_pf (profile_id),
  CONSTRAINT fk_media_pf FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS plans (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, code VARCHAR(20) NOT NULL UNIQUE, name VARCHAR(60) NOT NULL,
  cities_limit SMALLINT UNSIGNED NOT NULL DEFAULT 0, price INT UNSIGNED NOT NULL DEFAULT 0, sort INT NOT NULL DEFAULT 0, active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, plan_id INT UNSIGNED NOT NULL,
  external_reference VARCHAR(64) NOT NULL UNIQUE, gateway VARCHAR(12) NOT NULL DEFAULT 'wmm', gateway_reference VARCHAR(120) NULL, amount_xaf INT UNSIGNED NOT NULL DEFAULT 0, amount DECIMAL(14,2) NOT NULL, currency CHAR(3) NOT NULL DEFAULT 'XAF', country_iso CHAR(2) NULL,
  phone VARCHAR(20) NOT NULL, operator VARCHAR(40) NULL, ussd_code VARCHAR(40) NULL, checkout_url VARCHAR(250) NULL, cities_json TEXT NOT NULL,
  status ENUM('pending','successful','failed') NOT NULL DEFAULT 'pending', error VARCHAR(255) NULL, created_at DATETIME NOT NULL, updated_at DATETIME NULL,
  KEY idx_pay_user (user_id), KEY idx_pay_status (status),
  CONSTRAINT fk_pay_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_pay_plan FOREIGN KEY (plan_id) REFERENCES plans(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS subscriptions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, plan_id INT UNSIGNED NOT NULL, payment_id INT UNSIGNED NULL,
  source ENUM('payment','free','admin') NOT NULL DEFAULT 'payment', status ENUM('active','expired','cancelled') NOT NULL DEFAULT 'active',
  starts_at DATETIME NOT NULL, ends_at DATETIME NOT NULL, created_at DATETIME NOT NULL, KEY idx_sub_user (user_id,status,ends_at),
  CONSTRAINT fk_sub_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_sub_plan FOREIGN KEY (plan_id) REFERENCES plans(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS subscription_cities (
  subscription_id INT UNSIGNED NOT NULL, city_id INT UNSIGNED NOT NULL, PRIMARY KEY (subscription_id,city_id), KEY idx_sc_city (city_id),
  CONSTRAINT fk_sc_sub FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE CASCADE,
  CONSTRAINT fk_sc_city FOREIGN KEY (city_id) REFERENCES cities(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS conversations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, type ENUM('direct','team') NOT NULL DEFAULT 'direct',
  owner_id INT UNSIGNED NOT NULL, pro_user_id INT UNSIGNED NULL, city_id INT UNSIGNED NULL,
  agreement ENUM('waiver','contract') NOT NULL DEFAULT 'waiver', owner_signed_name VARCHAR(160) NULL, owner_signed_at DATETIME NULL,
  pro_signed_name VARCHAR(160) NULL, pro_signed_at DATETIME NULL, last_message_at DATETIME NOT NULL, created_at DATETIME NOT NULL,
  KEY idx_cv_owner (owner_id), KEY idx_cv_pro (pro_user_id), KEY idx_cv_type (type,last_message_at),
  CONSTRAINT fk_cv_owner FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_cv_pro FOREIGN KEY (pro_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, conversation_id INT UNSIGNED NOT NULL, sender_id INT UNSIGNED NOT NULL,
  body TEXT NOT NULL, read_at DATETIME NULL, created_at DATETIME NOT NULL, KEY idx_msg_cv (conversation_id,id),
  CONSTRAINT fk_msg_cv FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  CONSTRAINT fk_msg_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, profile_id INT UNSIGNED NOT NULL, client_id INT UNSIGNED NOT NULL, conversation_id INT UNSIGNED NOT NULL UNIQUE,
  rating TINYINT UNSIGNED NOT NULL, comment VARCHAR(500) NOT NULL DEFAULT '', created_at DATETIME NOT NULL, KEY idx_rev_pf (profile_id),
  CONSTRAINT fk_rev_pf FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_rev_client FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_rev_cv FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS leads (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, profile_id INT UNSIGNED NOT NULL, client_id INT UNSIGNED NOT NULL, city_id INT UNSIGNED NOT NULL,
  locked TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL,
  message TEXT NULL, agreement VARCHAR(10) NOT NULL DEFAULT 'waiver', signed_name VARCHAR(160) NULL, signed_at DATETIME NULL, notified_at DATETIME NULL,
  notified_count SMALLINT UNSIGNED NOT NULL DEFAULT 0, converted_at DATETIME NULL, conversation_id INT UNSIGNED NULL, KEY idx_lead_pf (profile_id,created_at),
  CONSTRAINT fk_lead_pf FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_lead_client FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, type VARCHAR(30) NOT NULL, title VARCHAR(160) NOT NULL,
  body VARCHAR(500) NOT NULL DEFAULT '', link VARCHAR(190) NULL, read_at DATETIME NULL, created_at DATETIME NOT NULL, KEY idx_notif_user (user_id,read_at),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sms_outbox (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, phone VARCHAR(20) NOT NULL, body VARCHAR(480) NOT NULL,
  status ENUM('queued','sent','failed') NOT NULL DEFAULT 'queued', response VARCHAR(255) NULL, created_at DATETIME NOT NULL, channel VARCHAR(10) NOT NULL DEFAULT 'sms'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, ip VARCHAR(45) NOT NULL, identifier VARCHAR(150) NOT NULL, created_at DATETIME NOT NULL, KEY idx_la (ip,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS settings (k VARCHAR(60) PRIMARY KEY, v TEXT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS consents (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NULL, ip VARCHAR(45) NOT NULL, version VARCHAR(10) NOT NULL,
  prefs TINYINT(1) NOT NULL DEFAULT 0, user_agent VARCHAR(190) NULL, created_at DATETIME NOT NULL, KEY idx_consent_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS newsletter_subscribers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, email VARCHAR(150) NOT NULL UNIQUE, lang CHAR(2) NOT NULL DEFAULT 'fr', token CHAR(32) NOT NULL,
  ip VARCHAR(45) NULL, created_at DATETIME NOT NULL, unsubscribed_at DATETIME NULL, KEY idx_ns_active (unsubscribed_at,lang)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS newsletter_campaigns (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, subject VARCHAR(190) NOT NULL, body TEXT NOT NULL, btn_label VARCHAR(60) NULL, btn_url VARCHAR(250) NULL,
  lang_filter CHAR(2) NULL, total INT UNSIGNED NOT NULL DEFAULT 0, sent INT UNSIGNED NOT NULL DEFAULT 0, failed INT UNSIGNED NOT NULL DEFAULT 0,
  last_id INT UNSIGNED NOT NULL DEFAULT 0, status ENUM('sending','done') NOT NULL DEFAULT 'sending', created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS password_resets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, token_hash CHAR(64) NOT NULL, code_hash CHAR(64) NOT NULL,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0, ip VARCHAR(45) NULL, expires_at DATETIME NOT NULL, used_at DATETIME NULL, created_at DATETIME NOT NULL,
  KEY idx_pr_user (user_id,used_at), KEY idx_pr_token (token_hash), CONSTRAINT fk_pr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS otp_codes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, channel VARCHAR(10) NOT NULL, code_hash CHAR(64) NOT NULL,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0, ip VARCHAR(45) NULL, expires_at DATETIME NOT NULL, used_at DATETIME NULL, created_at DATETIME NOT NULL,
  KEY idx_otp_user (user_id,used_at), CONSTRAINT fk_otp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS reports (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, kind VARCHAR(12) NOT NULL DEFAULT 'problem', reporter_id INT UNSIGNED NULL,
  reporter_name VARCHAR(160) NOT NULL DEFAULT '', reporter_contact VARCHAR(160) NOT NULL DEFAULT '',
  target_profile_id INT UNSIGNED NULL, target_user_id INT UNSIGNED NULL, target_label VARCHAR(190) NOT NULL DEFAULT '',
  message TEXT NOT NULL, status VARCHAR(12) NOT NULL DEFAULT 'new', admin_note VARCHAR(500) NULL, handled_by INT UNSIGNED NULL,
  lang CHAR(2) NOT NULL DEFAULT 'fr', ip VARCHAR(45) NULL, created_at DATETIME NOT NULL, updated_at DATETIME NULL,
  KEY idx_rep_status (status,created_at), KEY idx_rep_target (target_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Ékie-news : actualités + comptes désinscrits (créées automatiquement par Migrator, version 3)
CREATE TABLE IF NOT EXISTS news_posts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, slug VARCHAR(160) NOT NULL, title VARCHAR(190) NOT NULL,
  excerpt VARCHAR(300) NOT NULL DEFAULT '', body MEDIUMTEXT NOT NULL, cover VARCHAR(190) NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'draft', published_at DATETIME NULL, author_id INT UNSIGNED NULL,
  mail_status VARCHAR(10) NOT NULL DEFAULT 'none', mail_total INT UNSIGNED NOT NULL DEFAULT 0, mail_sent INT UNSIGNED NOT NULL DEFAULT 0,
  mail_failed INT UNSIGNED NOT NULL DEFAULT 0, mail_last_id INT UNSIGNED NOT NULL DEFAULT 0, mail_at DATETIME NULL,
  created_at DATETIME NOT NULL, updated_at DATETIME NULL,
  UNIQUE KEY uq_news_slug (slug), KEY idx_news_pub (status,published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS news_optouts (
  user_id INT UNSIGNED NOT NULL PRIMARY KEY, created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Annonces d'opportunités (créée automatiquement par Migrator, version 7)
CREATE TABLE IF NOT EXISTS announcements (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, title VARCHAR(190) NOT NULL, body TEXT NOT NULL,
  country_id INT UNSIGNED NULL, city_id INT UNSIGNED NULL, profession_id INT UNSIGNED NULL,
  budget VARCHAR(80) NOT NULL DEFAULT '', contact_name VARCHAR(120) NOT NULL DEFAULT '', contact_phone VARCHAR(20) NOT NULL DEFAULT '',
  status VARCHAR(10) NOT NULL DEFAULT 'draft', published_at DATETIME NULL, expires_at DATE NULL, author_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL, updated_at DATETIME NULL,
  KEY idx_ann_pub (status,published_at), KEY idx_ann_city (city_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
