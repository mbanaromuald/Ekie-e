<?php

namespace App\Controllers;

class Pros extends BaseController
{
    private const PER_PAGE = 12;

    public function search()
    {
        $q = trim((string) $this->request->getGet('q'));
        $country = (int) $this->request->getGet('country');
        $city = (int) $this->request->getGet('city');
        $prof = (int) $this->request->getGet('prof');
        $cat = (int) $this->request->getGet('cat');
        $page = max(1, (int) $this->request->getGet('page'));
        $l = 'name_' . cur_lang();
        $where = ["p.visible=1", "u.status='active'"];
        $b = [];
        if ($country) { $where[] = 'p.country_id=?'; $b[] = $country; }
        if ($city)    { $where[] = 'p.city_id=?'; $b[] = $city; }
        if ($prof)    { $where[] = 'p.profession_id=?'; $b[] = $prof; }
        if ($cat)     { $where[] = 'pr.category_id=?'; $b[] = $cat; }
        if ($q !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], mb_substr($q, 0, 60)) . '%';
            $where[] = '(u.first_name LIKE ? OR u.last_name LIKE ? OR p.headline LIKE ? OR p.quartier LIKE ? OR pr.name_fr LIKE ? OR pr.name_en LIKE ? OR pr.name_pt LIKE ? OR pr.name_es LIKE ?)';
            array_push($b, $like, $like, $like, $like, $like, $like, $like, $like);
        }
        $from = 'FROM profiles p JOIN users u ON u.id=p.user_id LEFT JOIN professions pr ON pr.id=p.profession_id LEFT JOIN cities ci ON ci.id=p.city_id LEFT JOIN countries co ON co.id=p.country_id WHERE ' . implode(' AND ', $where);
        $total = (int) $this->db->query('SELECT COUNT(*) c ' . $from, $b)->getRow()->c;
        $worksSql = \App\Libraries\Subs::worksExistsSql('p.user_id');
        $reach = $city ? 'AND sc.city_id=' . $city : '';
        $rows = $this->db->query(
            "SELECT p.id,p.user_id,p.quartier,p.headline,p.stars,p.rating_avg,p.reviews_count,p.verified,p.jobs_done,u.first_name,u.last_name,u.avatar,COALESCE(pr.slug,'') AS pslug,COALESCE(pr.icon,'') AS picon,COALESCE(pr.$l,'') AS prof,COALESCE(ci.name,'') AS city,COALESCE(co.iso,'') AS iso,
              (CASE WHEN {$worksSql} THEN (SELECT path FROM profile_media m WHERE m.profile_id=p.id AND m.type='image' ORDER BY m.id LIMIT 1) END) AS cover,
              (SELECT COUNT(*) FROM subscriptions s JOIN subscription_cities sc ON sc.subscription_id=s.id WHERE s.user_id=p.user_id AND s.status='active' AND s.ends_at>NOW() $reach) AS reachable "
            . $from . ' ORDER BY p.verified DESC,p.stars DESC,p.rating_avg DESC,p.id DESC LIMIT ' . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE),
            $b
        )->getResultArray();
        return view('pages/search', $this->refData() + [
            'rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => (int) ceil($total / self::PER_PAGE),
            'f' => compact('q', 'country', 'city', 'prof', 'cat'),
        ]);
    }

    public function show(int $id)
    {
        $l = 'name_' . cur_lang();
        $p = $this->db->query(
            "SELECT p.*,u.first_name,u.last_name,u.avatar,u.status,u.nationality,COALESCE(pr.slug,'') AS pslug,COALESCE(pr.icon,'') AS picon,(SELECT n.$l FROM countries n WHERE n.iso=u.nationality LIMIT 1) AS nat_name,COALESCE(pr.$l,'') AS prof,COALESCE(ci.name,'') AS city,COALESCE(co.$l,'') AS country,COALESCE(co.iso,'') AS iso
             FROM profiles p JOIN users u ON u.id=p.user_id LEFT JOIN professions pr ON pr.id=p.profession_id LEFT JOIN cities ci ON ci.id=p.city_id LEFT JOIN countries co ON co.id=p.country_id
             WHERE p.id=? AND p.visible=1 AND u.status='active'",
            [$id]
        )->getRowArray();
        if (! $p) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $seen = session('seen') ?? [];
        if (! in_array($id, $seen, true)) {
            $this->db->query('UPDATE profiles SET views=views+1 WHERE id=?', [$id]);
            $seen[] = $id;
            session()->set('seen', $seen);
        }
        $media = $this->db->table('profile_media')->where('profile_id', $id)->orderBy('id')->get()->getResultArray();
        $isOwner = uid() === (int) $p['user_id'];
        $canSee = $isOwner || in_array(urole(), ['admin', 'agent'], true) || \App\Libraries\Subs::worksVisible((int) $p['user_id']);
        $worksCount = count($media);
        $worksHidden = ! $canSee && $worksCount > 0;
        $worksMode = \App\Libraries\Subs::worksMode();
        $ownerHidden = $isOwner && $worksCount > 0 && ! \App\Libraries\Subs::worksVisible((int) $p['user_id']);
        if (! $canSee) { $media = []; }
        $worksPlan = \App\Libraries\Subs::worksPlan();
        $reviews = $this->db->query('SELECT r.rating,r.comment,r.created_at,u.first_name,u.last_name FROM reviews r JOIN users u ON u.id=r.client_id WHERE r.profile_id=? ORDER BY r.id DESC LIMIT 20', [$id])->getResultArray();
        $covered = $this->db->query(
            'SELECT DISTINCT c.id,c.name FROM subscriptions s JOIN subscription_cities sc ON sc.subscription_id=s.id JOIN cities c ON c.id=sc.city_id
             WHERE s.user_id=? AND s.status="active" AND s.ends_at>NOW() ORDER BY c.name LIMIT 80',
            [$p['user_id']]
        )->getResultArray();
        $city = (int) $this->request->getGet('city') ?: (int) $p['city_id'];
        $cityRow = $this->db->table('cities')->select('id,name')->where(['id' => $city, 'country_id' => $p['country_id']])->get()->getRowArray() ?: $this->db->table('cities')->select('id,name')->where('id', $p['city_id'])->get()->getRowArray();
        $meFull = uid() ? (string) $this->db->query("SELECT TRIM(CONCAT(first_name,' ',IF(last_name='-','',last_name))) n FROM users WHERE id=?", [uid()])->getRow('n') : '';
        $l = 'name_' . cur_lang();
        $contactCountries = $this->db->query("SELECT id,iso,dial,$l AS name FROM countries WHERE active=1 ORDER BY $l")->getResultArray();
        $notifyChannels = \App\Libraries\Otp::channels(false);
        // WhatsApp direct : seulement si le pro est abonné pour cette ville (comme le contact débloqué) — le modèle payant est préservé
        $waPhone = $cityRow && \App\Libraries\Subs::covers((int) $p['user_id'], (int) $cityRow['id'])
            ? preg_replace('/\D/', '', (string) $this->db->table('users')->select('phone')->where('id', $p['user_id'])->get()->getRow('phone')) : '';
        return view('pages/profile', compact('p', 'media', 'reviews', 'covered', 'city', 'cityRow', 'worksCount', 'worksHidden', 'ownerHidden', 'worksPlan', 'worksMode', 'meFull', 'contactCountries', 'notifyChannels', 'waPhone'));
    }
}
