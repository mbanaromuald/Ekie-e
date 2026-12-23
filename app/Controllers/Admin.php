<?php

namespace App\Controllers;

use App\Libraries\Notifier;
use App\Libraries\GeoNamesImporter;
use App\Libraries\Mailer;

class Admin extends BaseController
{
    /** Informe les autres administrateurs d'une opération de configuration (traçabilité). */
    private function audit(string $opKey, string $target = ''): void
    {
        Notifier::admins('admin', 'a.audit', ['what_k' => $opKey, 'admin' => Notifier::name((int) uid()), 'target' => $target !== '' ? ' · ' . $target : ''], 'a.audit_b', '/admin', (int) uid());
    }

    public function index()
    {
        $c = fn (string $sql) => (int) $this->db->query($sql)->getRow()->c;
        $s = [
            'clients' => $c("SELECT COUNT(*) c FROM users WHERE role='client'"), 'pros' => $c("SELECT COUNT(*) c FROM users WHERE role='pro'"),
            'agents' => $c("SELECT COUNT(*) c FROM users WHERE role='agent'"), 'subs' => $c("SELECT COUNT(*) c FROM subscriptions WHERE status='active' AND ends_at>NOW()"),
            'revenue' => $c("SELECT COALESCE(SUM(amount),0) c FROM payments WHERE status='successful'"), 'pending' => $c("SELECT COUNT(*) c FROM payments WHERE status='pending'"),
            'leads' => $c("SELECT COUNT(*) c FROM leads WHERE created_at>DATE_SUB(NOW(),INTERVAL 30 DAY)"), 'pending_prof' => $c("SELECT COUNT(*) c FROM professions WHERE status='pending'"), 'team' => $c("SELECT COUNT(*) c FROM conversations WHERE type='team'"),
            'no_profile' => $c("SELECT COUNT(*) c FROM users u LEFT JOIN profiles p ON p.user_id=u.id WHERE u.role='pro' AND p.id IS NULL"),
            'profiles' => $c('SELECT COUNT(*) c FROM profiles'), 'hidden' => $c('SELECT COUNT(*) c FROM profiles WHERE visible=0'),
            'blocked_pros' => $c("SELECT COUNT(*) c FROM users WHERE role='pro' AND status='blocked'"),
        ];
        $last = $this->db->query("SELECT id,first_name,last_name,role,created_at FROM users ORDER BY id DESC LIMIT 8")->getResultArray();
        $d = $this->dashboardData();
        return view('admin/index', compact('s', 'last', 'd'));
    }

