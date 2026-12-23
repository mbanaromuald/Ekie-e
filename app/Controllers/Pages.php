<?php

namespace App\Controllers;

use App\Libraries\Assistant;
use App\Libraries\Mailer;

class Pages extends BaseController
{
    public function terms()
    {
        return view('pages/terms');
    }

    public function contract()
    {
        return view('pages/contract');
    }

    /** Journalise le consentement (règles et conditions + cookies) — preuve côté serveur. */
    public function consent()
    {
        if (! $this->request->getPost('terms')) {
            return $this->json(['error' => 'terms'], 422);
        }
        $prefs = $this->request->getPost('prefs') ? 1 : 0;
        $this->db->table('consents')->insert([
            'user_id' => uid() ?: null, 'ip' => client_ip(), 'version' => 'v1', 'prefs' => $prefs,
            'user_agent' => mb_substr((string) $this->request->getUserAgent(), 0, 190), 'created_at' => date('Y-m-d H:i:s'),
        ]);
        return $this->json(['ok' => true, 'prefs' => $prefs]);
    }

    public function newsletter()
    {
        $ajax = $this->request->isAJAX();
        $reply = function (bool $ok, string $key) use ($ajax) {
            if ($ajax) { return $this->json(['ok' => $ok, 'message' => t($key)], $ok ? 200 : 422); }
            return redirect()->back()->with($ok ? 'success' : 'error', t($key));
        };
        if ((string) $this->request->getPost('website') !== '') { return $reply(true, 'news.thanks'); }
        $email = mb_strtolower(trim((string) $this->request->getPost('email')));
        if ($email === '' || mb_strlen($email) > 150 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) { return $reply(false, 'news.invalid'); }
        $ip = client_ip();
        if ((int) $this->db->query('SELECT COUNT(*) c FROM newsletter_subscribers WHERE ip=? AND created_at>?', [$ip, date('Y-m-d H:i:s', time() - 3600)])->getRow()->c >= 5) { return $reply(false, 'news.wait'); }
        $row = $this->db->table('newsletter_subscribers')->where('email', $email)->get()->getRowArray();
        $now = date('Y-m-d H:i:s');
        if ($row && ! $row['unsubscribed_at']) { return $reply(true, 'news.already'); }
        if ($row) {
            $this->db->table('newsletter_subscribers')->where('id', $row['id'])->update(['unsubscribed_at' => null, 'lang' => cur_lang(), 'ip' => $ip]);
            $token = $row['token'];
        } else {
            $token = bin2hex(random_bytes(16));
            $this->db->table('newsletter_subscribers')->insert(['email' => $email, 'lang' => cur_lang(), 'token' => $token, 'ip' => $ip, 'created_at' => $now]);
        }
        $unsub = base_url('newsletter/unsubscribe/' . $token);
        Mailer::send($email, t('news.welcome_subject'), Mailer::render(t('news.welcome_subject'), t('news.welcome_body'), t('news.welcome_btn'), base_url('search'), $unsub), $unsub);
        return $reply(true, 'news.thanks');
    }

    public function unsubscribe(string $token)
    {
        $ok = false;
        if (preg_match('/^[a-f0-9]{32}$/', $token)) {
            $this->db->table('newsletter_subscribers')->where('token', $token)->update(['unsubscribed_at' => date('Y-m-d H:i:s')]);
            $ok = $this->db->affectedRows() > 0 || $this->db->table('newsletter_subscribers')->where('token', $token)->countAllResults() > 0;
        }
        return view('pages/unsubscribed', ['ok' => $ok]);
    }

    /** Formulaire « Contacter l'administrateur » : signaler un problème ou un faux compte professionnel (ouvert aux visiteurs sans compte). */
    public function report()
    {
        $target = null;
        if ($pid = (int) $this->request->getGet('pro')) {
            $target = $this->db->query('SELECT p.id,u.first_name,u.last_name FROM profiles p JOIN users u ON u.id=p.user_id WHERE p.id=?', [$pid])->getRowArray();
        }
        $kind = $this->request->getGet('kind') === 'problem' ? 'problem' : ($target || $this->request->getGet('kind') === 'fake_pro' ? 'fake_pro' : 'problem');
        return view('pages/report', ['target' => $target, 'kind' => $kind, 'me' => $this->currentUser()]);
    }

