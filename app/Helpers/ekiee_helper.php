<?php

use Config\Database;

if (! function_exists('t')) {
    /** Traduction : t('home.title', ['n' => 3]) */
    function t(string $key, array $vars = []): string
    {
        $svc = service('language');
        $line = $svc->getLine('App.' . $key);
        if (! is_string($line) || $line === 'App.' . $key) {
            // Repli : un texte pas encore traduit s'affiche en français, sinon en anglais (jamais la clé brute)
            $loc = $svc->getLocale();
            $line = null;
            foreach (['fr', 'en'] as $fb) {
                if ($fb === $loc) { continue; }
                $svc->setLocale($fb);
                $try = $svc->getLine('App.' . $key);
                $svc->setLocale($loc);
                if (is_string($try) && $try !== 'App.' . $key) { $line = $try; break; }
            }
            if ($line === null) {
                return $key;
            }
        }
        foreach ($vars as $k => $v) {
            $line = str_replace('{' . $k . '}', (string) $v, $line);
        }
        return $line;
    }
}
if (! function_exists('cur_lang')) {
    function cur_lang(): string
    {
        $l = service('language')->getLocale();
        return in_array($l, ['fr', 'en', 'pt', 'es', 'ar', 'mg'], true) ? $l : 'fr';
    }
}
if (! function_exists('lname')) {
    /** Nom localisé d'une ligne ayant name_fr/en/pt/es */
    function lname($row, string $prefix = 'name'): string
    {
        $row = (array) $row;
        return (string) ($row[$prefix . '_' . cur_lang()] ?? $row[$prefix . '_fr'] ?? '');
    }
}
if (! function_exists('lcol')) {
    function lcol(string $alias = ''): string
    {
        return ($alias ? $alias . '.' : '') . 'name_' . cur_lang();
    }
}
if (! function_exists('asset')) {
    function asset(string $path): string
    {
        $f = FCPATH . $path;
        return base_url($path) . (is_file($f) ? '?v=' . filemtime($f) : '');
    }
}
if (! function_exists('uid')) {
    function uid(): int
    {
        return (int) session('user_id');
    }
}
if (! function_exists('urole')) {
    function urole(): string
    {
        return (string) session('role');
    }
}
if (! function_exists('money')) {
    function money(int|float $n): string
    {
        return number_format((float) $n, 0, ',', ' ') . ' FCFA';
    }
}
if (! function_exists('stars_html')) {
    function stars_html(int $n, int $max = 5): string
    {
        $o = '<span class="stars" aria-label="' . $n . '/' . $max . '">';
        for ($i = 1; $i <= $max; $i++) {
            $o .= '<i class="' . ($i <= $n ? 'on' : '') . '">★</i>';
        }
        return $o . '</span>';
    }
}
if (! function_exists('stars_for')) {
    function stars_for(int $jobs): int
    {
        $s = 0;
        foreach ([1, 5, 15, 30, 60] as $t) {
            if ($jobs >= $t) {
                $s++;
            }
        }
        return $s;
    }
}
if (! function_exists('avatar_html')) {
    function avatar_html(array|object $u, int $size = 56): string
    {
        $u = (array) $u;
        $first = (string) ($u['first_name'] ?? '?');
        $last = (string) ($u['last_name'] ?? '');
        $id = (int) ($u['user_id'] ?? $u['id'] ?? 0);
        $style = 'width:' . $size . 'px;height:' . $size . 'px;font-size:' . round($size * 0.38) . 'px';
        if (! empty($u['avatar'])) {
            return '<img class="avatar" style="' . $style . '" src="' . esc(base_url($u['avatar']), 'attr') . '" alt="" loading="lazy">';
        }
        $ini = mb_strtoupper(mb_substr($first, 0, 1) . mb_substr($last, 0, 1));
        return '<span class="avatar av' . ($id % 6) . '" style="' . $style . '" aria-hidden="true">' . esc($ini) . '</span>';
    }
}
if (! function_exists('time_ago')) {
    function time_ago(?string $dt): string
    {
        if (! $dt) {
            return '';
        }
        $d = time() - strtotime($dt);
        if ($d < 60) {
            return t('time.now');
        }
        if ($d < 3600) {
            return t('time.min', ['n' => (int) ($d / 60)]);
        }
        if ($d < 86400) {
            return t('time.hour', ['n' => (int) ($d / 3600)]);
        }
        return date('d/m/Y', strtotime($dt));
    }
}
if (! function_exists('flag')) {
    function flag(string $iso): string
    {
        $iso = strtoupper($iso);
        if (strlen($iso) !== 2) {
            return '';
        }
        return mb_chr(0x1F1E6 + ord($iso[0]) - 65) . mb_chr(0x1F1E6 + ord($iso[1]) - 65);
    }
}
if (! function_exists('normalize_phone')) {
    /**
     * Numéro au format international sans « + » (ex. 237677000000), avec OBLIGATOIREMENT l'indicatif du pays.
     * - saisie locale (677000000 ou 0677000000) : l'indicatif du pays est ajouté ;
     * - saisie internationale (+..., 00...) : l'indicatif doit être celui du pays, sinon '' (refusé).
     */
    function normalize_phone(string $raw, string $dial): string
    {
        $raw = trim($raw);
        $explicit = str_starts_with($raw, '+') || str_starts_with($raw, '00');
        $d = preg_replace('/\D+/', '', $raw);
        if ($d === '' || $d === null || $dial === '') {
            return '';
        }
        if (str_starts_with($d, '00')) {
            $d = substr($d, 2);
        }
        if ($explicit) {
            if (! str_starts_with($d, $dial)) {
                return '';
            }
        } elseif (! str_starts_with($d, $dial) || strlen($d) < strlen($dial) + 7) {
            $d = $dial . ltrim($d, '0');
        }
        $local = substr($d, strlen($dial));
        return (strlen($local) >= 6 && strlen($d) <= 15) ? $d : '';
    }
}
if (! function_exists('setting')) {
    function setting(string $key, string $default = ''): string
    {
        static $cache = null;
        if ($cache === null) {
            $cache = [];
            foreach (Database::connect()->table('settings')->get()->getResultArray() as $r) {
                $cache[$r['k']] = (string) $r['v'];
            }
        }
        return $cache[$key] ?? $default;
    }
}
if (! function_exists('client_ip')) {
    function client_ip(): string
    {
        return service('request')->getIPAddress();
    }
}