    /** Indicateurs et séries des graphiques du tableau de bord (calculés sur les données réelles). */
    private function dashboardData(): array
    {
        $c = fn (string $sql, array $b = []) => (float) ($this->db->query($sql, $b)->getRow()->c ?? 0);
        $rows = fn (string $sql, array $b = []) => $this->db->query($sql, $b)->getResultArray();
        $amt = 'COALESCE(NULLIF(amount_xaf,0),amount)';
        $win = fn (string $tbl, string $col = 'created_at', string $extra = '') => [
            $c("SELECT COUNT(*) c FROM $tbl WHERE $col>=DATE_SUB(NOW(),INTERVAL 30 DAY)$extra"),
            $c("SELECT COUNT(*) c FROM $tbl WHERE $col>=DATE_SUB(NOW(),INTERVAL 60 DAY) AND $col<DATE_SUB(NOW(),INTERVAL 30 DAY)$extra"),
        ];
        $k = [];
        $k['users'] = $win('users');
        $k['pros'] = $win('users', 'created_at', " AND role='pro'");
        $k['leads'] = $win('leads');
        $k['msgs'] = $win('messages');
        $k['rev'] = [
            $c("SELECT COALESCE(SUM($amt),0) c FROM payments WHERE status='successful' AND created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)"),
            $c("SELECT COALESCE(SUM($amt),0) c FROM payments WHERE status='successful' AND created_at>=DATE_SUB(NOW(),INTERVAL 60 DAY) AND created_at<DATE_SUB(NOW(),INTERVAL 30 DAY)"),
        ];
        $k['users_total'] = $c('SELECT COUNT(*) c FROM users');
        $k['rating'] = $c('SELECT COALESCE(AVG(rating),0) c FROM reviews');
        $k['reviews'] = $c('SELECT COUNT(*) c FROM reviews');
        $k['verified'] = $c('SELECT COUNT(*) c FROM profiles WHERE verified=1');
        $k['profiles'] = $c('SELECT COUNT(*) c FROM profiles');
        $k['reports_new'] = $c("SELECT COUNT(*) c FROM reports WHERE status='new'");
        $k['nl'] = $c('SELECT COUNT(*) c FROM newsletter_subscribers WHERE unsubscribed_at IS NULL');
        $k['pay_all'] = $c("SELECT COUNT(*) c FROM payments WHERE created_at>=DATE_SUB(NOW(),INTERVAL 90 DAY)");
        $k['pay_ok'] = $c("SELECT COUNT(*) c FROM payments WHERE status='successful' AND created_at>=DATE_SUB(NOW(),INTERVAL 90 DAY)");

        // 30 derniers jours : inscriptions par rôle + messages
        $days = [];
        for ($i = 29; $i >= 0; $i--) { $days[date('Y-m-d', strtotime("-$i day"))] = 0; }
        $sClients = $sPros = $sMsgs = $days;
        foreach ($rows("SELECT DATE(created_at) d,role,COUNT(*) n FROM users WHERE created_at>=DATE_SUB(CURDATE(),INTERVAL 29 DAY) GROUP BY d,role") as $r) {
            if ($r['role'] === 'pro' && isset($sPros[$r['d']])) { $sPros[$r['d']] += (int) $r['n']; } elseif (isset($sClients[$r['d']])) { $sClients[$r['d']] += (int) $r['n']; }
        }
        foreach ($rows('SELECT DATE(created_at) d,COUNT(*) n FROM messages WHERE created_at>=DATE_SUB(CURDATE(),INTERVAL 29 DAY) GROUP BY d') as $r) {
            if (isset($sMsgs[$r['d']])) { $sMsgs[$r['d']] = (int) $r['n']; }
        }
        $sLeads = $days;
        foreach ($rows('SELECT DATE(created_at) d,COUNT(*) n FROM leads WHERE created_at>=DATE_SUB(CURDATE(),INTERVAL 29 DAY) GROUP BY d') as $r) {
            if (isset($sLeads[$r['d']])) { $sLeads[$r['d']] = (int) $r['n']; }
        }
        $dayLabels = array_map(static fn ($x) => date('d/m', strtotime($x)), array_keys($days));

        // 12 derniers mois : revenus encaissés
        $months = [];
        for ($i = 11; $i >= 0; $i--) { $months[date('Y-m', strtotime(date('Y-m-01') . " -$i month"))] = 0; }
        $nPay = $months;
        foreach ($rows("SELECT DATE_FORMAT(created_at,'%Y-%m') m,SUM($amt) v,COUNT(*) n FROM payments WHERE status='successful' AND created_at>=?  GROUP BY m", [array_key_first($months) . '-01']) as $r) {
            if (isset($months[$r['m']])) { $months[$r['m']] = (float) $r['v']; $nPay[$r['m']] = (int) $r['n']; }
        }
        $monthLabels = array_map(static fn ($x) => date('m/y', strtotime($x . '-01')), array_keys($months));

        $l = 'name_' . cur_lang();
        $roles = $rows('SELECT role label,COUNT(*) value FROM users GROUP BY role ORDER BY value DESC');
        $payStatus = $rows('SELECT status label,COUNT(*) value FROM payments GROUP BY status ORDER BY value DESC');
        $gateways = $rows("SELECT gateway label,COUNT(*) value,SUM(CASE WHEN status='successful' THEN $amt ELSE 0 END) amount FROM payments GROUP BY gateway ORDER BY value DESC");
        $subsPlan = $rows("SELECT pl.name label,COUNT(*) value FROM subscriptions s JOIN plans pl ON pl.id=s.plan_id WHERE s.status='active' AND s.ends_at>NOW() GROUP BY pl.id ORDER BY value DESC");
        $topProf = $rows("SELECT pr.$l label,COUNT(*) value FROM profiles p JOIN professions pr ON pr.id=p.profession_id GROUP BY p.profession_id ORDER BY value DESC LIMIT 8");
        $topCities = $rows('SELECT ci.id,ci.name label,COUNT(*) value FROM profiles p JOIN cities ci ON ci.id=p.city_id GROUP BY p.city_id ORDER BY value DESC LIMIT 8');
        if ($topCities) {
            $ids = array_map('intval', array_column($topCities, 'id'));
            $lc = array_column($rows('SELECT city_id,COUNT(*) n FROM leads WHERE city_id IN (' . implode(',', $ids) . ') AND created_at>=DATE_SUB(NOW(),INTERVAL 90 DAY) GROUP BY city_id'), 'n', 'city_id');
            foreach ($topCities as &$tc) { $tc['value2'] = (int) ($lc[$tc['id']] ?? 0); }
            unset($tc);
        }
        $ratings = array_fill(1, 5, 0);
        foreach ($rows('SELECT rating,COUNT(*) n FROM reviews GROUP BY rating') as $r) { if (isset($ratings[(int) $r['rating']])) { $ratings[(int) $r['rating']] = (int) $r['n']; } }
        $funnel = [
            ['label' => t('dash.f_leads'), 'value' => (int) $c('SELECT COUNT(*) c FROM leads WHERE created_at>=DATE_SUB(NOW(),INTERVAL 90 DAY)')],
            ['label' => t('dash.f_notified'), 'value' => (int) $c('SELECT COUNT(*) c FROM leads WHERE notified_at IS NOT NULL AND created_at>=DATE_SUB(NOW(),INTERVAL 90 DAY)')],
            ['label' => t('dash.f_converted'), 'value' => (int) $c('SELECT COUNT(*) c FROM leads WHERE converted_at IS NOT NULL AND created_at>=DATE_SUB(NOW(),INTERVAL 90 DAY)')],
            ['label' => t('dash.f_reviews'), 'value' => (int) $c('SELECT COUNT(*) c FROM reviews WHERE created_at>=DATE_SUB(NOW(),INTERVAL 90 DAY)')],
        ];

        // Lecture automatique : phrases générées à partir des chiffres
        $pct = static fn (float $a, float $b) => $b > 0 ? (int) round(($a - $b) / $b * 100) : null;
        $ins = [];
        $du = $pct($k['users'][0], $k['users'][1]);
        $ins[] = ['tone' => $du === null || $du >= 0 ? 'up' : 'down', 'text' => $du === null ? t('dash.i_users_new', ['n' => (int) $k['users'][0]]) : t($du >= 0 ? 'dash.i_users_up' : 'dash.i_users_down', ['n' => (int) $k['users'][0], 'p' => abs($du)])];
        $dr = $pct($k['rev'][0], $k['rev'][1]);
        if ($k['rev'][0] > 0 || $k['rev'][1] > 0) { $ins[] = ['tone' => $dr === null || $dr >= 0 ? 'up' : 'down', 'text' => t($dr === null || $dr >= 0 ? 'dash.i_rev_up' : 'dash.i_rev_down', ['v' => money($k['rev'][0]), 'p' => abs((int) $dr)])]; }
        if ($topCities) {
            $best = $topCities[0];
            $ins[] = ['tone' => 'info', 'text' => t('dash.i_city', ['city' => $best['label'], 'n' => (int) $best['value']])];
            $gap = null;
            foreach ($topCities as $tc) { $ratio = $tc['value2'] / max(1, $tc['value']); if ($tc['value2'] > 0 && ($gap === null || $ratio > $gap['r'])) { $gap = ['r' => $ratio, 'c' => $tc]; } }
            if ($gap && $gap['r'] >= 1) { $ins[] = ['tone' => 'warn', 'text' => t('dash.i_gap', ['city' => $gap['c']['label'], 'l' => $gap['c']['value2'], 'p' => $gap['c']['value']])]; }
        }
        if ($topProf) { $ins[] = ['tone' => 'info', 'text' => t('dash.i_prof', ['prof' => $topProf[0]['label'], 'n' => (int) $topProf[0]['value']])]; }
        if ($funnel[0]['value'] > 0) { $ins[] = ['tone' => $funnel[2]['value'] / $funnel[0]['value'] >= .3 ? 'up' : 'warn', 'text' => t('dash.i_conv', ['p' => (int) round($funnel[2]['value'] / $funnel[0]['value'] * 100), 'n' => $funnel[0]['value']])]; }
        if ($k['pay_all'] > 0) { $ins[] = ['tone' => $k['pay_ok'] / $k['pay_all'] >= .6 ? 'up' : 'warn', 'text' => t('dash.i_pay', ['p' => (int) round($k['pay_ok'] / $k['pay_all'] * 100)])]; }
        if ($k['profiles'] > 0) { $ins[] = ['tone' => 'info', 'text' => t('dash.i_verified', ['p' => (int) round($k['verified'] / $k['profiles'] * 100)])]; }

        $charts = [
            'signups' => ['labels' => $dayLabels, 'series' => [['name' => t('admin.clients'), 'data' => array_values($sClients)], ['name' => t('admin.pros'), 'data' => array_values($sPros)]]],
            'activity' => ['labels' => $dayLabels, 'series' => [['name' => t('dash.messages'), 'data' => array_values($sMsgs)], ['name' => t('dash.leads'), 'data' => array_values($sLeads)]]],
            'revenue' => ['labels' => $monthLabels, 'series' => [['name' => t('admin.revenue'), 'data' => array_values($months)]], 'counts' => array_values($nPay), 'money' => true],
            'roles' => $roles, 'payStatus' => $payStatus, 'subsPlan' => $subsPlan,
            'gateways' => $gateways, 'topProf' => $topProf, 'topCities' => $topCities,
            'ratings' => ['labels' => ['1★', '2★', '3★', '4★', '5★'], 'series' => [['name' => t('dash.reviews'), 'data' => array_values($ratings)]]],
            'funnel' => $funnel,
            'spark' => ['users' => array_values(array_map(static fn ($a, $b) => $a + $b, $sClients, $sPros)), 'leads' => array_values($sLeads), 'msgs' => array_values($sMsgs), 'rev' => array_values($months)],
        ];
        return ['k' => $k, 'charts' => $charts, 'insights' => $ins, 'pct' => $pct];
    }

    /* ---------------- Assistant IA (chatbot) ---------------- */
    public function assistant()
    {
        $keys = [];
        foreach (array_keys(\App\Libraries\Ai::PROVIDERS) as $p) { $keys[$p] = \App\Libraries\Ai::key($p); }
        $s = [];
        foreach ($this->db->table('settings')->like('k', 'ai_', 'after')->get()->getResultArray() as $r) { $s[$r['k']] = $r['v']; }
        return view('admin/assistant', ['s' => $s, 'keys' => $keys, 'active' => \App\Libraries\Ai::active(), 'test' => session()->getFlashdata('ai_test')]);
    }

