<?php

namespace App\Controllers;

use App\Libraries\Gateway;
use App\Libraries\Subs;
use App\Libraries\Uploader;

class ProArea extends BaseController
{
    private function myProfile(): array
    {
        $l = 'name_' . cur_lang();
        $p = $this->db->query("SELECT p.*,pr.status AS pstatus,pr.$l AS prof,ci.name AS city FROM profiles p JOIN professions pr ON pr.id=p.profession_id JOIN cities ci ON ci.id=p.city_id WHERE p.user_id=?", [uid()])->getRowArray();
        if (! $p) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        return $p;
    }

    public function dashboard()
    {
        Subs::reconcileUser(uid());
        $p = $this->myProfile();
        $subs = $this->db->query(
            'SELECT s.id,s.ends_at,s.source,pl.name,pl.cities_limit,(SELECT COUNT(*) FROM subscription_cities x WHERE x.subscription_id=s.id) AS ncities
             FROM subscriptions s JOIN plans pl ON pl.id=s.plan_id WHERE s.user_id=? AND s.status="active" AND s.ends_at>NOW() ORDER BY s.ends_at DESC',
            [uid()]
        )->getResultArray();
        $leads = $this->db->query('SELECT COUNT(*) total,SUM(locked) locked FROM leads WHERE profile_id=? AND created_at>?', [$p['id'], date('Y-m-d H:i:s', time() - 30 * 86400)])->getRowArray();
        $media = (int) $this->db->table('profile_media')->where('profile_id', $p['id'])->countAllResults();
        $done = 0;
        $done += $p['headline'] !== '' ? 1 : 0;
        $done += trim((string) $p['bio']) !== '' ? 1 : 0;
        $done += $media > 0 ? 1 : 0;
        $done += (int) $p['years_exp'] > 0 ? 1 : 0;
        $done += $this->db->table('users')->where('id', uid())->where('avatar IS NOT NULL')->countAllResults() ? 1 : 0;
        $pay = $this->db->query("SELECT p.*,pl.name plan FROM payments p JOIN plans pl ON pl.id=p.plan_id WHERE p.user_id=? ORDER BY p.id DESC LIMIT 5", [uid()])->getResultArray();
        $waiting = $this->db->query('SELECT c.id,c.name,COUNT(*) n FROM leads l JOIN cities c ON c.id=l.city_id WHERE l.profile_id=? AND l.locked=1 AND l.converted_at IS NULL AND l.created_at>? GROUP BY c.id ORDER BY n DESC LIMIT 8', [$p['id'], date('Y-m-d H:i:s', time() - 30 * 86400)])->getResultArray();
        $upsell = $waiting ? \App\Libraries\Leads::suggestPlan(uid()) : null;
        return view('pro/dashboard', ['waiting' => $waiting, 'upsell' => $upsell, 'worksVisible' => \App\Libraries\Subs::worksVisible(uid()), 'worksPlan' => \App\Libraries\Subs::worksPlan(), 'p' => $p, 'subs' => $subs, 'leads' => $leads, 'media' => $media, 'completion' => (int) round($done / 5 * 100), 'pay' => $pay, 'd' => $this->analytics($p)]);
    }