if (! function_exists('prof_icon')) {
    /** Pictogramme d'un métier. Le peintre en bâtiment a un rouleau à peinture dessiné (SVG). */
    function prof_icon(?string $slug, string $class = 'pico', ?string $icon = null): string
    {
        if ($slug === 'peintre' && clean_icon($icon) === '') {
            return '<svg class="' . $class . ' roller" viewBox="0 0 64 64" aria-hidden="true" focusable="false"><rect x="6" y="8" width="44" height="17" rx="6" fill="#FC7438"/><rect x="9" y="11" width="38" height="4" rx="2" fill="#fff" opacity=".35"/><path d="M50 16.5h7V31H32v8" fill="none" stroke="#0B54BA" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/><rect x="27" y="39" width="10" height="19" rx="4" fill="#0B54BA"/></svg>';
        }
        return '<span class="' . $class . '" aria-hidden="true">' . prof_emoji($slug, $icon) . '</span>';
    }
}
if (! function_exists('prof_emoji')) {
    /** Émoji d'un métier : celui choisi (base de données) sinon celui d'origine selon le métier, sinon 🛠️. */
    function prof_emoji(?string $slug, ?string $icon = null): string
    {
        $c = clean_icon($icon);
        if ($c !== '') {
            return $c;
        }
        static $map = [
            'plombier' => '🚰', 'menuisier' => '🪚', 'menuisier-alu' => '🪟', 'carreleur' => '🧱', 'marbrier' => '🗿', 'charpentier' => '🏠', 'forgeron' => '⚒️', 'tolier' => '🔩',
            'topographe' => '📐', 'geometre' => '📏', 'vitrier' => '🪟', 'puisatier' => '⛏️', 'manoeuvre' => '👷', 'etancheiste' => '💧', 'sablonnier' => '⏳', 'defricheur' => '🌾', 'livreur-sable' => '🚛',
            'potier' => '🏺', 'sculpteur' => '🗿', 'vannier' => '🧺', 'bijoutier' => '💍', 'maroquinier' => '👜', 'cordonnier' => '👞', 'decorateur' => '🪴',
            'chauffeur' => '🚗', 'chauffeur-moto' => '🏍️', 'convoyeur' => '🛻', 'coursier' => '📦',
            'menagere' => '🧹', 'baby-sitter' => '🧸', 'vidangeur' => '🚽', 'jardinier' => '🌿', 'tondeur' => '🌱', 'defricheur-entretien' => '🌾', 'demenageur' => '📦',
            'cuisinier-domicile' => '🍲', 'cuisinier-fastfood' => '🍔', 'traiteur' => '🍽️', 'glacier' => '🍦', 'boulanger' => '🥖', 'patissier' => '🍰',
            'coiffeur' => '💈', 'coiffeuse' => '💇‍♀️', 'maquilleur' => '💄', 'estheticienne' => '🧖‍♀️', 'proth-ongles' => '💅', 'masseur' => '💆',
            'rep-telephone' => '📱', 'rep-pc' => '💻', 'rep-plasma' => '📺', 'rep-frigo' => '🧊', 'rep-congelateur' => '❄️',
            'meca-moto' => '🏍️', 'meca-voiture' => '🚘', 'meca-engins' => '🚜', 'meca-camion' => '🚚', 'meca-groupe' => '⚡',
            'garde-corps' => '🕶️', 'agent-securite' => '🛡️',
        ];
        return $map[(string) $slug] ?? '🛠️';
    }
}