    public function assistantSave()
    {
        $set = fn (string $k, string $v) => $this->db->query('INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)', [$k, $v]);
        $prov = (string) $this->request->getPost('ai_provider');
        $set('ai_provider', isset(\App\Libraries\Ai::PROVIDERS[$prov]) ? $prov : 'rules');
        foreach (array_keys(\App\Libraries\Ai::PROVIDERS) as $p) {
            $key = trim((string) $this->request->getPost('ai_' . $p . '_key'));
            if ($this->request->getPost('ai_' . $p . '_key_clear')) { $set('ai_' . $p . '_key', ''); } elseif ($key !== '') { $set('ai_' . $p . '_key', mb_substr($key, 0, 300)); } // champ vide = clé conservée
            $set('ai_' . $p . '_model', mb_substr(preg_replace('#[^A-Za-z0-9._:/\-]#', '', (string) $this->request->getPost('ai_' . $p . '_model')) ?? '', 0, 100));
        }
        $set('ai_temperature', (string) max(0, min(1, round((float) $this->request->getPost('ai_temperature'), 2))));
        $set('ai_max_tokens', (string) max(64, min(2048, (int) $this->request->getPost('ai_max_tokens'))));
        $set('ai_instructions', mb_substr(trim((string) $this->request->getPost('ai_instructions')), 0, 2000));
        $this->audit('op.settings', 'Assistant IA');
        return redirect()->to('/admin/assistant')->with('success', t('admin.done'));
    }

    /** Envoie une question de test au fournisseur choisi (réglages enregistrés). */
    public function assistantTest()
    {
        $p = (string) $this->request->getPost('provider');
        if (! isset(\App\Libraries\Ai::PROVIDERS[$p])) { return redirect()->to('/admin/assistant'); }
        $q = mb_substr(trim((string) $this->request->getPost('q')) ?: 'Bonjour, que proposes-tu ?', 0, 300);
        $r = \App\Libraries\Ai::chat($p, 'Tu es l\'assistant de la plateforme ' . setting('site_name', 'Ekié-e') . '. Réponds en une ou deux phrases.', [['role' => 'user', 'content' => $q]]);
        return redirect()->to('/admin/assistant')->with('ai_test', ['provider' => $p, 'q' => $q] + $r);
    }

    public function users()
    {
        $q = trim((string) $this->request->getGet('q'));
        $role = (string) $this->request->getGet('role');
        $page = max(1, (int) $this->request->getGet('page'));
        $w = ['1=1']; $b = [];
        if (in_array($role, ['client', 'pro', 'agent', 'admin'], true)) { $w[] = 'u.role=?'; $b[] = $role; }
        if ($q !== '') { $like = '%' . $q . '%'; $w[] = '(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)'; array_push($b, $like, $like, $like, $like); }
        $sql = 'FROM users u LEFT JOIN profiles p ON p.user_id=u.id WHERE ' . implode(' AND ', $w);
        $total = (int) $this->db->query('SELECT COUNT(*) c ' . $sql, $b)->getRow()->c;
        $rows = $this->db->query('SELECT u.id,u.first_name,u.last_name,u.email,u.phone,u.role,u.status,u.created_at,p.verified,p.visible,p.id AS pid,(SELECT pl.name FROM subscriptions sb JOIN plans pl ON pl.id=sb.plan_id WHERE sb.user_id=u.id AND sb.status=\'active\' AND sb.ends_at>NOW() ORDER BY sb.ends_at DESC LIMIT 1) AS plan ' . $sql . ' ORDER BY u.id DESC LIMIT 30 OFFSET ' . (($page - 1) * 30), $b)->getResultArray();
        $plans = $this->db->table('plans')->orderBy('sort')->get()->getResultArray();
        return view('admin/users', compact('rows', 'total', 'page', 'q', 'role', 'plans'));
    }

    public function toggleUser(int $id)
    {
        if ($id !== uid()) {
            $this->db->query("UPDATE users SET status=IF(status='active','blocked','active') WHERE id=?", [$id]);
            $st = (string) $this->db->table('users')->select('status')->where('id', $id)->get()->getRow('status');
            $ok = $st === 'active';
            Notifier::user($id, 'security', $ok ? 'n.account_unblocked' : 'n.account_blocked', [], $ok ? 'n.account_unblocked_b' : 'n.account_blocked_b', '/notifications', true);
            Notifier::admins('security', $ok ? 'a.user_unblocked' : 'a.user_blocked', ['name' => Notifier::name($id)], 'a.by', '/admin/users/' . $id, (int) uid());
        }
        return redirect()->back()->with('success', t('admin.done'));
    }

    public function verify(int $id)
    {
        $this->db->query('UPDATE profiles SET verified=1-verified WHERE user_id=?', [$id]);
        $v = (int) $this->db->table('profiles')->select('verified')->where('user_id', $id)->get()->getRow('verified');
        Notifier::user($id, 'profile', $v ? 'n.verified' : 'n.unverified', [], $v ? 'n.verified_b' : null, '/pro-area', true);
        Notifier::admins('profile', $v ? 'a.verified' : 'a.unverified', ['name' => Notifier::name($id)], 'a.by', '/admin/users/' . $id, (int) uid());
        return redirect()->back()->with('success', t('admin.done'));
    }

    public function plans()
    {
        return view('admin/plans', ['plans' => $this->db->table('plans')->orderBy('sort')->get()->getResultArray()]);
    }

    public function savePlan(int $id)
    {
        $in = $this->request->getPost();
        $this->db->table('plans')->where('id', $id)->update(['name' => mb_substr(trim((string) $in['name']), 0, 60), 'cities_limit' => max(0, (int) $in['cities_limit']), 'price' => max(0, (int) $in['price']), 'active' => empty($in['active']) ? 0 : 1]);
        $this->audit('op.plan_save', mb_substr(trim((string) ($in['name'] ?? '')), 0, 60));
        return redirect()->to('/admin/plans')->with('success', t('admin.done'));
    }

    public function payments()
    {
        $rows = $this->db->query('SELECT p.*,u.first_name,u.last_name,pl.name plan FROM payments p JOIN users u ON u.id=p.user_id JOIN plans pl ON pl.id=p.plan_id ORDER BY p.id DESC LIMIT 150')->getResultArray();
        return view('admin/payments', compact('rows'));
    }

    /** Paiement en espèces : l'administrateur confirme l'encaissement (forfait activé) ou le refuse. */
    public function cashDecision(int $id)
    {
        $p = $this->db->table('payments')->where(['id' => $id, 'gateway' => 'cash', 'status' => 'pending'])->get()->getRowArray();
        if (! $p) { return redirect()->to('/admin/payments')->with('error', t('val.generic')); }
        if ($this->request->getPost('decision') === 'ok') {
            \App\Libraries\Subs::activatePayment($id);
            $this->audit('op.settings', 'cash ok #' . $id);
        } else {
            \App\Libraries\Subs::rejectPayment($id, 'cash_refused');
            \App\Libraries\Notifier::user((int) $p['user_id'], 'payment', 'n.pay_failed', ['plan' => (string) $this->db->table('plans')->select('name')->where('id', $p['plan_id'])->get()->getRow('name')], 'n.pay_failed_b', '/pro-area/subscribe', false, true);
            $this->audit('op.settings', 'cash ko #' . $id);
        }
        return redirect()->to('/admin/payments')->with('success', t('admin.done'));
    }

    /* ---------------- Messages aux professionnels (individuels ou groupés) ---------------- */
    /** Professionnels actifs (hors comptes de démonstration) selon les filtres : mot-clé, pays, abonnement. */
    private function broadcastPros(array $f, ?array $ids = null): array
    {
        $w = ["u.role='pro'", "u.status='active'", 'u.is_demo=0']; $b = [];
        if ($f['q'] !== '') { $like = '%' . $f['q'] . '%'; $w[] = '(u.first_name LIKE ? OR u.last_name LIKE ? OR u.phone LIKE ? OR u.email LIKE ?)'; array_push($b, $like, $like, $like, $like); }
        if ($f['country'] > 0) { $w[] = 'COALESCE(p.country_id,u.country_id)=?'; $b[] = $f['country']; }
        $sub = "EXISTS(SELECT 1 FROM subscriptions sb WHERE sb.user_id=u.id AND sb.status='active' AND sb.ends_at>NOW())";
        if ($f['sub'] === 'active') { $w[] = $sub; } elseif ($f['sub'] === 'none') { $w[] = 'NOT ' . $sub; }
        if ($ids !== null) { $w[] = $ids ? 'u.id IN (' . implode(',', array_map('intval', $ids)) . ')' : '0'; }
        return $this->db->query("SELECT u.id,u.first_name,u.last_name,u.phone,u.lang,$sub AS subscribed FROM users u LEFT JOIN profiles p ON p.user_id=u.id WHERE " . implode(' AND ', $w) . ' ORDER BY u.first_name,u.last_name', $b)->getResultArray();
    }

