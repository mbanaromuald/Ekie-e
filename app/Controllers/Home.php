<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index()
    {
        $l = 'name_' . cur_lang();
        $stats = [
            'pros'      => (int) $this->db->table('profiles')->where('visible', 1)->countAllResults(),
            'countries' => (int) $this->db->query('SELECT COUNT(DISTINCT country_id) c FROM profiles WHERE visible=1')->getRow()->c,
            'cities'    => (int) $this->db->query('SELECT COUNT(DISTINCT city_id) c FROM profiles WHERE visible=1')->getRow()->c,
            'jobs'      => (int) ($this->db->query('SELECT COALESCE(SUM(jobs_done),0) c FROM profiles WHERE visible=1')->getRow()->c),
        ];
        $worksSql = \App\Libraries\Subs::worksExistsSql('p.user_id');
        $featured = $this->db->query(
            "SELECT p.id,p.quartier,p.headline,p.stars,p.rating_avg,p.verified,p.user_id,u.first_name,u.last_name,u.avatar,COALESCE(pr.slug,'') AS pslug,COALESCE(pr.icon,'') AS picon,COALESCE(pr.$l,'') AS prof,COALESCE(ci.name,'') AS city,COALESCE(co.iso,'') AS iso,
                (CASE WHEN {$worksSql} THEN (SELECT path FROM profile_media m WHERE m.profile_id=p.id AND m.type='image' ORDER BY m.id LIMIT 1) END) AS cover
             FROM profiles p JOIN users u ON u.id=p.user_id AND u.status='active' LEFT JOIN professions pr ON pr.id=p.profession_id
             LEFT JOIN cities ci ON ci.id=p.city_id LEFT JOIN countries co ON co.id=p.country_id
             WHERE p.visible=1 ORDER BY p.verified DESC,p.stars DESC,p.rating_avg DESC LIMIT 8"
        )->getResultArray();
        $one = fn (string $sql) => $this->db->query($sql)->getRow();
        $stats += [
            'clients'  => (int) $one("SELECT COUNT(*) c FROM users WHERE role='client'")->c,
            'verified' => (int) $one('SELECT COUNT(*) c FROM profiles WHERE verified=1 AND visible=1')->c,
            'reviews'  => (int) $one('SELECT COUNT(*) c FROM reviews')->c,
            'rating'   => round((float) ($one('SELECT AVG(rating_avg) c FROM profiles WHERE reviews_count>0')->c ?? 0), 1),
            'trades'   => (int) $one("SELECT COUNT(*) c FROM professions WHERE status='active'")->c,
            'subs'     => (int) $one("SELECT COUNT(*) c FROM subscriptions WHERE status='active' AND ends_at>NOW()")->c,
            'messages' => (int) $one('SELECT COUNT(*) c FROM messages')->c,
            'leads30'  => (int) $one('SELECT COUNT(*) c FROM leads WHERE created_at>DATE_SUB(NOW(),INTERVAL 30 DAY)')->c,
            'agents'   => (int) $one("SELECT COUNT(*) c FROM users WHERE role='agent'")->c,
            'views'    => (int) $one('SELECT COALESCE(SUM(views),0) c FROM profiles')->c,
        ];
        $perCat = $this->db->query("SELECT c.icon,c.$l AS name,COUNT(p.id) n FROM categories c LEFT JOIN professions pr ON pr.category_id=c.id LEFT JOIN profiles p ON p.profession_id=pr.id AND p.visible=1 GROUP BY c.id ORDER BY c.sort")->getResultArray();
        $topCountries = $this->db->query("SELECT co.iso,co.$l AS name,COUNT(*) n FROM profiles p JOIN countries co ON co.id=p.country_id WHERE p.visible=1 GROUP BY co.id ORDER BY n DESC,co.$l LIMIT 6")->getResultArray();
        $starsDist = array_fill(0, 6, 0);
        foreach ($this->db->query('SELECT stars,COUNT(*) n FROM profiles WHERE visible=1 GROUP BY stars')->getResultArray() as $r) { $starsDist[(int) $r['stars']] = (int) $r['n']; }
        $byDay = [];
        foreach ($this->db->query('SELECT DATE(created_at) d,COUNT(*) n FROM leads WHERE created_at>=DATE_SUB(CURDATE(),INTERVAL 13 DAY) GROUP BY DATE(created_at)')->getResultArray() as $r) { $byDay[$r['d']] = (int) $r['n']; }
        $series = [];
        for ($i = 13; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i day")); $series[] = ['d' => $d, 'n' => $byDay[$d] ?? 0]; }
        $plans = $this->db->table('plans')->where('active', 1)->orderBy('sort')->get()->getResultArray();
        $typer = [];
        foreach ($this->refData()['profsByCat'] as $list) { foreach ($list as $pp) { $typer[] = $pp['name']; } }
        shuffle($typer);
        return view('pages/home', $this->refData() + compact('stats', 'featured', 'plans', 'perCat', 'topCountries', 'starsDist', 'series') + ['typer' => array_slice($typer, 0, 14)]);
    }

    public function plans()
    {
        $plans = $this->db->table('plans')->where('active', 1)->orderBy('sort')->get()->getResultArray();
        return view('pages/plans', compact('plans'));
    }

    public function lang(string $code)
    {
        if (in_array($code, self::LANGS, true)) {
            session()->set('lang', $code);
            if (str_contains((string) $this->request->getCookie('ek_consent'), 'p1')) {
                $this->response->setCookie(['name' => 'ek_lang', 'value' => $code, 'expire' => 31536000, 'path' => '/', 'samesite' => 'Lax']);
            }
            if (uid()) {
                $this->db->table('users')->where('id', uid())->update(['lang' => $code]);
            }
        }
        $ref = (string) $this->request->getServer('HTTP_REFERER');
        $home = base_url();
        $to = ($ref !== '' && str_starts_with($ref, $home) && ! str_contains($ref, '/lang/')) ? $ref : '/';
        return redirect()->to($to);
    }

    public function cities(int $countryId)
    {
        $rows = $this->db->query('SELECT id,name FROM cities WHERE country_id=? ORDER BY name', [$countryId])->getResultArray();
        return $this->response->setHeader('Cache-Control', 'public, max-age=3600')->setJSON($rows);
    }

    public function offline()
    {
        return view('pages/offline');
    }

    public function manifest()
    {
        $m = [
            'name' => 'Ekié-e', 'short_name' => 'Ekié-e', 'description' => t('meta.description'), 'lang' => cur_lang(),
            'start_url' => '/?source=pwa', 'scope' => '/', 'display' => 'standalone', 'orientation' => 'portrait-primary',
            'background_color' => '#ffffff', 'theme_color' => '#0B54BA',
            'icons' => [
                ['src' => base_url('assets/img/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => base_url('assets/img/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => base_url('assets/img/icon-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
            'shortcuts' => [['name' => t('nav.search'), 'url' => '/search'], ['name' => t('nav.messages'), 'url' => '/messages']],
        ];
        return $this->response->setHeader('Content-Type', 'application/manifest+json')->setBody(json_encode($m, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
