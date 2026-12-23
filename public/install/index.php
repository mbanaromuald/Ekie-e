<?php
/**
 * Installateur Ekié-e — autonome (ne dépend pas de CodeIgniter).
 * Vérifie le serveur, crée la base MySQL, importe le schéma et les données, crée l'administrateur et écrit le fichier .env.
 */
declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '0');
session_start();

const MIN_PHP = '8.1.0';
$ROOT = dirname(__DIR__, 2);
$LOCK = $ROOT . '/writable/install.lock';
$h = static fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

if (is_file($LOCK)) {
    page('Ekié-e est déjà installé', '<div class="card"><h1>✅ Déjà installé</h1><p>Pour réinstaller, supprimez <code>writable/install.lock</code> (et le fichier <code>.env</code> si besoin), puis rechargez cette page.</p><p>Pour votre sécurité, supprimez le dossier <code>public/install</code>.</p></div>');
    exit;
}
if (empty($_SESSION['t'])) { $_SESSION['t'] = bin2hex(random_bytes(16)); }

/* ---------- Détection du chemin d'installation ---------- */
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$pos = strpos($uri, '/install');
$basePath = rtrim($pos === false ? '/' : substr($uri, 0, $pos), '/') . '/';
$https = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' || ($_SERVER['SERVER_PORT'] ?? '') == 443;
$guessUrl = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $basePath;

/* ---------- Prérequis ---------- */
function checks(string $ROOT): array
{
    $c = [];
    $c[] = ['PHP ≥ ' . MIN_PHP, version_compare(PHP_VERSION, MIN_PHP, '>='), PHP_VERSION, true];
    foreach (['intl' => 'intl', 'mbstring' => 'mbstring', 'mysqli' => 'mysqli (MySQL)', 'curl' => 'curl (Campay)', 'fileinfo' => 'fileinfo (envoi de photos)', 'json' => 'json', 'openssl' => 'openssl'] as $e => $label) {
        $c[] = ['Extension ' . $label, extension_loaded($e), extension_loaded($e) ? 'OK' : 'manquante', true];
    }
    $fw = is_file($ROOT . '/vendor/autoload.php') && is_file($ROOT . '/vendor/codeigniter4/framework/system/Boot.php');
    $fw = $fw || is_file($ROOT . '/system/Boot.php');
    $c[] = ['Framework CodeIgniter 4 (dossier vendor/ ou system/)', $fw, $fw ? 'OK' : 'à ajouter — voir LISEZMOI', true];
    foreach (['writable', 'writable/cache', 'writable/logs', 'writable/session', 'public/uploads'] as $d) {
        if (! is_dir($ROOT . '/' . $d)) { @mkdir($ROOT . '/' . $d, 0775, true); }
        $c[] = ['Écriture : ' . $d, is_writable($ROOT . '/' . $d), is_writable($ROOT . '/' . $d) ? 'OK' : 'chmod 775', true];
    }
    $c[] = ['Écriture à la racine (fichier .env)', is_writable($ROOT), is_writable($ROOT) ? 'OK' : 'chmod 775', true];
    $toB = static function (string $v): int { $v = trim($v); $n = (int) $v; return match (strtolower(substr($v, -1))) { 'g' => $n * 1073741824, 'm' => $n * 1048576, 'k' => $n * 1024, default => $n }; };
    $up = $toB((string) ini_get('upload_max_filesize')); $post = $toB((string) ini_get('post_max_size'));
    $c[] = ['upload_max_filesize ≥ 10M (vidéos)', $up >= 10485760, (string) ini_get('upload_max_filesize') . ($up >= 10485760 ? '' : ' — à augmenter dans cPanel › MultiPHP INI'), false];
    $c[] = ['post_max_size ≥ 50M (5 fichiers à l’inscription)', $post >= 52428800, (string) ini_get('post_max_size') . ($post >= 52428800 ? '' : ' — à augmenter dans cPanel › MultiPHP INI'), false];
    foreach (['schema.sql', 'seed.sql'] as $f) { $c[] = ['Fichier database/' . $f, is_file($ROOT . '/database/' . $f), 'OK', true]; }
    return $c;
}
$checks = checks($ROOT);
$ready = ! in_array(false, array_map(static fn ($x) => $x[1] || ! $x[3], $checks), true);