    private function broadcastFilters(array $in): array
    {
        $sub = (string) ($in['sub'] ?? '');
        return ['q' => trim((string) ($in['q'] ?? '')), 'country' => (int) ($in['country'] ?? 0), 'sub' => in_array($sub, ['active', 'none'], true) ? $sub : ''];
    }

    public function broadcast()
    {
        $f = $this->broadcastFilters($this->request->getGet());
        $l = 'name_' . cur_lang();
        $countries = $this->db->query("SELECT DISTINCT co.id,co.$l AS name FROM countries co JOIN users u ON u.country_id=co.id AND u.role='pro' ORDER BY name")->getResultArray();
        return view('admin/broadcast', ['rows' => $this->broadcastPros($f), 'f' => $f, 'countries' => $countries, 'waApi' => \App\Libraries\WhatsApp::enabled(), 'manual' => session('bc_manual') ?? []]);
    }

    public function broadcastSend()
    {
        $in = $this->request->getPost();
        $f = $this->broadcastFilters($in);
        $back = '/admin/broadcast?' . http_build_query(array_filter($f));
        $body = trim((string) ($in['body'] ?? ''));
        if (mb_strlen($body) < 3 || mb_strlen($body) > 2000) { return redirect()->to($back)->withInput()->with('error', t('bc.err_body')); }
        $pros = ($in['scope'] ?? '') === 'all' ? $this->broadcastPros($f) : $this->broadcastPros($f, array_map('intval', (array) ($in['ids'] ?? [])));
        if (! $pros) { return redirect()->to($back)->withInput()->with('error', t('bc.err_none')); }
        $wa = ! empty($in['whatsapp']);
        $waApi = $wa && \App\Libraries\WhatsApp::enabled();
        @set_time_limit(600); // shortcut: envoi synchrone, ok jusqu'à quelques centaines de pros ; au-delà, passer par une file d'attente (cron)
        $now = date('Y-m-d H:i:s');
        $title = t('notif.new_msg', ['name' => session('name')]);
        $ok = 0; $waOk = 0; $waKo = 0; $noPhone = 0; $manual = [];
        foreach ($pros as $p) {
            $uid = (int) $p['id'];
            // Même conversation « équipe Ekié-e » que le message individuel (Messages::withUser) : le pro y répond normalement.
            $c = $this->db->table('conversations')->select('id')->where(['type' => 'team', 'owner_id' => $uid])->get()->getRowArray();
            if ($c) {
                $cid = (int) $c['id'];
            } else {
                $this->db->table('conversations')->insert(['type' => 'team', 'owner_id' => $uid, 'agreement' => 'waiver', 'last_message_at' => $now, 'created_at' => $now]);
                $cid = (int) $this->db->insertID();
            }
            $this->db->table('messages')->insert(['conversation_id' => $cid, 'sender_id' => uid(), 'body' => $body, 'created_at' => $now]);
            $this->db->table('conversations')->where('id', $cid)->update(['last_message_at' => $now]);
            Notifier::to($uid, 'message', $title, mb_substr($body, 0, 80), '/messages/' . $cid);
            $ok++;
            if ($wa && ! $p['phone']) { $noPhone++; }
            if ($wa && $p['phone']) {
                if ($waApi) {
                    \App\Libraries\WhatsApp::send('+' . $p['phone'], 'Ekié-e : ' . $body) ? $waOk++ : $waKo++;
                } else {
                    $manual[] = ['name' => $p['first_name'] . ' ' . $p['last_name'], 'phone' => $p['phone']];
                }
            }
        }
        $this->audit('op.broadcast', $ok . ' pros' . ($wa ? ' +WhatsApp' : ''));
        $msg = t('bc.sent', ['n' => $ok]) . ($waApi ? ' ' . t('bc.wa_sent', ['ok' => $waOk, 'ko' => $waKo]) : '') . ($noPhone ? ' ' . t('bc.wa_nophone', ['n' => $noPhone]) : '');
        $r = redirect()->to($back)->with('success', $msg);
        if ($manual) {
            session()->setFlashdata('bc_manual', ['body' => $body, 'list' => array_slice($manual, 0, 500)]);
        }
        return $r;
    }

    public function grant()
    {
        $pro = $this->db->query("SELECT u.id,p.city_id,p.country_id FROM users u JOIN profiles p ON p.user_id=u.id WHERE u.id=? AND u.role='pro'", [(int) $this->request->getPost('user_id')])->getRowArray();
        $plan = $this->db->table('plans')->where('id', (int) $this->request->getPost('plan_id'))->get()->getRowArray();
        $days = max(1, min(366, (int) $this->request->getPost('days')));
        if (! $pro || ! $plan) { return $this->fail('val.generic'); }
        $now = date('Y-m-d H:i:s');
        $this->db->transStart();
        $this->db->table('subscriptions')->insert(['user_id' => $pro['id'], 'plan_id' => $plan['id'], 'source' => 'admin', 'status' => 'active', 'starts_at' => $now, 'ends_at' => date('Y-m-d H:i:s', time() + $days * 86400), 'created_at' => $now]);
        $sid = (int) $this->db->insertID();
        $this->db->table('subscription_cities')->insert(['subscription_id' => $sid, 'city_id' => $pro['city_id']]);
        if ($this->request->getPost('country_wide') && (int) $plan['cities_limit'] > 1) {
            $this->db->query('INSERT IGNORE INTO subscription_cities (subscription_id,city_id) SELECT ?,id FROM cities WHERE country_id=? ORDER BY id LIMIT ' . ((int) $plan['cities_limit']), [$sid, $pro['country_id']]);
        }
        $this->db->transComplete();
        if ($this->db->transStatus()) {
            Notifier::user((int) $pro['id'], 'payment', 'n.plan_granted', ['plan' => $plan['name'], 'days' => $days], 'n.plan_granted_b', '/pro-area', true);
            \App\Libraries\Leads::release((int) $pro['id']);
            Notifier::admins('payment', 'a.plan_granted', ['name' => Notifier::name((int) $pro['id']), 'plan' => $plan['name'], 'days' => $days, 'admin' => Notifier::name((int) uid())], 'a.plan_granted_b', '/admin/users/' . $pro['id'], (int) uid());
        }
        return redirect()->back()->with('success', t('admin.done'));
    }

    /** Envoie un SMS de test avec la passerelle configurée (aide au paramétrage). */
    public function smsTest()
    {
        $n = (string) preg_replace('/\D+/', '', (string) $this->request->getPost('phone'));
        if (strlen($n) === 9) { $n = '237' . $n; } // numéro camerounais saisi sans indicatif
        if (strlen($n) < 10) { return $this->fail('val.phone', '/admin/sms'); }
        $otp = (string) $this->request->getPost('kind') === 'otp';
        $r = \App\Libraries\Sms::send('+' . $n, $otp ? 'Ekie-e : ton code de verification est 123456 (test). Ne le partage jamais.' : 'Ekie-e : SMS de test. Si tu lis ce message, ta passerelle SMS fonctionne.', $otp ? 'otp' : '');
        if ($r['status'] === 'queued') { return redirect()->to('/admin/sms')->with('error', t('admin.sms_test_log')); }
        return redirect()->to('/admin/sms')->with($r['status'] === 'sent' ? 'success' : 'error', t($r['status'] === 'sent' ? 'admin.sms_test_ok' : 'admin.sms_test_ko', ['r' => $r['response']]));
    }

