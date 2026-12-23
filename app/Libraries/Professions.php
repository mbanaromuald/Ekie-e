<?php

namespace App\Libraries;

use Config\Database;

/**
 * Résolution du métier choisi dans un formulaire : métier de la liste, ou métier saisi par l'internaute
 * (valeur « other »). Un métier saisi est créé immédiatement en statut « pending » (profil actif tout de suite),
 * puis validé, traduit ou fusionné par l'administrateur.
 */
class Professions
{
    /** @return array<string,mixed>|string  ligne du métier (avec _new = true si créé) ou clé d'erreur de traduction */
    public static function resolve(array $in, string $who = ''): array|string
    {
        $db = Database::connect();
        $raw = (string) ($in['profession_id'] ?? '');
        if ($raw !== 'other') {
            $p = $db->table('professions')->where('id', (int) $raw)->get()->getRowArray();
            return $p ?: 'val.profession';
        }
        $name = trim((string) preg_replace('/\s+/u', ' ', (string) ($in['custom_profession'] ?? '')));
        if (mb_strlen($name) < 3 || mb_strlen($name) > 60 || ! preg_match('/^[\p{L}\p{N} \'’\-\/.&()]+$/u', $name)) {
            return 'val.profession_custom';
        }
        // Catégorie : une catégorie existante, ou « ma catégorie n'est pas dans la liste » (valeur « none »)
        // → le métier est rangé dans la catégorie « Autres métiers » et la catégorie suggérée est transmise à l'admin.
        $suggest = '';
        if ((string) ($in['custom_category'] ?? '') === 'none') {
            $suggest = trim((string) preg_replace('/\s+/u', ' ', (string) ($in['custom_category_name'] ?? '')));
            if (mb_strlen($suggest) < 3 || mb_strlen($suggest) > 60 || ! preg_match('/^[\p{L}\p{N} \'’\-\/.&()]+$/u', $suggest)) {
                return 'val.profession_custom';
            }
            $cat = self::fallbackCategory();
        } else {
            $cat = $db->table('categories')->where('id', (int) ($in['custom_category'] ?? 0))->get()->getRowArray();
        }
        if (! $cat) {
            return 'val.profession_custom';
        }
        // Le métier existe-t-il déjà (dans une des 4 langues, sans tenir compte de la casse ni des accents) ?
        $ex = $db->query('SELECT * FROM professions WHERE name_fr=? OR name_en=? OR name_pt=? OR name_es=? LIMIT 1', [$name, $name, $name, $name])->getRowArray();
        if ($ex) {
            return $ex;
        }
        $name = mb_strtoupper(mb_substr($name, 0, 1)) . mb_substr($name, 1);
        $db->table('professions')->insert([
            'category_id' => $cat['id'], 'slug' => 'x-' . bin2hex(random_bytes(5)), 'name_fr' => $name, 'name_en' => $name, 'name_pt' => $name, 'name_es' => $name, 'name_ar' => $name, 'name_mg' => $name, 'icon' => clean_icon((string) ($in['custom_icon'] ?? '')),
            'status' => 'pending', 'created_at' => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $db->insertID();
        foreach ($db->table('users')->select('id')->where(['role' => 'admin', 'status' => 'active'])->get()->getResultArray() as $a) {
            Notifier::to((int) $a['id'], 'prof', t('notif.prof_new', ['name' => $name]), $suggest !== '' ? t('notif.prof_new_body_cat', ['who' => $who, 'cat' => $suggest]) : t('notif.prof_new_body', ['who' => $who]), '/admin/professions', false);
        }
        return $db->table('professions')->where('id', $id)->get()->getRowArray() + ['_new' => true];
    }

    /** Catégorie « Autres métiers » : créée automatiquement au besoin ; l'admin y retrouve les métiers dont la catégorie manquait. */
    public static function fallbackCategory(): array
    {
        $db = Database::connect();
        $c = $db->table('categories')->where('slug', 'autres')->get()->getRowArray();
        if ($c) {
            return $c;
        }
        $db->table('categories')->insert([
            'slug' => 'autres', 'icon' => '➕', 'sort' => 999,
            'name_fr' => 'Autres métiers', 'name_en' => 'Other trades', 'name_pt' => 'Outros ofícios', 'name_es' => 'Otros oficios', 'name_ar' => 'مهن أخرى', 'name_mg' => 'Asa hafa',
        ]);
        return $db->table('categories')->where('id', (int) $db->insertID())->get()->getRowArray();
    }
}
