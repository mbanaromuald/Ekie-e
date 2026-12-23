<?php

namespace App\Controllers;

use App\Libraries\Sms;

class Agent extends BaseController
{
    public function index()
    {
        $l = 'name_' . cur_lang();
        $isAdmin = urole() === 'admin';
        $scope = $isAdmin ? '1=1' : 'u.created_by=' . uid();
        $pros = $this->db->query(
            "SELECT p.id,u.first_name,u.last_name,u.phone,u.sms_only,u.created_at,COALESCE(pr.$l,'') AS prof,COALESCE(ci.name,'') AS city
             FROM profiles p JOIN users u ON u.id=p.user_id LEFT JOIN professions pr ON pr.id=p.profession_id LEFT JOIN cities ci ON ci.id=p.city_id
             WHERE $scope AND u.created_by IS NOT NULL ORDER BY u.id DESC LIMIT 60"
        )->getResultArray();
        $perCity = $this->db->query("SELECT ci.name,COUNT(*) n FROM profiles p JOIN users u ON u.id=p.user_id JOIN cities ci ON ci.id=p.city_id WHERE $scope AND u.created_by IS NOT NULL GROUP BY ci.id ORDER BY n DESC LIMIT 12")->getResultArray();
        return view('agent/index', $this->refData() + ['pros' => $pros, 'perCity' => $perCity, 'target' => (int) setting('pilot_target_per_city', '50')]);
    }

    public function createPro()
    {
        $in = $this->request->getPost();
        $first = trim((string) ($in['first_name'] ?? ''));
        $last = trim((string) ($in['last_name'] ?? ''));
        $city = $this->db->table('cities')->where('id', (int) ($in['city_id'] ?? 0))->get()->getRowArray();
        $prof = \App\Libraries\Professions::resolve($in, 'agent ' . session('name'));
        if (mb_strlen($first) < 2 || mb_strlen($last) < 2) { return $this->fail('val.name'); }
        if (! $city) { return $this->fail('val.place'); }
        $quartier = mb_substr(trim((string) ($in['quartier'] ?? '')), 0, 100);
        if (mb_strlen($quartier) < 2) { return $this->fail('val.quartier'); }
        if (is_string($prof)) { return $this->fail($prof); }
        $country = $this->db->table('countries')->where('id', $city['country_id'])->get()->getRowArray();
        $phone = normalize_phone((string) ($in['phone'] ?? ''), $country['dial']);
        if ($phone === '') { return redirect()->back()->withInput()->with('error', phone_msg((string) ($in['phone'] ?? ''), $country['dial'])); }
        if ($this->db->table('users')->where('phone', $phone)->countAllResults()) { return $this->fail('val.exists'); }
        $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
        $pass = '';
        for ($i = 0; $i < 8; $i++) { $pass .= $alphabet[random_int(0, strlen($alphabet) - 1)]; }
        $now = date('Y-m-d H:i:s');
        $this->db->transStart();
        $this->db->table('users')->insert(['verified_at' => date('Y-m-d H:i:s'), 'role' => 'pro', 'first_name' => $first, 'last_name' => $last, 'phone' => $phone, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'country_id' => $country['id'], 'city_id' => $city['id'], 'lang' => cur_lang(), 'sms_only' => empty($in['sms_only']) ? 0 : 1, 'created_by' => uid(), 'created_at' => $now]);
        $uid = (int) $this->db->insertID();
        $this->db->table('profiles')->insert(['user_id' => $uid, 'profession_id' => $prof['id'], 'country_id' => $country['id'], 'city_id' => $city['id'], 'quartier' => $quartier, 'headline' => mb_substr(trim((string) ($in['headline'] ?? '')), 0, 160), 'created_at' => $now]);
        if (! empty($in['pilot'])) {
            $easy = $this->db->table('plans')->where('code', 'easy')->get()->getRowArray();
            if ($easy) {
                $this->db->table('subscriptions')->insert(['user_id' => $uid, 'plan_id' => $easy['id'], 'source' => 'free', 'status' => 'active', 'starts_at' => $now, 'ends_at' => date('Y-m-d H:i:s', time() + 30 * 86400), 'created_at' => $now]);
                $this->db->table('subscription_cities')->insert(['subscription_id' => $this->db->insertID(), 'city_id' => $city['id']]);
            }
        }
        $this->db->transComplete();
        if (! $this->db->transStatus()) { return $this->fail('val.generic'); }
        Sms::send('+' . $phone, t('agent.sms', ['phone' => $phone, 'pass' => $pass, 'url' => base_url()]));
        \App\Libraries\Notifier::user($uid, 'welcome', 'n.pro_created', ['agent' => session('name')], 'n.pro_created_b', '/pro-area', false);
        \App\Libraries\Notifier::admins('user', 'a.pro_created', ['name' => $first . ' ' . $last, 'agent' => session('name')], 'a.pro_created_b', '/admin/users/' . $uid, (int) uid());
        return redirect()->to('/agent')->with('success', t('agent.created', ['name' => $first . ' ' . $last, 'phone' => '+' . $phone, 'pass' => $pass]));
    }
}