    public function sms()
    {
        return view('admin/sms', ['rows' => $this->db->query('SELECT * FROM sms_outbox ORDER BY id DESC LIMIT 150')->getResultArray()]);
    }

    public function settings()
    {
        $s = [];
        foreach ($this->db->table('settings')->get()->getResultArray() as $r) { $s[$r['k']] = $r['v']; }
        return view('admin/settings', ['s' => $s]);
    }

    public function saveSettings()
    {
        $gw = $this->request->getPost('gateways');
        if (is_array($gw)) { $this->db->query('INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)', ['gateways_enabled', implode(',', array_values(array_intersect($gw, array_keys(\App\Libraries\Gateway::ALL))))]); }
        $allowed = ['mvola_consumer_key', 'mvola_consumer_secret', 'mvola_merchant', 'mvola_partner', 'mvola_sandbox', 'orangemg_auth_header', 'orangemg_merchant_key', 'orangemg_sandbox', 'airtelmg_client_id', 'airtelmg_client_secret', 'airtelmg_sandbox', 'cash_instructions', 'support_whatsapp', 'works_min_price', 'site_name', 'support_phone', 'sub_days', 'sms_driver', 'sms_http_url', 'sms_http_body', 'sms_http_auth', 'sms_from', 'sms_from_otp', 'sms_only_dial', 'pilot_target_per_city', 'activate_on_choice', 'signup_verify', 'wa_driver', 'wa_cloud_phone_id', 'wa_cloud_token', 'wa_cloud_template', 'wa_cloud_lang', 'wa_http_url', 'wa_http_body', 'wa_http_auth', 'works_visibility'];
        foreach ($allowed as $k) {
            $v = $this->request->getPost($k);
            if ($v === null) { continue; }
            if ($k === 'sms_driver' && ! in_array($v, ['log', 'http'], true)) { continue; }
            if ($k === 'sub_days' || $k === 'pilot_target_per_city') { $v = (string) max(1, (int) $v); }
            if (in_array($k, ['activate_on_choice', 'signup_verify', 'mvola_sandbox', 'orangemg_sandbox', 'airtelmg_sandbox'], true)) { $v = $v === '1' ? '1' : '0'; }
            if ($k === 'support_whatsapp') { $v = preg_replace('/\D/', '', (string) $v); }
            if ($k === 'works_visibility' && ! in_array($v, ['plan', 'all', 'none'], true)) { $v = 'plan'; }
            if ($k === 'wa_driver' && ! in_array($v, ['log', 'cloud', 'http'], true)) { $v = 'log'; }
            if ($k === 'works_min_price') { $v = (string) max(0, (int) $v); }
            $this->db->query('INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)', [$k, mb_substr((string) $v, 0, 500)]);
        }
        $this->audit('op.settings');
        return redirect()->to('/admin/settings')->with('success', t('admin.done'));
    }

    /* ---------------- Newsletter ---------------- */
    public function newsletter()
    {
        $c = fn (string $sql) => (int) $this->db->query($sql)->getRow()->c;
        $stats = [
            'active' => $c('SELECT COUNT(*) c FROM newsletter_subscribers WHERE unsubscribed_at IS NULL'),
            'unsub'  => $c('SELECT COUNT(*) c FROM newsletter_subscribers WHERE unsubscribed_at IS NOT NULL'),
        ];
        $byLang = $this->db->query('SELECT lang,COUNT(*) n FROM newsletter_subscribers WHERE unsubscribed_at IS NULL GROUP BY lang')->getResultArray();
        $subs = $this->db->query('SELECT email,lang,created_at,unsubscribed_at FROM newsletter_subscribers ORDER BY id DESC LIMIT 80')->getResultArray();
        $camps = $this->db->query('SELECT * FROM newsletter_campaigns ORDER BY id DESC LIMIT 15')->getResultArray();
        return view('admin/newsletter', compact('stats', 'byLang', 'subs', 'camps') + ['run' => (int) $this->request->getGet('run')]);
    }

    private function nlInput(): ?array
    {
        $subject = trim((string) $this->request->getPost('subject'));
        $body = trim((string) $this->request->getPost('body'));
        $lang = (string) $this->request->getPost('lang_filter');
        $url = trim((string) $this->request->getPost('btn_url'));
        $label = trim((string) $this->request->getPost('btn_label'));
        if ($subject === '' || mb_strlen($subject) > 190 || $body === '' || mb_strlen($body) > 8000) { return null; }
        if ($url !== '' && ! preg_match('#^https?://#i', $url)) { return null; }
        return ['subject' => $subject, 'body' => $body, 'lang_filter' => in_array($lang, self::LANGS, true) ? $lang : null, 'btn_url' => $url ?: null, 'btn_label' => $label !== '' ? mb_substr($label, 0, 60) : null];
    }

    public function newsletterCreate()
    {
        $in = $this->nlInput();
        if (! $in) { return $this->fail('val.generic'); }
        $q = $this->db->table('newsletter_subscribers')->where('unsubscribed_at', null);
        if ($in['lang_filter']) { $q->where('lang', $in['lang_filter']); }
        $total = $q->countAllResults();
        if ($total < 1) { return $this->fail('news.admin.none'); }
        $this->db->table('newsletter_campaigns')->insert($in + ['total' => $total, 'created_at' => date('Y-m-d H:i:s')]);
        return redirect()->to('/admin/newsletter?run=' . $this->db->insertID());
    }

    public function newsletterTest()
    {
        $in = $this->nlInput();
        $me = $this->currentUser();
        if (! $in || empty($me['email'])) { return $this->fail('val.generic'); }
        $ok = Mailer::send($me['email'], '[TEST] ' . $in['subject'], Mailer::render($in['subject'], $in['body'], $in['btn_label'], $in['btn_url'], base_url()));
        return redirect()->to('/admin/newsletter')->with($ok ? 'success' : 'error', $ok ? t('news.admin.test_ok', ['mail' => $me['email']]) : t('news.admin.test_ko'));
    }

    /** Envoie le lot suivant (25 abonnés) — appelé en boucle par le navigateur pour éviter les délais d'attente. */
    public function newsletterSend(int $id)
    {
        $c = $this->db->table('newsletter_campaigns')->where('id', $id)->get()->getRowArray();
        if (! $c) { return $this->json(['error' => 'notfound'], 404); }
        if ($c['status'] === 'done') { return $this->json(['done' => true, 'sent' => (int) $c['sent'], 'failed' => (int) $c['failed'], 'total' => (int) $c['total']]); }
        $q = $this->db->table('newsletter_subscribers')->where('unsubscribed_at', null)->where('id >', (int) $c['last_id'])->orderBy('id')->limit(25);
        if ($c['lang_filter']) { $q->where('lang', $c['lang_filter']); }
        $rows = $q->get()->getResultArray();
        $sent = (int) $c['sent']; $failed = (int) $c['failed']; $last = (int) $c['last_id'];
        foreach ($rows as $r) {
            $unsub = base_url('newsletter/unsubscribe/' . $r['token']);
            if (Mailer::send($r['email'], $c['subject'], Mailer::render($c['subject'], $c['body'], $c['btn_label'], $c['btn_url'], $unsub), $unsub)) { $sent++; } else { $failed++; }
            $last = (int) $r['id'];
        }
        $done = count($rows) < 25;
        if ($done && $c['status'] !== 'done') { $this->audit('op.newsletter', mb_substr((string) $c['subject'], 0, 60)); }
        $this->db->table('newsletter_campaigns')->where('id', $id)->update(['sent' => $sent, 'failed' => $failed, 'last_id' => $last, 'status' => $done ? 'done' : 'sending']);
        return $this->json(['done' => $done, 'sent' => $sent, 'failed' => $failed, 'total' => (int) $c['total']]);
    }