    public function sendReport()
    {
        $in = $this->request->getPost();
        if (trim((string) ($in['website'] ?? '')) !== '') { return redirect()->to('/'); } // champ piège anti-robots
        $kind = ($in['kind'] ?? '') === 'fake_pro' ? 'fake_pro' : 'problem';
        $message = trim((string) ($in['message'] ?? ''));
        if (mb_strlen($message) < 10 || mb_strlen($message) > 2000) { return $this->fail('report.err_message'); }
        $now = date('Y-m-d H:i:s');
        $ip = client_ip();
        $me = $this->currentUser();
        if ($me) {
            $name = trim($me['first_name'] . ' ' . $me['last_name']);
            $contact = (string) ($me['email'] ?: ($me['phone'] ? '+' . $me['phone'] : ($me['guest_contact'] ? '+' . $me['guest_contact'] : '')));
        } else {
            $name = trim((string) preg_replace('/\s+/u', ' ', (string) ($in['name'] ?? '')));
            $contact = trim((string) ($in['contact'] ?? ''));
            if (mb_strlen($name) < 2 || mb_strlen($name) > 160) { return $this->fail('report.err_name'); }
            if (mb_strlen($contact) < 5 || mb_strlen($contact) > 160 || (! filter_var($contact, FILTER_VALIDATE_EMAIL) && ! preg_match('/^\+?[0-9 .\-()]{6,25}$/', $contact))) { return $this->fail('report.err_contact'); }
        }
        if ((int) $this->db->query("SELECT COUNT(*) c FROM login_attempts WHERE ip=? AND identifier LIKE 'report:%' AND created_at>?", [$ip, date('Y-m-d H:i:s', time() - 3600)])->getRow()->c >= 5) { return $this->fail('auth.too_many'); }
        $pid = null; $tuid = null; $label = trim((string) preg_replace('/\s+/u', ' ', (string) ($in['target_label'] ?? '')));
        if ($tp = (int) ($in['profile_id'] ?? 0)) {
            $row = $this->db->query('SELECT p.id,p.user_id,u.first_name,u.last_name FROM profiles p JOIN users u ON u.id=p.user_id WHERE p.id=?', [$tp])->getRowArray();
            if ($row) { $pid = (int) $row['id']; $tuid = (int) $row['user_id']; $label = trim($row['first_name'] . ' ' . $row['last_name']); }
        }
        if ($kind === 'fake_pro' && $pid === null && mb_strlen($label) < 3) { return $this->fail('report.err_target'); }
        $this->db->table('login_attempts')->insert(['ip' => $ip, 'identifier' => 'report:' . $ip, 'created_at' => $now]);
        $this->db->table('reports')->insert([
            'kind' => $kind, 'reporter_id' => $me ? (int) $me['id'] : null, 'reporter_name' => mb_substr($name, 0, 160), 'reporter_contact' => mb_substr($contact, 0, 160),
            'target_profile_id' => $pid, 'target_user_id' => $tuid, 'target_label' => mb_substr($label, 0, 190), 'message' => $message,
            'status' => 'new', 'lang' => cur_lang(), 'ip' => $ip, 'created_at' => $now,
        ]);
        \App\Libraries\Notifier::admins('report', 'a.report_new', ['name' => $name, 'kind_k' => 'report.kind_' . $kind, 'target' => $label !== '' ? ' · ' . $label : ''], 'a.report_new_b', '/admin/reports');
        if ($me) { \App\Libraries\Notifier::user((int) $me['id'], 'report', 'n.report_sent', [], 'n.report_sent_b', null, false, true); }
        return redirect()->to($pid ? '/pro/' . $pid : '/')->with('success', t('report.sent'));
    }

    /** Assistant automatique : GET /api/assistant?q=… (sans q : message d'accueil). */
    public function assistant()
    {
        $q = trim((string) $this->request->getGet('q'));
        if ($q === '') {
            return $this->response->setHeader('Cache-Control', 'no-store')->setJSON(Assistant::welcome());
        }
        // Historique court envoyé par le navigateur (contexte de conversation pour l'IA)
        $history = [];
        $h = json_decode((string) $this->request->getGet('h'), true);
        foreach (is_array($h) ? array_slice($h, -8) : [] as $m) {
            if (is_array($m) && isset($m['r'], $m['t']) && is_string($m['t'])) {
                $history[] = ['role' => $m['r'] === 'me' ? 'user' : 'assistant', 'content' => mb_substr($m['t'], 0, 400)];
            }
        }
        // shortcut: limite par session (30 questions / 10 min) pour protéger le quota de l'API ; passer à une limite par IP si abus constatés
        $now = time();
        $hits = array_values(array_filter((array) session('ai_hits'), static fn ($t) => $t > $now - 600));
        $hits[] = $now;
        session()->set('ai_hits', $hits);
        $reply = count($hits) > 30 ? Assistant::reply($q, [], false) : Assistant::reply($q, $history);
        return $this->response->setHeader('Cache-Control', 'no-store')->setJSON($reply);
    }
}