    /** Indicateurs et séries du tableau de bord, calculés sur les seules données de ce professionnel. */
    private function analytics(array $p): array
    {
        $pid = (int) $p['id'];
        $u = uid();
        $c = fn (string $sql, array $b) => (float) ($this->db->query($sql, $b)->getRow()->c ?? 0);
        $rows = fn (string $sql, array $b) => $this->db->query($sql, $b)->getResultArray();
        $win = fn (string $from, string $where, array $b) => [
            $c("SELECT COUNT(*) c FROM $from WHERE $where AND x.created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)", $b),
            $c("SELECT COUNT(*) c FROM $from WHERE $where AND x.created_at>=DATE_SUB(NOW(),INTERVAL 60 DAY) AND x.created_at<DATE_SUB(NOW(),INTERVAL 30 DAY)", $b),
        ];
        $k = [];
        $k['leads'] = $win('leads x', 'x.profile_id=?', [$pid]);
        $k['convs'] = $win('conversations x', "x.type='direct' AND x.pro_user_id=?", [$u]);
        $k['msg_in'] = $win('messages x JOIN conversations cv ON cv.id=x.conversation_id', 'cv.pro_user_id=? AND x.sender_id<>?', [$u, $u]);
        $k['leads_all'] = $c('SELECT COUNT(*) c FROM leads WHERE profile_id=?', [$pid]);
        $k['convs_all'] = $c("SELECT COUNT(*) c FROM conversations WHERE type='direct' AND pro_user_id=?", [$u]);
        // Réactivité sur 90 jours : part des discussions où le pro a répondu, délai moyen avant sa première réponse
        $r = $this->db->query(
            "SELECT COUNT(*) n, SUM(f.p_first IS NOT NULL) answered, AVG(CASE WHEN f.p_first>f.c_first THEN TIMESTAMPDIFF(MINUTE,f.c_first,f.p_first) END) delay
             FROM (SELECT cv.id, MIN(CASE WHEN m.sender_id<>? THEN m.created_at END) c_first, MIN(CASE WHEN m.sender_id=? THEN m.created_at END) p_first
                   FROM conversations cv JOIN messages m ON m.conversation_id=cv.id
                   WHERE cv.type='direct' AND cv.pro_user_id=? AND cv.created_at>=DATE_SUB(NOW(),INTERVAL 90 DAY) GROUP BY cv.id) f",
            [$u, $u, $u]
        )->getRowArray();
        $k['answer_rate'] = (int) $r['n'] > 0 ? (int) round($r['answered'] / $r['n'] * 100) : null;
        $k['delay'] = $r['delay'] !== null ? (int) round((float) $r['delay']) : null;
        // Position parmi les pros visibles du même métier dans la même ville
        $rank = $this->db->query(
            'SELECT COUNT(*) total, SUM(stars>? OR (stars=? AND rating_avg>?) OR (stars=? AND rating_avg=? AND reviews_count>?)) ahead
             FROM profiles WHERE visible=1 AND profession_id=? AND city_id=? AND id<>?',
            [$p['stars'], $p['stars'], $p['rating_avg'], $p['stars'], $p['rating_avg'], $p['reviews_count'], $p['profession_id'], $p['city_id'], $pid]
        )->getRowArray();
        $k['rank'] = (int) $rank['ahead'] + 1;
        $k['rivals'] = (int) $rank['total'] + 1;
        $market = $c('SELECT COUNT(*) c FROM leads l JOIN profiles x ON x.id=l.profile_id WHERE x.profession_id=? AND l.city_id=? AND l.created_at>=DATE_SUB(NOW(),INTERVAL 90 DAY)', [$p['profession_id'], $p['city_id']]);
        $mine = $c('SELECT COUNT(*) c FROM leads WHERE profile_id=? AND city_id=? AND created_at>=DATE_SUB(NOW(),INTERVAL 90 DAY)', [$pid, $p['city_id']]);
        $k['share'] = $market > 0 ? (int) round($mine / $market * 100) : null;

        // Séries : 30 jours, 12 mois
        $days = [];
        for ($i = 29; $i >= 0; $i--) { $days[date('Y-m-d', strtotime("-$i day"))] = 0; }
        $sLeads = $sConvs = $days;
        foreach ($rows('SELECT DATE(created_at) d,COUNT(*) n FROM leads WHERE profile_id=? AND created_at>=DATE_SUB(CURDATE(),INTERVAL 29 DAY) GROUP BY d', [$pid]) as $x) { if (isset($sLeads[$x['d']])) { $sLeads[$x['d']] = (int) $x['n']; } }
        foreach ($rows("SELECT DATE(created_at) d,COUNT(*) n FROM conversations WHERE type='direct' AND pro_user_id=? AND created_at>=DATE_SUB(CURDATE(),INTERVAL 29 DAY) GROUP BY d", [$u]) as $x) { if (isset($sConvs[$x['d']])) { $sConvs[$x['d']] = (int) $x['n']; } }
        $months = [];
        for ($i = 11; $i >= 0; $i--) { $months[date('Y-m', strtotime(date('Y-m-01') . " -$i month"))] = 0; }
        foreach ($rows("SELECT DATE_FORMAT(created_at,'%Y-%m') m,COUNT(*) n FROM leads WHERE profile_id=? AND created_at>=? GROUP BY m", [$pid, array_key_first($months) . '-01']) as $x) { if (isset($months[$x['m']])) { $months[$x['m']] = (int) $x['n']; } }
        $cities = $rows('SELECT ci.name label,COUNT(*) value,SUM(l.locked=1 AND l.converted_at IS NULL) value2 FROM leads l JOIN cities ci ON ci.id=l.city_id WHERE l.profile_id=? AND l.created_at>=DATE_SUB(NOW(),INTERVAL 90 DAY) GROUP BY l.city_id ORDER BY value DESC LIMIT 8', [$pid]);
        foreach ($cities as &$x) { $x['value'] = (int) $x['value']; $x['value2'] = (int) $x['value2']; }
        unset($x);
        $ratings = array_fill(1, 5, 0);
        foreach ($rows('SELECT rating,COUNT(*) n FROM reviews WHERE profile_id=? GROUP BY rating', [$pid]) as $x) { if (isset($ratings[(int) $x['rating']])) { $ratings[(int) $x['rating']] = (int) $x['n']; } }
        $funnel = [
            ['label' => t('pd.f_views'), 'value' => (int) $p['views']],
            ['label' => t('pd.f_leads'), 'value' => (int) $k['leads_all']],
            ['label' => t('pd.f_convs'), 'value' => (int) $k['convs_all']],
            ['label' => t('pd.f_reviews'), 'value' => (int) $p['reviews_count']],
        ];
        $reviews = $rows('SELECT r.rating,r.comment,r.created_at,u.first_name FROM reviews r JOIN users u ON u.id=r.client_id WHERE r.profile_id=? ORDER BY r.id DESC LIMIT 3', [$pid]);

        // Lecture automatique
        $pct = static fn (float $a, float $b) => $b > 0 ? (int) round(($a - $b) / $b * 100) : null;
        $ins = [];
        $dl = $pct($k['leads'][0], $k['leads'][1]);
        $ins[] = ['tone' => $dl === null || $dl >= 0 ? 'up' : 'down', 'text' => $dl === null ? t('pd.i_leads_new', ['n' => (int) $k['leads'][0]]) : t($dl >= 0 ? 'pd.i_leads_up' : 'pd.i_leads_down', ['n' => (int) $k['leads'][0], 'p' => abs($dl)])];
        if ($k['rivals'] > 1) { $ins[] = ['tone' => $k['rank'] <= 3 ? 'up' : 'info', 'text' => t('pd.i_rank', ['r' => $k['rank'], 't' => $k['rivals'], 'prof' => $p['prof'], 'city' => $p['city']])]; }
        if ($k['share'] !== null) { $ins[] = ['tone' => 'info', 'text' => t('pd.i_share', ['p' => $k['share'], 'prof' => $p['prof'], 'city' => $p['city']])]; }
        if ($k['answer_rate'] !== null) { $ins[] = ['tone' => $k['answer_rate'] >= 80 ? 'up' : 'warn', 'text' => t('pd.i_answer', ['p' => $k['answer_rate']])]; }
        if ($k['delay'] !== null) { $ins[] = ['tone' => $k['delay'] <= 120 ? 'up' : 'warn', 'text' => t('pd.i_delay', ['d' => self::duration($k['delay'])])]; }
        $locked = array_sum(array_column($cities, 'value2'));
        if ($locked > 0) { $ins[] = ['tone' => 'warn', 'text' => t('pd.i_locked', ['n' => $locked])]; }
        if ((int) $p['views'] > 0) { $ins[] = ['tone' => 'info', 'text' => t('pd.i_conv', ['p' => round($k['leads_all'] / $p['views'] * 100, 1), 'v' => (int) $p['views']])]; }

        $charts = [
            'activity' => ['labels' => array_map(static fn ($x) => date('d/m', strtotime($x)), array_keys($days)), 'series' => [['name' => t('pd.leads'), 'data' => array_values($sLeads)], ['name' => t('pd.convs'), 'data' => array_values($sConvs)]]],
            'months' => ['labels' => array_map(static fn ($x) => date('m/y', strtotime($x . '-01')), array_keys($months)), 'series' => [['name' => t('pd.leads'), 'data' => array_values($months)]]],
            'cities' => $cities,
            'ratings' => ['labels' => ['1★', '2★', '3★', '4★', '5★'], 'series' => [['name' => t('dash.reviews'), 'data' => array_values($ratings)]]],
            'funnel' => $funnel,
            'spark' => ['leads' => array_values($sLeads), 'convs' => array_values($sConvs)],
        ];
        return ['k' => $k, 'charts' => $charts, 'insights' => $ins, 'pct' => $pct, 'reviews' => $reviews, 'delay' => $k['delay'] !== null ? self::duration($k['delay']) : null];
    }