    public function newsletterExport()
    {
        $rows = $this->db->query('SELECT email,lang,created_at FROM newsletter_subscribers WHERE unsubscribed_at IS NULL ORDER BY id')->getResultArray();
        $out = "email,lang,subscribed_at\n";
        foreach ($rows as $r) { $out .= '"' . str_replace('"', '""', $r['email']) . '",' . $r['lang'] . ',' . $r['created_at'] . "\n"; }
        return $this->response->setHeader('Content-Type', 'text/csv; charset=utf-8')->setHeader('Content-Disposition', 'attachment; filename="ekiee-newsletter-' . date('Ymd') . '.csv"')->setBody("\xEF\xBB\xBF" . $out);
    }

    /* ---------------- Villes ---------------- */
    public function cities()
    {
        $l = 'name_' . cur_lang();
        $rows = $this->db->query("SELECT co.iso,co.$l AS name,COUNT(c.id) n FROM countries co LEFT JOIN cities c ON c.country_id=co.id GROUP BY co.id ORDER BY co.$l")->getResultArray();
        $total = array_sum(array_column($rows, 'n'));
        return view('admin/cities', $this->refData() + compact('rows', 'total') + ['zipOk' => class_exists(\ZipArchive::class)]);
    }

    public function importCities()
    {
        @set_time_limit(0);
        $this->db->query('SELECT 1');
        $db = $this->db->connID;
        $tmp = WRITEPATH . 'uploads/geonames-' . bin2hex(random_bytes(4));
        if ($this->request->getPost('mode') === 'upload') {
            $f = $this->request->getFile('file');
            if (! $f || ! $f->isValid()) { return $this->fail('cities.err_file'); }
            $ext = strtolower($f->getClientExtension());
            if (! in_array($ext, ['zip', 'txt'], true)) { return $this->fail('cities.err_file'); }
            $tmp .= '.' . $ext;
            $f->move(dirname($tmp), basename($tmp));
        } else {
            $tmp .= '.zip';
            $d = GeoNamesImporter::download($tmp);
            if ($d !== true) { return $this->fail('cities.err_download'); }
        }
        try {
            $r = GeoNamesImporter::import($db, $tmp);
        } catch (\Throwable $e) {
            log_message('error', 'GeoNames: ' . $e->getMessage());
            $r = 'format';
        }
        @unlink($tmp);
        if (is_string($r)) { return $this->fail($r === 'zip' ? 'cities.err_zip' : 'cities.err_file'); }
        $this->audit('op.cities_import');
        return redirect()->to('/admin/cities')->with('success', t('cities.done', ['n' => number_format($r['inserted'], 0, ',', ' '), 'rows' => number_format($r['rows'], 0, ',', ' ')]));
    }