/* ---------- Traitement ---------- */
$errors = [];
$old = ['base_url' => $guessUrl, 'db_host' => 'localhost', 'db_port' => '3306', 'db_name' => '', 'db_user' => '', 'db_pass' => '', 'create_db' => '', 'a_first' => '', 'a_last' => '', 'a_email' => '', 'a_phone' => '', 'a_pass' => '', 'demo' => '1', 'lang' => 'fr', 'campay_env' => 'demo', 'campay_user' => '', 'campay_pass' => '', 'campay_key' => '', 'pay_driver' => 'geniuspay', 'gp_key' => '', 'gp_secret' => '', 'gp_whsec' => '', 'wmm_url' => '', 'wmm_key' => '', 'wmm_secret' => '', 'geo' => '1', 'mail_from' => '', 'smtp_host' => '', 'smtp_port' => '587', 'smtp_user' => '', 'smtp_pass' => '', 'smtp_crypto' => 'tls'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $_) { $old[$k] = trim((string) ($_POST[$k] ?? '')); }
    $old['demo'] = isset($_POST['demo']) ? '1' : '';
    $old['create_db'] = isset($_POST['create_db']) ? '1' : '';
    $old['geo'] = isset($_POST['geo']) ? '1' : '';
    if (! hash_equals($_SESSION['t'], (string) ($_POST['token'] ?? ''))) { $errors[] = 'Session expirée, rechargez la page.'; }
    if (! $ready) { $errors[] = 'Corrigez d’abord les prérequis en rouge.'; }
    if (! preg_match('#^https?://[^\s]+$#', $old['base_url'])) { $errors[] = 'URL du site invalide.'; }
    if (! preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $old['db_name'])) { $errors[] = 'Nom de base invalide (lettres, chiffres, _ et - uniquement).'; }
    if ($old['db_user'] === '') { $errors[] = 'Utilisateur MySQL requis.'; }
    if (preg_match("/['\\r\\n]/", $old['db_pass'] . $old['campay_pass'] . $old['campay_key'] . $old['campay_user'] . $old['wmm_url'] . $old['wmm_key'] . $old['gp_key'] . $old['gp_secret'] . $old['gp_whsec'] . $old['wmm_secret'] . $old['smtp_pass'] . $old['smtp_user'] . $old['smtp_host'] . $old['mail_from'])) { $errors[] = "Les mots de passe ne doivent pas contenir d'apostrophe ni de saut de ligne."; }
    if (mb_strlen($old['a_first']) < 2 || mb_strlen($old['a_last']) < 2) { $errors[] = "Nom et prénom de l'administrateur requis."; }
    if (! filter_var($old['a_email'], FILTER_VALIDATE_EMAIL)) { $errors[] = 'E-mail administrateur invalide.'; }
    $phone = preg_replace('/\D+/', '', $old['a_phone']);
    if ($old['a_phone'] !== '' && (strlen($phone) < 8 || strlen($phone) > 15)) { $errors[] = 'Téléphone administrateur invalide (format international, ex. 237677000000).'; }
    if (strlen($old['a_pass']) < 8) { $errors[] = "Mot de passe administrateur : 8 caractères minimum."; }
    if (! in_array($old['lang'], ['fr', 'en', 'pt', 'es'], true)) { $old['lang'] = 'fr'; }
    if ($old['mail_from'] !== '' && ! filter_var($old['mail_from'], FILTER_VALIDATE_EMAIL)) { $errors[] = 'E-mail expéditeur invalide.'; }
    if (! in_array($old['smtp_crypto'], ['tls', 'ssl', ''], true)) { $old['smtp_crypto'] = 'tls'; }
    $log = [];
    if (! $errors) {
        try {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            try {
                $db = new mysqli($old['db_host'], $old['db_user'], $old['db_pass'], $old['db_name'], (int) $old['db_port']);
            } catch (mysqli_sql_exception $e) {
                if ($old['create_db'] === '' || $e->getCode() !== 1049) { throw $e; }
                $root = new mysqli($old['db_host'], $old['db_user'], $old['db_pass'], '', (int) $old['db_port']);
                $root->query('CREATE DATABASE `' . $old['db_name'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                $root->close();
                $db = new mysqli($old['db_host'], $old['db_user'], $old['db_pass'], $old['db_name'], (int) $old['db_port']);
                $log[] = 'Base « ' . $old['db_name'] . ' » créée.';
            }
            $db->set_charset('utf8mb4');
            $log[] = 'Connexion MySQL réussie (' . $db->server_info . ').';
            $run = static function (mysqli $db, string $file, array $repl = []): int {
                $n = 0; $buf = '';
                foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
                    $t = trim($line);
                    if ($t === '' || str_starts_with($t, '--')) { continue; }
                    $buf .= ' ' . $line;
                    if (str_ends_with($t, ';')) {
                        $sql = $repl ? strtr($buf, $repl) : $buf;
                        try { $db->query($sql); } catch (mysqli_sql_exception $e) { throw new RuntimeException(basename($file) . ' : ' . $e->getMessage() . ' → ' . mb_substr(trim($sql), 0, 140)); }
                        $n++; $buf = '';
                    }
                }
                return $n;
            };
            $log[] = 'Schéma : ' . $run($db, $ROOT . '/database/schema.sql') . ' instructions.';
            $log[] = 'Données de base (54 pays, villes, métiers, offres) : ' . $run($db, $ROOT . '/database/seed.sql') . ' instructions.';
            $db->query('SET FOREIGN_KEY_CHECKS=1');
            if ($old['demo'] === '1' && is_file($ROOT . '/database/demo.sql')) {
                $has = (int) $db->query('SELECT COUNT(*) c FROM users WHERE is_demo=1')->fetch_assoc()['c'];
                if ($has === 0) {
                    $demoHash = password_hash('Demo@2026', PASSWORD_DEFAULT);
                    $log[] = 'Données d’exemple : ' . $run($db, $ROOT . '/database/demo.sql', ['{{DEMO_HASH}}' => $demoHash]) . ' instructions.';
                } else { $log[] = 'Données d’exemple déjà présentes.'; }
            }
            $st = $db->prepare("INSERT INTO users (role,first_name,last_name,email,phone,password_hash,lang,created_at) VALUES ('admin',?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash),role='admin'");
            $em = mb_strtolower($old['a_email']); $ph = $phone !== '' ? $phone : null; $hash = password_hash($old['a_pass'], PASSWORD_DEFAULT);
            $st->bind_param('ssssss', $old['a_first'], $old['a_last'], $em, $ph, $hash, $old['lang']);
            $st->execute();
            $log[] = 'Compte administrateur créé.';
            $db->query("INSERT INTO settings (k,v) VALUES ('site_name','Ekié-e') ON DUPLICATE KEY UPDATE k=k");
            $db->close();

            /* Compléter app/ avec les fichiers de configuration standards du framework (sans écraser les nôtres) */
            $starter = $ROOT . '/vendor/codeigniter4/framework/app';
            $copied = 0;
            $copy = static function (string $src, string $dst) use (&$copy, &$copied): void {
                if (! is_dir($dst)) { mkdir($dst, 0775, true); }
                foreach (scandir($src) as $f) {
                    if ($f === '.' || $f === '..') { continue; }
                    if (is_dir("$src/$f")) { $copy("$src/$f", "$dst/$f"); }
                    elseif (! file_exists("$dst/$f") && ! str_starts_with($f, '.git')) { copy("$src/$f", "$dst/$f"); $copied++; }
                }
            };
            if (is_dir($starter)) { $copy($starter, $ROOT . '/app'); }
            $log[] = 'Configuration CodeIgniter complétée (' . $copied . ' fichiers standards ajoutés).';
            foreach (['cache', 'logs', 'session', 'uploads', 'debugbar'] as $d) {
                @mkdir($ROOT . '/writable/' . $d, 0775, true);
                if (! is_file($ROOT . '/writable/' . $d . '/index.html')) { @file_put_contents($ROOT . '/writable/' . $d . '/index.html', '<!doctype html><title>403</title>'); }
            }

            /* Fichier .env */
            $env = "#--------------------------------------------------------------------\n# Ekié-e — généré par l'installateur le " . date('Y-m-d H:i') . "\n#--------------------------------------------------------------------\n"
                . "CI_ENVIRONMENT = production\n\n"
                . "app.baseURL = '" . rtrim($old['base_url'], '/') . "/'\n"
                . "app.indexPage = ''\n"
                . "app.defaultLocale = '" . $old['lang'] . "'\n"
                . ($https ? "app.forceGlobalSecureRequests = true\ncookie.secure = true\n" : '')
                . "\ndatabase.default.hostname = '" . $old['db_host'] . "'\n"
                . "database.default.database = '" . $old['db_name'] . "'\n"
                . "database.default.username = '" . $old['db_user'] . "'\n"
                . "database.default.password = '" . $old['db_pass'] . "'\n"
                . "database.default.DBDriver = MySQLi\n"
                . "database.default.port = " . (int) $old['db_port'] . "\n"
                . "database.default.charset = utf8mb4\n"
                . "database.default.DBCollat = utf8mb4_unicode_ci\n\n"
                . "encryption.key = hex2bin:" . bin2hex(random_bytes(32)) . "\n"
                . "security.regenerate = false\n\n"
                . "# Paiement Mobile Money : passerelle active (wmm = WorldMobile Money | campay)\n"
                . "payment.driver = " . (in_array($old['pay_driver'], ['campay', 'wmm'], true) ? $old['pay_driver'] : 'geniuspay') . "\n"
                . "# GeniusPay (https://geniuspay.ci/docs/api) : clés pk_… / sk_… (sandbox ou live), mode checkout ou pawapay\n"
                . "geniuspay.apiKey = '" . $old['gp_key'] . "'\n"
                . "geniuspay.apiSecret = '" . $old['gp_secret'] . "'\n"

                . "geniuspay.webhookSecret = '" . $old['gp_whsec'] . "'\n"
                . "# WorldMobile Money : valeurs fournies avec la documentation de votre compte marchand\n"
                . "wmm.baseUrl = '" . $old['wmm_url'] . "'\n"
                . "wmm.apiKey = '" . $old['wmm_key'] . "'\n"
                . "wmm.apiSecret = '" . $old['wmm_secret'] . "'\n"
                . "wmm.authScheme = Bearer\n"
                . "wmm.authHeader = Authorization\n"
                . "wmm.collectPath = '/payments/collect'\n"
                . "wmm.statusPath = '/payments/{reference}'\n"
                . "wmm.webhookSecret = ''\n"
                . "wmm.signatureHeader = X-Signature\n\n"
                . "# Campay (alternative) : demo = https://demo.campay.net — prod = https://www.campay.net\n"
                . "campay.env = " . ($old['campay_env'] === 'prod' ? 'prod' : 'demo') . "\n"
                . "campay.username = '" . $old['campay_user'] . "'\n"
                . "campay.password = '" . $old['campay_pass'] . "'\n"
                . "campay.webhookKey = '" . $old['campay_key'] . "'\n\n"
                . "# E-mails (newsletter) : protocol = mail (fonction PHP) ou smtp\n"
                . "email.fromEmail = '" . ($old['mail_from'] !== '' ? $old['mail_from'] : $em) . "'\n"
                . "email.fromName = 'Ekié-e'\n"
                . "email.mailType = html\n"
                . ($old['smtp_host'] !== '' ? "email.protocol = smtp\nemail.SMTPHost = '" . $old['smtp_host'] . "'\nemail.SMTPUser = '" . $old['smtp_user'] . "'\nemail.SMTPPass = '" . $old['smtp_pass'] . "'\nemail.SMTPPort = " . (int) $old['smtp_port'] . "\nemail.SMTPCrypto = " . $old['smtp_crypto'] . "\n" : "email.protocol = mail\n");
            if (file_put_contents($ROOT . '/.env', $env, LOCK_EX) === false) { throw new RuntimeException("Impossible d'écrire le fichier .env à la racine."); }
            @chmod($ROOT . '/.env', 0640);
            $log[] = 'Fichier .env écrit.';
            file_put_contents($LOCK, date('c'));
            register_shutdown_function(static function () { @rename(__DIR__, dirname(__DIR__) . '/install.done-' . bin2hex(random_bytes(4))); });
            if ($old['geo'] === '1') {
                @ini_set('max_execution_time', '0'); @ignore_user_abort(true);
                require_once $ROOT . '/app/Libraries/GeoNamesImporter.php';
                $zipTmp = $ROOT . '/writable/cache/cities1000.zip';
                $dl = \App\Libraries\GeoNamesImporter::download($zipTmp);
                if ($dl === true) {
                    mysqli_report(MYSQLI_REPORT_OFF);
                    $db2 = new mysqli($old['db_host'], $old['db_user'], $old['db_pass'], $old['db_name'], (int) $old['db_port']);
                    $db2->set_charset('utf8mb4');
                    $g = \App\Libraries\GeoNamesImporter::import($db2, $zipTmp);
                    @unlink($zipTmp);
                    $log[] = is_array($g) ? 'Villes d’Afrique (GeoNames) : ' . $g['inserted'] . ' ajoutées (' . $g['rows'] . ' localités lues).' : 'GeoNames : import impossible (' . $g . ') — à relancer dans Admin › Villes.';
                } else {
                    $log[] = 'GeoNames : téléchargement impossible (' . $dl . ') — à relancer dans Admin › Villes.';
                }
            }
            $site = rtrim($old['base_url'], '/') . '/';
            $out = '<div class="card ok"><h1>🎉 Installation terminée</h1><ul class="log">';
            foreach ($log as $l) { $out .= '<li>✔ ' . $h($l) . '</li>'; }
            $out .= '</ul><p><b>Administrateur :</b> ' . $h($em) . '</p>';
            if ($old['demo'] === '1') { $out .= '<p><b>Comptes d’exemple</b> (mot de passe <code>Demo@2026</code>) : <code>client1@ekiee.demo</code>, <code>pro1@ekiee.demo</code>, <code>agent@ekiee.demo</code>. Supprimez-les en production.</p>'; }
            $out .= '<p>Le dossier <code>install</code> a été renommé automatiquement. S’il est toujours présent, supprimez-le.</p>';
            $out .= '<p>Webhook de paiement à déclarer chez votre prestataire : <code>' . $h($site) . 'payment/webhook</code></p><a class="btn" href="' . $h($site) . '">Ouvrir Ekié-e →</a></div>';
            page('Installation terminée', $out);
            exit;
        } catch (Throwable $e) {
            $errors[] = 'Échec : ' . $e->getMessage();
        }
    }
}

