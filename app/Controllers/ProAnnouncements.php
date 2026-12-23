<?php

namespace App\Controllers;

use App\Libraries\Notifier;

/**
 * Espace pro › Opportunités : le professionnel propose une opportunité (chantier, mission, offre…),
 * l'administrateur la relit, la publie dans les Annonces ou la refuse avec un motif.
 * Routes /pro-area/annonces…, réservées aux pros (filtre auth:pro). Même validation que le back-office.
 */
class ProAnnouncements extends AdminAnnouncements
{
    private const MAX_PENDING = 5; // propositions en attente par pro, contre les envois en rafale

    public function mine()
    {
        $rows = $this->db->query(
            'SELECT a.id,a.title,a.status,a.review_note,a.created_at,a.published_at,a.expires_at,ci.name AS city
             FROM announcements a LEFT JOIN cities ci ON ci.id=a.city_id WHERE a.author_id=? ORDER BY a.id DESC LIMIT 100',
            [uid()]
        )->getResultArray();
        return view('pro/annonces', ['rows' => $rows]);
    }

    public function create()
    {
        $u = $this->currentUser();
        $p = $this->db->query('SELECT p.city_id,ci.country_id,co.dial FROM profiles p JOIN cities ci ON ci.id=p.city_id JOIN countries co ON co.id=ci.country_id WHERE p.user_id=?', [uid()])->getRowArray();
        $phone = (string) ($u['phone'] ?? '');
        if ($p && $p['dial'] !== '' && str_starts_with($phone, (string) $p['dial'])) {
            $phone = substr($phone, strlen((string) $p['dial'])); // affiché sans l'indicatif, comme dans le back-office
        }
        // Valeurs proposées par défaut : le pro, sa ville, son téléphone (modifiables)
        $a = ['country_id' => $p['country_id'] ?? 0, 'city_id' => $p['city_id'] ?? 0, 'contact_name' => trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')), 'contact_phone' => $phone];
        $l = 'name_' . cur_lang();
        $profs = $this->db->query("SELECT id,$l AS name FROM professions WHERE status='active' ORDER BY $l")->getResultArray();
        return view('pro/annonce_form', ['a' => $a, 'profs' => $profs] + $this->refData());
    }

    public function submit()
    {
        $pending = $this->db->table('announcements')->where(['author_id' => uid(), 'status' => 'pending'])->countAllResults();
        if ($pending >= self::MAX_PENDING) {
            return redirect()->to('/pro-area/annonces')->with('error', t('ann.pro.too_many', ['n' => self::MAX_PENDING]));
        }
        $row = $this->fields((array) $this->request->getPost());
        if (! is_array($row)) {
            return $row;
        }
        $this->db->table('announcements')->insert($row + ['status' => 'pending', 'author_id' => uid(), 'created_at' => $row['updated_at']]);
        $id = (int) $this->db->insertID();
        Notifier::admins('system', 'ann.notif_new_t', ['name' => session('name'), 'title' => $row['title']], 'ann.notif_new_b', '/admin/annonces/' . $id);
        return redirect()->to('/pro-area/annonces')->with('success', t('ann.pro.sent'));
    }

    /** Le pro peut retirer une proposition tant qu'elle n'est pas publiée. */
    public function withdraw(int $id)
    {
        $this->db->table('announcements')->where(['id' => $id, 'author_id' => uid()])->whereIn('status', ['pending', 'rejected'])->delete();
        return redirect()->to('/pro-area/annonces')->with('success', t('ann.pro.withdrawn'));
    }
}