    public function addCity()
    {
        $country = (int) $this->request->getPost('country_id');
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '' || mb_strlen($name) > 90 || ! $this->db->table('countries')->where('id', $country)->countAllResults()) { return $this->fail('val.place'); }
        $this->db->query('INSERT IGNORE INTO cities (country_id,name) VALUES (?,?)', [$country, $name]);
        $this->audit('op.city', $name);
        return redirect()->to('/admin/cities')->with('success', t('admin.done'));
    }

    /* ---------------- Métiers ---------------- */
    public function professions()
    {
        $rows = $this->db->query("SELECT p.*,c.name_fr AS cat_fr,(SELECT COUNT(*) FROM profiles x WHERE x.profession_id=p.id) AS n,CONCAT(u.first_name,' ',u.last_name) AS author FROM professions p JOIN categories c ON c.id=p.category_id LEFT JOIN users u ON u.id=p.created_by ORDER BY (p.status='pending') DESC,c.sort,p.name_fr")->getResultArray();
        $cats = $this->db->query('SELECT id,icon,name_fr AS name FROM categories ORDER BY sort')->getResultArray();
        return view('admin/professions', compact('rows', 'cats'));
    }

    private function profNames(): array
    {
        $in = $this->request->getPost();
        $fr = mb_substr(trim((string) ($in['name_fr'] ?? '')), 0, 90);
        $o = [];
        foreach (['fr', 'en', 'pt', 'es', 'ar', 'mg'] as $l) { $v = mb_substr(trim((string) ($in['name_' . $l] ?? '')), 0, 90); $o['name_' . $l] = $v !== '' ? $v : $fr; }
        $o['icon'] = clean_icon((string) ($in['icon'] ?? ''));
        return $fr === '' ? [] : $o;
    }

    public function professionCreate()
    {
        $n = $this->profNames();
        $cat = (int) $this->request->getPost('category_id');
        if (! $n || ! $this->db->table('categories')->where('id', $cat)->countAllResults()) { return $this->fail('val.generic'); }
        $this->db->table('professions')->insert($n + ['category_id' => $cat, 'slug' => 'x-' . bin2hex(random_bytes(5)), 'status' => 'active', 'created_by' => uid(), 'created_at' => date('Y-m-d H:i:s')]);
        $this->audit('op.prof_add', $n['name_fr']);
        return redirect()->to('/admin/professions')->with('success', t('admin.done'));
    }

    public function professionSave(int $id)
    {
        $n = $this->profNames();
        $cat = (int) $this->request->getPost('category_id');
        if (! $n || ! $this->db->table('categories')->where('id', $cat)->countAllResults()) { return $this->fail('val.generic'); }
        $before = $this->db->table('professions')->where('id', $id)->get()->getRowArray();
        $this->db->table('professions')->where('id', $id)->update($n + ['category_id' => $cat, 'status' => 'active']);
        if ($before && $before['status'] === 'pending' && $before['created_by'] && (int) $before['created_by'] !== (int) uid()) {
            Notifier::user((int) $before['created_by'], 'prof', 'n.prof_approved', ['name' => $n['name_fr']], 'n.prof_approved_b', '/pro-area', true);
        }
        $this->audit('op.prof_save', $n['name_fr']);
        return redirect()->to('/admin/professions')->with('success', t('admin.done'));
    }

    public function professionMerge(int $id)
    {
        $to = (int) $this->request->getPost('target_id');
        if ($to === $id || ! $this->db->table('professions')->where(['id' => $to, 'status' => 'active'])->countAllResults()) { return $this->fail('val.generic'); }
        $old = $this->db->table('professions')->where('id', $id)->get()->getRowArray();
        $target = $this->db->table('professions')->where('id', $to)->get()->getRowArray();
        $this->db->transStart();
        $this->db->query('UPDATE profiles SET profession_id=? WHERE profession_id=?', [$to, $id]);
        $this->db->table('professions')->where('id', $id)->delete();
        $this->db->transComplete();
        if ($this->db->transStatus() && $old) {
            if ($old['created_by'] && (int) $old['created_by'] !== (int) uid()) {
                Notifier::user((int) $old['created_by'], 'prof', 'n.prof_merged', ['name' => $old['name_fr'], 'to' => $target['name_fr'] ?? ''], 'n.prof_merged_b', '/pro-area', true);
            }
            $this->audit('op.prof_merge', $old['name_fr'] . ' → ' . ($target['name_fr'] ?? ''));
        }
        return redirect()->to('/admin/professions')->with('success', t('admin.done'));
    }

    public function professionDelete(int $id)
    {
        if ($this->db->table('profiles')->where('profession_id', $id)->countAllResults() === 0) { $this->db->table('professions')->where('id', $id)->delete(); $this->audit('op.prof_del'); }
        return redirect()->to('/admin/professions')->with('success', t('admin.done'));
    }

    /* ---------------- Catégories de métiers ---------------- */
    public function categories()
    {
        $rows = $this->db->query('SELECT c.*,(SELECT COUNT(*) FROM professions p WHERE p.category_id=c.id) AS n FROM categories c ORDER BY c.sort,c.id')->getResultArray();
        return view('admin/categories', compact('rows'));
    }

    /** Noms (4 langues, repli sur le français) + icône + ordre d'une catégorie ; [] si invalide. */
    private function catInput(): array
    {
        $in = $this->request->getPost();
        $fr = mb_substr(trim((string) ($in['name_fr'] ?? '')), 0, 90);
        if ($fr === '') { return []; }
        $o = [];
        foreach (['fr', 'en', 'pt', 'es', 'ar', 'mg'] as $l) { $v = mb_substr(trim((string) ($in['name_' . $l] ?? '')), 0, 90); $o['name_' . $l] = $v !== '' ? $v : $fr; }
        $icon = mb_substr(trim((string) ($in['icon'] ?? '')), 0, 8);
        $o['icon'] = $icon !== '' ? $icon : '🛠️';
        $o['sort'] = max(0, min(9999, (int) ($in['sort'] ?? 0)));
        return $o;
    }

    public function categoryCreate()
    {
        $n = $this->catInput();
        if (! $n) { return $this->fail('val.generic'); }
        if (! $this->request->getPost('sort')) { $n['sort'] = 1 + (int) $this->db->query('SELECT COALESCE(MAX(sort),0) m FROM categories WHERE slug<>\'autres\'')->getRow()->m; }
        $this->db->table('categories')->insert($n + ['slug' => 'c-' . bin2hex(random_bytes(5))]);
        $this->audit('op.cat_add', $n['name_fr']);
        return redirect()->to('/admin/categories')->with('success', t('admin.done'));
    }

    public function categorySave(int $id)
    {
        $n = $this->catInput();
        if (! $n) { return $this->fail('val.generic'); }
        $this->db->table('categories')->where('id', $id)->update($n);
        $this->audit('op.cat_save', $n['name_fr']);
        return redirect()->to('/admin/categories')->with('success', t('admin.done'));
    }

    /** Suppression refusée tant que la catégorie contient des métiers (ils seraient supprimés en cascade). */
    public function categoryDelete(int $id)
    {
        if ($this->db->table('professions')->where('category_id', $id)->countAllResults() === 0) { $this->db->table('categories')->where('id', $id)->delete(); $this->audit('op.cat_del'); }
        return redirect()->to('/admin/categories')->with('success', t('admin.done'));
    }

    /* ---------------- Édition / suppression d'un utilisateur ---------------- */
    public function userEdit(int $id)
    {
        $u = $this->db->table('users')->where('id', $id)->get()->getRowArray();
        if (! $u) { throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(); }
        $p = $this->db->table('profiles')->where('user_id', $id)->get()->getRowArray();
        $profPending = $p ? $this->db->table('professions')->select('id,name_' . cur_lang() . ' AS name')->where(['id' => $p['profession_id'], 'status' => 'pending'])->get()->getRowArray() : null;
        $plans = $this->db->table('plans')->orderBy('sort')->get()->getResultArray();
        $subs = $this->db->query('SELECT s.*,pl.name AS plan,pl.cities_limit,(SELECT COUNT(*) FROM subscription_cities sc WHERE sc.subscription_id=s.id) AS ncities FROM subscriptions s JOIN plans pl ON pl.id=s.plan_id WHERE s.user_id=? ORDER BY s.id DESC LIMIT 10', [$id])->getResultArray();
        $pay = $this->db->query('SELECT y.*,pl.name AS plan FROM payments y JOIN plans pl ON pl.id=y.plan_id WHERE y.user_id=? ORDER BY y.id DESC LIMIT 10', [$id])->getResultArray();
        return view('admin/user_edit', $this->refData() + compact('u', 'p', 'profPending', 'plans', 'subs', 'pay'));
    }

    public function userSave(int $id)
    {
        $u = $this->db->table('users')->where('id', $id)->get()->getRowArray();
        if (! $u) { throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(); }
        $in = $this->request->getPost();
        $first = mb_substr(trim((string) ($in['first_name'] ?? '')), 0, 80);
        $last = mb_substr(trim((string) ($in['last_name'] ?? '')), 0, 80);
        if (mb_strlen($first) < 2 || mb_strlen($last) < 2) { return $this->fail('val.name'); }
        $city = $this->db->table('cities')->where('id', (int) ($in['city_id'] ?? 0))->get()->getRowArray();
        if (! $city) { return $this->fail('val.place'); }
        $country = $this->db->table('countries')->where('id', $city['country_id'])->get()->getRowArray();
        $phone = null;
        if (trim((string) ($in['phone'] ?? '')) !== '') {
            $phone = normalize_phone((string) $in['phone'], (string) $country['dial']);
            if ($phone === '') { return redirect()->back()->withInput()->with('error', phone_msg((string) $in['phone'], (string) $country['dial'])); }
            if ($this->db->table('users')->where('phone', $phone)->where('id !=', $id)->countAllResults()) { return $this->fail('val.exists'); }
        }
        $email = strtolower(trim((string) ($in['email'] ?? '')));
        if ($email !== '') {
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) { return $this->fail('val.email'); }
            if ($this->db->table('users')->where('email', $email)->where('id !=', $id)->countAllResults()) { return $this->fail('val.exists'); }
        }
        if ($phone === null && $email === '') { return $this->fail('val.generic'); }
        $upd = ['first_name' => $first, 'last_name' => $last, 'phone' => $phone, 'email' => $email !== '' ? $email : null,
            'country_id' => $country['id'], 'city_id' => $city['id'], 'updated_at' => date('Y-m-d H:i:s')];
        $lang = (string) ($in['lang'] ?? '');
        if (in_array($lang, self::LANGS, true)) { $upd['lang'] = $lang; }
        $pw = (string) ($in['new_password'] ?? '');
        if ($pw !== '') {
            if (strlen($pw) < 8) { return $this->fail('val.password'); }
            $upd['password_hash'] = password_hash($pw, PASSWORD_DEFAULT);
        }
        $self = $id === uid();
        $hasProfile = (bool) $this->db->table('profiles')->where('user_id', $id)->countAllResults();
        if (! $self && ! $hasProfile && in_array($in['role'] ?? '', ['client', 'agent', 'admin'], true)) { $upd['role'] = $in['role']; }
        if (! $self && in_array($in['status'] ?? '', ['active', 'blocked'], true)) { $upd['status'] = $in['status']; }
        $this->db->transStart();
        $this->db->table('users')->where('id', $id)->update($upd);
        if ($hasProfile) {
            $pu = ['country_id' => $country['id'], 'city_id' => $city['id'], 'headline' => mb_substr(trim((string) ($in['headline'] ?? '')), 0, 160),
                'bio' => mb_substr(trim((string) ($in['bio'] ?? '')), 0, 2000), 'years_exp' => max(0, min(60, (int) ($in['years_exp'] ?? 0))),
                'visible' => ! empty($in['visible']) ? 1 : 0, 'verified' => ! empty($in['verified']) ? 1 : 0, 'updated_at' => date('Y-m-d H:i:s')];
            $pid = (int) ($in['profession_id'] ?? 0);
            if ($pid && $this->db->table('professions')->where('id', $pid)->countAllResults()) { $pu['profession_id'] = $pid; }
            $this->db->table('profiles')->where('user_id', $id)->update($pu);
        }
        $this->db->transComplete();
        if ($self) { session()->set('name', $first . ' ' . $last); }
        if (! $self && $this->db->transStatus()) {
            $changed = isset($upd['status']) && $upd['status'] !== $u['status'];
            if ($changed) {
                $ok = $upd['status'] === 'active';
                Notifier::user($id, 'security', $ok ? 'n.account_unblocked' : 'n.account_blocked', [], $ok ? 'n.account_unblocked_b' : 'n.account_blocked_b', '/notifications', true);
                Notifier::admins('security', $ok ? 'a.user_unblocked' : 'a.user_blocked', ['name' => $first . ' ' . $last], 'a.by', '/admin/users/' . $id, (int) uid());
            } else {
                Notifier::user($id, 'account', 'n.account_edited', [], 'n.account_edited_b', '/notifications', true);
                Notifier::admins('account', 'a.user_edited', ['name' => $first . ' ' . $last, 'admin' => Notifier::name((int) uid())], 'a.by', '/admin/users/' . $id, (int) uid());
            }
        }
        return redirect()->to('/admin/users/' . $id)->with('success', t('admin.done'));
    }

    public function userDelete(int $id)
    {
        if ($id === uid()) { return $this->fail('admin.cannot_self'); }
        $u = $this->db->table('users')->where('id', $id)->get()->getRowArray();
        if (! $u) { return redirect()->to('/admin/users'); }
        if ($u['role'] === 'admin' && $this->db->table('users')->where(['role' => 'admin', 'status' => 'active'])->countAllResults() < 2) { return $this->fail('admin.last_admin'); }
        // Fichiers (avatar, réalisations) à supprimer avec le compte
        $files = array_column($this->db->query('SELECT m.path FROM profile_media m JOIN profiles p ON p.id=m.profile_id WHERE p.user_id=?', [$id])->getResultArray(), 'path');
        if (! empty($u['avatar'])) { $files[] = $u['avatar']; }
        $this->db->transStart();
        $this->db->table('users')->where('id', $id)->delete(); // profils, abonnements, paiements, messages, avis… : suppression en cascade
        $this->db->query('UPDATE users SET created_by=NULL WHERE created_by=?', [$id]);
        $this->db->transComplete();
        if ($this->db->transStatus()) {
            foreach ($files as $f) { \App\Libraries\Uploader::delete($f); }
            Notifier::admins('security', 'a.user_deleted', ['name' => trim($u['first_name'] . ' ' . $u['last_name']), 'admin' => Notifier::name((int) uid())], 'a.by', '/admin/users', (int) uid());
        }
        return redirect()->to('/admin/users')->with('success', t('admin.done'));
    }

    public function userPlan(int $id)
    {
        $u = $this->db->table('users')->where('id', $id)->get()->getRowArray();
        if (! $u || $u['role'] !== 'pro') { return $this->fail('val.generic'); }
        $in = $this->request->getPost();
        $daysRaw = trim((string) ($in['days'] ?? ''));
        $days = $daysRaw === '' ? null : max(1, min(3660, (int) $daysRaw));
        if (! \App\Libraries\Subs::changePlan($id, (int) ($in['plan_id'] ?? 0), $days, ! empty($in['country_wide']))) { return $this->fail('val.generic'); }
        return redirect()->to('/admin/users/' . $id)->with('success', t('admin.done'));
    }

    /** Crée un profil pour les comptes « pro » qui n'en ont pas (données importées ou inscription interrompue) : ils réapparaissent dans la liste. */
    public function repairPros()
    {
        $fb = \App\Libraries\Professions::fallbackCategory();
        $prof = $this->db->table('professions')->where('slug', 'a-preciser')->get()->getRowArray();
        if (! $prof) {
            $this->db->table('professions')->insert(['category_id' => $fb['id'], 'slug' => 'a-preciser', 'status' => 'active', 'name_fr' => 'Métier à préciser', 'name_en' => 'Trade to be specified', 'name_pt' => 'Ofício a especificar', 'name_es' => 'Oficio por especificar', 'name_mg' => 'Asa mbola hofaritana']);
            $prof = ['id' => (int) $this->db->insertID()];
        }
        $now = date('Y-m-d H:i:s');
        $rows = $this->db->query("SELECT u.id,u.country_id,u.city_id FROM users u LEFT JOIN profiles p ON p.user_id=u.id WHERE u.role='pro' AND p.id IS NULL AND u.country_id IS NOT NULL AND u.city_id IS NOT NULL")->getResultArray();
        foreach ($rows as $r) {
            $this->db->table('profiles')->insert(['user_id' => $r['id'], 'profession_id' => $prof['id'], 'country_id' => $r['country_id'], 'city_id' => $r['city_id'], 'created_at' => $now]);
        }
        if ($rows) { $this->audit('op.repair', (string) count($rows)); }
        return redirect()->to('/admin')->with('success', t('admin.done') . ' (' . count($rows) . ')');
    }

    /** Marque un compte comme vérifié (quand la personne ne reçoit pas son code). */
    public function userVerifyAccount(int $id)
    {
        $this->db->table('users')->where('id', $id)->update(['verified_at' => date('Y-m-d H:i:s')]);
        return redirect()->to('/admin/users/' . $id)->with('success', t('admin.done'));
    }

    /* ---------------- Demandes hors zone (clients qui cherchent un pro dans une ville non couverte par son offre) ---------------- */
    /** Signalements reçus (problèmes, faux comptes professionnels). */
    public function reports()
    {
        $f = (string) $this->request->getGet('status');
        $f = in_array($f, ['new', 'progress', 'resolved'], true) ? $f : '';
        $rows = $this->db->query(
            "SELECT r.*,tu.status AS tstatus,tu.id AS tuid,CONCAT(tu.first_name,' ',tu.last_name) AS tname
             FROM reports r LEFT JOIN users tu ON tu.id=r.target_user_id" . ($f !== '' ? ' WHERE r.status=?' : '') . " ORDER BY FIELD(r.status,'new','progress','resolved'),r.id DESC LIMIT 200",
            $f !== '' ? [$f] : []
        )->getResultArray();
        return view('admin/reports', ['rows' => $rows, 'filter' => $f]);
    }

    public function reportUpdate(int $id)
    {
        $r = $this->db->table('reports')->where('id', $id)->get()->getRowArray();
        if (! $r) { return redirect()->to('/admin/reports')->with('error', t('val.generic')); }
        $st = (string) $this->request->getPost('status');
        $st = in_array($st, ['new', 'progress', 'resolved'], true) ? $st : $r['status'];
        $this->db->table('reports')->where('id', $id)->update([
            'status' => $st, 'admin_note' => mb_substr(trim((string) $this->request->getPost('admin_note')), 0, 500) ?: null,
            'handled_by' => uid(), 'updated_at' => date('Y-m-d H:i:s'),
        ]);
        if ($st === 'resolved' && $r['status'] !== 'resolved' && $r['reporter_id']) {
            Notifier::user((int) $r['reporter_id'], 'report', 'n.report_done', [], 'n.report_done_b', null, false);
        }
        return redirect()->to('/admin/reports')->with('success', t('admin.done'));
    }

    public function leads()
    {
        $rows = $this->db->query(
            "SELECT l.*,c.name AS city,CONCAT(cu.first_name,' ',cu.last_name) AS client,COALESCE(cu.phone,cu.guest_contact) AS client_phone,cu.is_guest,
                    p.id AS pid,pu.id AS pro_uid,CONCAT(pu.first_name,' ',pu.last_name) AS pro,pu.phone AS pro_phone
             FROM leads l JOIN profiles p ON p.id=l.profile_id JOIN users pu ON pu.id=p.user_id JOIN users cu ON cu.id=l.client_id JOIN cities c ON c.id=l.city_id
             WHERE l.locked=1 AND l.converted_at IS NULL ORDER BY l.id DESC LIMIT 200"
        )->getResultArray();
        return view('admin/leads', compact('rows'));
    }

    public function leadNotify(int $id)
    {
        $ok = \App\Libraries\Leads::notifyPro($id, true);
        return redirect()->to('/admin/leads')->with($ok ? 'success' : 'error', $ok ? t('admin.lead_notified') : t('val.generic'));
    }

    public function leadClose(int $id)
    {
        $this->db->table('leads')->where('id', $id)->update(['converted_at' => date('Y-m-d H:i:s')]);
        return redirect()->to('/admin/leads')->with('success', t('admin.done'));
    }
}