/* ---------- Affichage ---------- */
function page(string $title, string $body): void
{
    $logo = '../assets/img/logo-t.png';
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . htmlspecialchars($title) . '</title><style>
:root{--blue:#0B54BA;--blue-d:#082F6B;--orange:#C2500A;--line:#E3E8F0;--ink:#0A1A33}*{box-sizing:border-box}body{margin:0;font:16px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:linear-gradient(180deg,#fff,#F4F7FB);color:var(--ink)}
.wrap{max-width:820px;margin:0 auto;padding:1.4rem}.logo{display:block;margin:0 auto 1rem;height:96px}.card{background:#fff;border:1px solid var(--line);border-radius:20px;padding:1.4rem;margin-bottom:1rem;box-shadow:0 10px 30px -14px rgba(8,47,107,.3)}.card.ok{border-color:#12805C}
h1{font:400 1.8rem Georgia,serif;color:var(--blue-d);margin:.2rem 0 .8rem}h2{font:400 1.25rem Georgia,serif;color:var(--blue-d);margin:1.2rem 0 .6rem}code{background:#F4F7FB;padding:.1rem .4rem;border-radius:6px}
table{width:100%;border-collapse:collapse;font-size:.92rem}td{padding:.35rem .5rem;border-bottom:1px solid var(--line)}.y{color:#12805C;font-weight:700}.n{color:#C0392B;font-weight:700}
label{display:block;font-weight:700;font-size:.85rem;color:var(--blue-d);margin-bottom:.8rem}input,select{width:100%;margin-top:.25rem;padding:.65rem .75rem;border:2px solid var(--line);border-radius:12px;font:inherit}input:focus,select:focus{outline:none;border-color:var(--blue)}
.g2{display:grid;grid-template-columns:1fr 1fr;gap:0 1rem}@media(max-width:640px){.g2{grid-template-columns:1fr}}.chk{display:flex;gap:.5rem;align-items:center;font-weight:600}.chk input{width:auto;margin:0}
.btn{display:inline-block;background:var(--blue);color:#fff;border:0;border-radius:999px;padding:.85rem 1.8rem;font:700 1rem system-ui;cursor:pointer;text-decoration:none}.btn:disabled{opacity:.5}.err{background:#FDECEA;border:1px solid #F5B7B1;color:#922B21;border-radius:12px;padding:.8rem 1rem;margin-bottom:1rem}.log{list-style:none;padding:0}.small{font-size:.85rem;color:#5B6678}
</style></head><body><div class="wrap"><img class="logo" src="' . $logo . '" alt="Ekié-e">' . $body . '</div></body></html>';
}
ob_start(); ?>
<div class="card"><h1>Installation d’Ekié-e</h1><p class="small">Trois minutes : vérification du serveur, base MySQL, compte administrateur.</p>
<h2>1. Prérequis du serveur</h2><table><?php foreach ($checks as [$label, $okc, $val, $must]): ?><tr><td><?= $h($label) ?></td><td class="<?= $okc ? 'y' : 'n' ?>"><?= $okc ? '✔ ' : ($must ? '✘ ' : '⚠ ') ?><?= $h($val) ?></td></tr><?php endforeach; ?></table></div>
<?php if ($errors): ?><div class="err"><?php foreach ($errors as $e): ?><div>• <?= $h($e) ?></div><?php endforeach; ?></div><?php endif; ?>
<form method="post" class="card" autocomplete="off"><input type="hidden" name="token" value="<?= $h($_SESSION['t']) ?>">
<h2>2. Site et base de données MySQL</h2>
<label>URL du site (avec https:// si disponible)<input name="base_url" value="<?= $h($old['base_url']) ?>" required></label>
<div class="g2"><label>Hôte MySQL<input name="db_host" value="<?= $h($old['db_host']) ?>" required></label><label>Port<input name="db_port" value="<?= $h($old['db_port']) ?>" required></label>
<label>Nom de la base<input name="db_name" value="<?= $h($old['db_name']) ?>" required></label><label>Utilisateur<input name="db_user" value="<?= $h($old['db_user']) ?>" required></label></div>
<label>Mot de passe MySQL<input type="password" name="db_pass" value="<?= $h($old['db_pass']) ?>"></label>
<label class="chk"><input type="checkbox" name="create_db" value="1" <?= $old['create_db'] ? 'checked' : '' ?>> Créer la base si elle n’existe pas (sur mutualisé, créez-la plutôt dans cPanel)</label>
<h2>3. Compte administrateur</h2>
<div class="g2"><label>Prénom<input name="a_first" value="<?= $h($old['a_first']) ?>" required></label><label>Nom<input name="a_last" value="<?= $h($old['a_last']) ?>" required></label>
<label>E-mail<input type="email" name="a_email" value="<?= $h($old['a_email']) ?>" required></label><label>Téléphone (international, facultatif)<input name="a_phone" value="<?= $h($old['a_phone']) ?>" placeholder="237677000000"></label>
<label>Mot de passe (8+ caractères)<input type="password" name="a_pass" required minlength="8"></label><label>Langue par défaut<select name="lang"><?php foreach (['fr' => 'Français', 'en' => 'English', 'pt' => 'Português', 'es' => 'Español'] as $c => $n): ?><option value="<?= $c ?>" <?= $old['lang'] === $c ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select></label></div>
<h2>4. Paiement Mobile Money <span class="small">(modifiable plus tard dans .env)</span></h2>
<p class="small">WorldMobile Money fournit l’URL de l’API et les clés après validation de votre compte marchand : vous pouvez laisser vide et compléter <code>.env</code> plus tard.</p>
<div class="g2"><label>Passerelle par défaut<select name="pay_driver"><option value="geniuspay" <?= $old['pay_driver'] === 'geniuspay' ? 'selected' : '' ?>>GeniusPay</option><option value="wmm" <?= $old['pay_driver'] === 'wmm' ? 'selected' : '' ?>>WorldMobile Money</option><option value="campay" <?= $old['pay_driver'] === 'campay' ? 'selected' : '' ?>>Campay</option></select></label><label>WorldMobile Money — URL de l’API<input name="wmm_url" value="<?= $h($old['wmm_url']) ?>" placeholder="https://…"></label>
<label>WorldMobile Money — clé API<input type="password" name="wmm_key" value="<?= $h($old['wmm_key']) ?>"></label><label>WorldMobile Money — secret<input type="password" name="wmm_secret" value="<?= $h($old['wmm_secret']) ?>"></label></div>
<p class="small">GeniusPay (clés disponibles dans votre tableau de bord GeniusPay › Paramètres › API) :</p>
<div class="g2"><label>Clé publique (pk_…)<input name="gp_key" value="<?= $h($old['gp_key']) ?>" placeholder="pk_sandbox_…"></label><label>Clé secrète (sk_…)<input type="password" name="gp_secret" value="<?= $h($old['gp_secret']) ?>"></label>
<label>Secret webhook (whsec_…)<input type="password" name="gp_whsec" value="<?= $h($old['gp_whsec']) ?>"></label></div>
<p class="small">Campay (si utilisé) :</p>
<div class="g2"><label>Environnement<select name="campay_env"><option value="demo" <?= $old['campay_env'] === 'demo' ? 'selected' : '' ?>>demo (tests)</option><option value="prod" <?= $old['campay_env'] === 'prod' ? 'selected' : '' ?>>prod (réel)</option></select></label><label>App username<input name="campay_user" value="<?= $h($old['campay_user']) ?>"></label>
<label>App password<input type="password" name="campay_pass" value="<?= $h($old['campay_pass']) ?>"></label><label>Webhook key<input type="password" name="campay_key" value="<?= $h($old['campay_key']) ?>"></label></div>
<h2>5. Villes et e-mails</h2>
<label class="chk"><input type="checkbox" name="geo" value="1" <?= $old['geo'] ? 'checked' : '' ?>> Importer toutes les villes d’Afrique (GeoNames, ≈ 20 000 localités ; nécessite Internet sur le serveur, 1 à 2 minutes)</label>
<p class="small">Newsletter : laissez le SMTP vide pour utiliser la fonction mail() du serveur, ou renseignez un compte SMTP (recommandé).</p>
<div class="g2"><label>E-mail expéditeur<input type="email" name="mail_from" value="<?= $h($old['mail_from']) ?>" placeholder="contact@votre-domaine.com"></label><label>Serveur SMTP<input name="smtp_host" value="<?= $h($old['smtp_host']) ?>" placeholder="mail.votre-domaine.com"></label>
<label>Port SMTP<input name="smtp_port" value="<?= $h($old['smtp_port']) ?>"></label><label>Chiffrement<select name="smtp_crypto"><option value="tls" <?= $old['smtp_crypto'] === 'tls' ? 'selected' : '' ?>>TLS (587)</option><option value="ssl" <?= $old['smtp_crypto'] === 'ssl' ? 'selected' : '' ?>>SSL (465)</option><option value="" <?= $old['smtp_crypto'] === '' ? 'selected' : '' ?>>Aucun</option></select></label>
<label>Utilisateur SMTP<input name="smtp_user" value="<?= $h($old['smtp_user']) ?>"></label><label>Mot de passe SMTP<input type="password" name="smtp_pass" value="<?= $h($old['smtp_pass']) ?>"></label></div>
<label class="chk"><input type="checkbox" name="demo" value="1" <?= $old['demo'] ? 'checked' : '' ?>> Installer les données d’exemple (24 professionnels, clients, avis, conversation)</label>
<p><button class="btn" type="submit" <?= $ready ? '' : 'disabled' ?>>Installer Ekié-e</button></p></form>
<?php page('Installation d’Ekié-e', (string) ob_get_clean());