if (! function_exists('fx_format')) {
    function fx_format(float $v, string $cur): string
    {
        if (strtoupper($cur) === 'MGA') { // l'ariary s'affiche sans décimales : « 23 300 Ar »
            return number_format(round($v), 0, ',', "\u{a0}") . "\u{a0}Ar";
        }
        $loc = ['fr' => 'fr_FR', 'en' => 'en_US', 'pt' => 'pt_PT', 'es' => 'es_ES'][cur_lang()] ?? 'fr_FR';
        if (class_exists(\NumberFormatter::class)) {
            $f = new \NumberFormatter($loc, \NumberFormatter::CURRENCY);
            $f->setAttribute(\NumberFormatter::FRACTION_DIGITS, 2);
            $s = $f->formatCurrency($v, $cur);
            if ($s !== false) {
                return $s;
            }
        }
        return number_format($v, 2, ',', ' ') . ' ' . $cur;
    }
}
if (! function_exists('money_fx')) {
    /** « 3 000 FCFA » + « ≈ 4,57 € · ≈ 4,98 $ » (conversion automatique). */
    function money_fx(int|float $xaf, bool $block = false): string
    {
        $sub = fx_line((float) $xaf);
        return '<span class="fx"><b>' . esc(money($xaf)) . '</b>' . ($block ? '<br>' : ' ') . '<small class="fx-sub">' . esc($sub) . '</small></span>';
    }
}
if (! function_exists('fx_line')) {
    /** « ≈ 15,24 € · ≈ 16,50 $ · ≈ 78 000 Ar » : équivalents d'un prix en FCFA (l'ariary pour le marché malgache). */
    function fx_line(float $xaf): string
    {
        $mga = \App\Libraries\Fx::fromXaf($xaf, 'MGA');
        return '≈ ' . fx_format((float) \App\Libraries\Fx::fromXaf($xaf, 'EUR'), 'EUR') . ' · ≈ ' . fx_format((float) \App\Libraries\Fx::fromXaf($xaf, 'USD'), 'USD')
            . ($mga !== null ? ' · ≈ ' . number_format(round($mga / 100) * 100, 0, ',', "\u{a0}") . "\u{a0}Ar" : ''); // espaces insécables : le montant ne se coupe pas en fin de ligne
    }
}
if (! function_exists('phone_msg')) {
    /** Message d'erreur localisé pour un numéro invalide (rappelle l'indicatif du pays). */
    function phone_msg(string $raw, string $dial): string
    {
        return t($dial !== '' ? 'val.phone_dial' : 'val.phone', ['dial' => '+' . $dial]);
    }
}
if (! function_exists('clean_icon')) {
    /** Émoji saisi par un admin / un pro : uniquement des symboles (pas de lettres, chiffres ni HTML), 16 caractères max. */
    function clean_icon(?string $v): string
    {
        $v = trim((string) $v);
        return $v !== '' && preg_match('/^[\p{So}\p{Sk}\p{Cf}\p{Mn}\p{Mc}\p{Me}]{1,16}$/u', $v) ? $v : '';
    }
}