    private static function duration(int $min): string
    {
        return $min < 60 ? $min . ' min' : ($min < 1440 ? round($min / 60, 1) . ' h' : round($min / 1440, 1) . ' j');
    }

    public function profile()
    {
        $p = $this->myProfile();
        $media = $this->db->table('profile_media')->where('profile_id', $p['id'])->orderBy('id', 'DESC')->get()->getResultArray();
        $ref = $this->refData();
        $cur = $this->db->table('professions')->where('id', $p['profession_id'])->get()->getRowArray();
        if ($cur && $cur['status'] === 'pending') { $ref['profsByCat'][$cur['category_id']][] = ['id' => $cur['id'], 'category_id' => $cur['category_id'], 'slug' => $cur['slug'], 'name' => $cur['name_' . cur_lang()] . ' ⏳']; }
        return view('pro/profile', $ref + ['p' => $p, 'media' => $media, 'me' => $this->currentUser()]);
    }

    public function saveProfile()
    {
        $p = $this->myProfile();
        $in = $this->request->getPost();
        $prof = \App\Libraries\Professions::resolve($in, session('name') . ' ' . (string) $this->currentUser()['last_name']);
        $city = $this->db->table('cities')->where('id', (int) ($in['city_id'] ?? 0))->get()->getRowArray();
        if (is_string($prof)) { return $this->fail($prof); }
        if (! empty($prof['_new'])) { $this->db->table('professions')->where('id', $prof['id'])->update(['created_by' => uid()]); }
        if (! $city) { return $this->fail('val.place'); }
        $quartier = mb_substr(trim((string) ($in['quartier'] ?? '')), 0, 100);
        if (mb_strlen($quartier) < 2) { return $this->fail('val.quartier'); }
        $upd = [
            'profession_id' => $prof['id'], 'country_id' => $city['country_id'], 'city_id' => $city['id'], 'quartier' => $quartier,
            'headline' => mb_substr(trim((string) ($in['headline'] ?? '')), 0, 160), 'bio' => mb_substr(trim((string) ($in['bio'] ?? '')), 0, 2000),
            'years_exp' => max(0, min(60, (int) ($in['years_exp'] ?? 0))), 'visible' => ! empty($in['visible']) ? 1 : 0, 'updated_at' => date('Y-m-d H:i:s'),
        ];
        $this->db->table('profiles')->where('id', $p['id'])->update($upd);
        $file = $this->request->getFile('avatar');
        if ($file && $file->isValid() && $file->getSize() > 0) {
            $r = Uploader::store($file, 'avatars', true, 5);
            if (is_string($r)) { return $this->fail('val.' . $r); }
            $old = $this->db->table('users')->select('avatar')->where('id', uid())->get()->getRow('avatar');
            $this->db->table('users')->where('id', uid())->update(['avatar' => $r['path']]);
            Uploader::delete($old);
        }
        \App\Libraries\Notifier::user(uid(), 'profile', 'n.profile_saved', [], 'n.profile_saved_b', '/pro-area/profile', false, true);
        \App\Libraries\Notifier::admins('profile', 'a.profile_saved', ['name' => \App\Libraries\Notifier::name(uid())], null, '/admin/users/' . uid());
        return redirect()->to('/pro-area/profile')->with('success', t('pro.saved'));
    }

    public function addMedia()
    {
        $p = $this->myProfile();
        $file = $this->request->getFile('file');
        $r = Uploader::store($file, 'works', false, 8);
        if (is_string($r)) { return $this->fail('val.' . $r); }
        $count = $this->db->table('profile_media')->where(['profile_id' => $p['id'], 'type' => $r['type']])->countAllResults();
        if ($count >= ($r['type'] === 'video' ? 4 : 20)) {
            Uploader::delete($r['path']);
            return $this->fail('val.media_limit');
        }
        $this->db->table('profile_media')->insert(['profile_id' => $p['id'], 'type' => $r['type'], 'path' => $r['path'], 'caption' => mb_substr(trim((string) $this->request->getPost('caption')), 0, 160), 'created_at' => date('Y-m-d H:i:s')]);
        \App\Libraries\Notifier::user(uid(), 'profile', 'n.media_added', [], 'n.media_b', '/pro-area/profile', false, true);
        \App\Libraries\Notifier::admins('profile', 'a.media', ['name' => \App\Libraries\Notifier::name(uid())], null, '/admin/users/' . uid());
        return redirect()->to('/pro-area/profile#media')->with('success', t('pro.media_added'));
    }

    public function deleteMedia(int $id)
    {
        $p = $this->myProfile();
        $m = $this->db->table('profile_media')->where(['id' => $id, 'profile_id' => $p['id']])->get()->getRowArray();
        if ($m) {
            $this->db->table('profile_media')->where('id', $id)->delete();
            if (str_starts_with($m['path'], 'uploads/')) { Uploader::delete($m['path']); }
        }
        if ($m) {
            \App\Libraries\Notifier::user(uid(), 'profile', 'n.media_deleted', [], 'n.media_b', '/pro-area/profile', false, true);
            \App\Libraries\Notifier::admins('profile', 'a.media', ['name' => \App\Libraries\Notifier::name(uid())], null, '/admin/users/' . uid());
        }
        return redirect()->to('/pro-area/profile#media')->with('success', t('pro.media_deleted'));
    }

    public function subscribe()
    {
        $plans = $this->db->query('SELECT * FROM plans WHERE active=1 AND price>0 ORDER BY sort')->getResultArray();
        $me = $this->currentUser();
        $country = $this->db->table('countries')->where('id', $me['country_id'])->get()->getRowArray();
        // Lien « Un client te cherche à X » : la ville demandée est pré-sélectionnée et l'offre qui la couvre mise en avant
        $want = null; $preplan = $this->request->getGet('plan');
        if ($cid = (int) $this->request->getGet('city')) {
            $want = $this->db->table('cities')->select('id,name,country_id')->where('id', $cid)->get()->getRowArray();
            if ($want && ! $preplan && ($sug = \App\Libraries\Leads::suggestPlan(uid()))) { $preplan = $sug['id']; }
        }
        return view('pro/subscribe', $this->refData() + ['plans' => $plans, 'me' => $me, 'myCountry' => $country, 'catalog' => Gateway::catalog(), 'defaultGw' => Gateway::default(Gateway::available()), 'preplan' => $preplan, 'want' => $want]);
    }

    public function pay()
    {
        $plan = $this->db->table('plans')->where(['id' => (int) $this->request->getPost('plan_id'), 'active' => 1])->get()->getRowArray();
        if (! $plan || (int) $plan['price'] <= 0) { return $this->fail('pay.bad_plan'); }
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $this->request->getPost('city_ids')))));
        if (! $ids || count($ids) > (int) $plan['cities_limit']) { return $this->fail('pay.cities_count'); }
        $in = implode(',', array_fill(0, count($ids), '?'));
        if ((int) $this->db->query("SELECT COUNT(*) c FROM cities WHERE id IN ($in)", $ids)->getRow()->c !== count($ids)) { return $this->fail('val.place'); }
        $country = $this->db->table('countries')->where('id', (int) $this->request->getPost('pay_country'))->get()->getRowArray();
        if (! $country) { return $this->fail('val.place'); }
        $raw = (string) $this->request->getPost('phone');
        $phone = normalize_phone($raw, $country['dial']);
        if ($phone === '') { return redirect()->back()->withInput()->with('error', phone_msg($raw, $country['dial'])); }
        $avail = Gateway::available();
        if (! $avail) { return $this->fail('pay.not_configured'); }
        $choice = Gateway::parseChoice((string) $this->request->getPost('pay_method'));
        if (! $choice) { return $this->fail('pay.bad_method'); }
        $gw = $avail[$choice[0]];
        $operator = $choice[1];
        $xaf = (int) $plan['price'];
        [$charged, $cur] = $gw->charge((float) $xaf, strtoupper((string) $country['currency']));
        $ext = 'EK' . uid() . 'T' . time() . bin2hex(random_bytes(3));
        $now = date('Y-m-d H:i:s');
        $this->db->table('payments')->insert(['user_id' => uid(), 'plan_id' => $plan['id'], 'external_reference' => $ext, 'gateway' => $gw->name(), 'amount_xaf' => $xaf, 'amount' => $charged, 'currency' => $cur, 'country_iso' => $country['iso'], 'phone' => $phone, 'cities_json' => json_encode($ids), 'status' => 'pending', 'created_at' => $now]);
        $pid = (int) $this->db->insertID();
        $r = $gw->collect($charged, $cur, $phone, $country['iso'], $operator, 'Ekié-e ' . $plan['name'], $ext);
        if (! $r['ok']) {
            $this->db->table('payments')->where('id', $pid)->update(['status' => 'failed', 'error' => mb_substr($r['error'], 0, 250), 'updated_at' => $now]);
            \App\Libraries\Notifier::user(uid(), 'payment', 'n.pay_failed', ['plan' => $plan['name']], 'n.pay_failed_b', '/pro-area/subscribe', false, true);
            \App\Libraries\Notifier::admins('payment', 'a.pay_failed', ['name' => \App\Libraries\Notifier::name(uid()), 'plan' => $plan['name'], 'amount' => money($xaf)], 'a.pay_failed_b', '/admin/payments');
            return $this->fail('pay.failed');
        }
        $this->db->table('payments')->where('id', $pid)->update(['gateway_reference' => $r['reference'], 'ussd_code' => $r['ussd_code'], 'operator' => $r['operator'], 'checkout_url' => $r['redirect_url'] ?? null]);
        // Le forfait est actif tout de suite (réglage « activate_on_choice ») ; il est confirmé ou annulé selon le résultat du paiement.
        Subs::provisionalActivate($pid);
        \App\Libraries\Notifier::user(uid(), 'payment', 'n.pay_started', ['plan' => $plan['name'], 'amount' => money($xaf)], 'n.pay_started_b', '/pro-area/pay/' . $ext, false, true);
        \App\Libraries\Notifier::admins('payment', 'a.pay_started', ['name' => \App\Libraries\Notifier::name(uid()), 'plan' => $plan['name'], 'amount' => money($xaf), 'gateway' => $gw->name()], 'a.pay_started_b', '/admin/payments');
        return redirect()->to('/pro-area/pay/' . $ext)->with('info', t('n.pay_started', ['plan' => $plan['name']]));
    }

    private function myPayment(string $ext): array
    {
        $p = $this->db->query('SELECT p.*,pl.name plan FROM payments p JOIN plans pl ON pl.id=p.plan_id WHERE p.external_reference=? AND p.user_id=?', [$ext, uid()])->getRowArray();
        if (! $p) { throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(); }
        return $p;
    }

    public function payStatus(string $ext)
    {
        $p = $this->myPayment($ext);
        $p['status'] = Subs::syncPayment($p);
        $prov = $p['status'] === 'pending' && $this->db->table('subscriptions')->where(['payment_id' => $p['id'], 'status' => 'active'])->countAllResults() > 0;
        return view('pro/pay', ['pay' => $p, 'provisional' => $prov]);
    }

    public function payCheck(string $ext)
    {
        $p = $this->myPayment($ext);
        return $this->json(['status' => Subs::syncPayment($p)]);
    }

    /** Webhook de la passerelle : jamais de confiance aveugle, le statut est revérifié auprès de l'API. */
    public function webhook()
    {
        $raw = (string) $this->request->getBody();
        $json = json_decode($raw, true);
        $params = array_merge((array) $this->request->getGet(), (array) $this->request->getPost(), is_array($json) ? $json : []);
        foreach (['data', 'metadata'] as $k) { if (isset($params[$k]) && is_array($params[$k])) { $params += $params[$k]; } }
        if (isset($params['data']['metadata']) && is_array($params['data']['metadata'])) { $params += $params['data']['metadata']; }
        // GeniusPay : le webhook imbrique la transaction (data.transaction.reference, data.transaction.metadata.external_reference)
        if (isset($params['data']['transaction']) && is_array($params['data']['transaction'])) {
            $params += $params['data']['transaction'];
            if (isset($params['data']['transaction']['metadata']) && is_array($params['data']['transaction']['metadata'])) { $params += $params['data']['transaction']['metadata']; }
        }
        $pick = static function (array $keys) use ($params): string {
            foreach ($keys as $k) { if (isset($params[$k]) && is_scalar($params[$k]) && (string) $params[$k] !== '') { return (string) $params[$k]; } }
            return '';
        };
        $ref = $pick(['reference', 'transaction_id', 'transactionId', 'id', 'payment_id']);
        $ext = $pick(['external_reference', 'merchant_reference', 'order_id', 'tx_ref', 'merchant_transaction_id', 'productId']);
        $p = $this->db->query('SELECT * FROM payments WHERE (gateway_reference=? AND ?<>"") OR (external_reference=? AND ?<>"") OR (external_reference=? AND ?<>"") LIMIT 1', [$ref, $ref, $ext, $ext, $ref, $ref])->getRowArray();
        if (! $p) { return $this->response->setStatusCode(404)->setBody('unknown'); }
        // Chaque paiement est vérifié avec SA passerelle (plusieurs passerelles peuvent être actives en même temps).
        $gw = Gateway::make((string) $p['gateway']);
        if (! $gw->verifyWebhook($raw, $this->request, $params)) { return $this->response->setStatusCode(400)->setBody('bad signature'); }
        // Page de paiement Campay : la référence n'est connue qu'au webhook (signé) ; on la mémorise pour revérifier le statut via l'API.
        if ($p['gateway'] === 'campay' && (string) ($p['gateway_reference'] ?? '') === '' && $ref !== '' && (string) env('campay.webhookKey', '') !== '' && $ext === $p['external_reference']) {
            $this->db->table('payments')->where('id', $p['id'])->update(['gateway_reference' => mb_substr($ref, 0, 120)]);
            $p['gateway_reference'] = $ref;
        }
        Subs::syncPayment($p);
        return $this->response->setBody('OK');
    }
}
