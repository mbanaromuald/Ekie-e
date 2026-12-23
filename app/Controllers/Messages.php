<?php

namespace App\Controllers;

use App\Libraries\Leads;
use App\Libraries\Notifier;
use App\Libraries\Subs;

class Messages extends BaseController
{
    private function staff(): bool
    {
        return in_array(urole(), ['agent', 'admin'], true);
    }

    private function conv(int $id): ?array
    {
        $c = $this->db->table('conversations')->where('id', $id)->get()->getRowArray();
        if (! $c) { return null; }
        $ok = (int) $c['owner_id'] === uid() || (int) $c['pro_user_id'] === uid() || ($c['type'] === 'team' && $this->staff());
        return $ok ? $c : null;
    }

    public function index()
    {
        $me = uid();
        $rows = $this->db->query(
            "SELECT c.id,c.type,c.owner_id,c.last_message_at,o.first_name,o.last_name,o.avatar,o.id AS oid,
              (SELECT body FROM messages m WHERE m.conversation_id=c.id ORDER BY m.id DESC LIMIT 1) AS last_body,
              (SELECT COUNT(*) FROM messages m WHERE m.conversation_id=c.id AND m.read_at IS NULL AND m.sender_id<>?) AS unread
             FROM conversations c LEFT JOIN users o ON o.id=IF(c.owner_id=?,c.pro_user_id,c.owner_id)
             WHERE c.owner_id=? OR c.pro_user_id=?" . ($this->staff() ? " OR c.type='team'" : '') . ' ORDER BY c.last_message_at DESC LIMIT 100',
            [$me, $me, $me, $me]
        )->getResultArray();
        return view('messages/index', compact('rows'));
    }

    public function team()
    {
        if ($this->staff()) { return redirect()->to('/messages'); }
        $c = $this->db->table('conversations')->where(['type' => 'team', 'owner_id' => uid()])->get()->getRowArray();
        if (! $c) {
            $now = date('Y-m-d H:i:s');
            $this->db->table('conversations')->insert(['type' => 'team', 'owner_id' => uid(), 'agreement' => 'waiver', 'last_message_at' => $now, 'created_at' => $now]);
            $c = ['id' => $this->db->insertID()];
        }
        return redirect()->to('/messages/' . $c['id']);
    }

    /** Administrateur / agent : ouvre (ou retrouve) la conversation « équipe Ekié-e » avec un professionnel pour lui écrire. */
    public function withUser(int $userId)
    {
        if (! $this->staff()) { return redirect()->to('/messages'); }
        $u = $this->db->table('users')->select('id,role')->where('id', $userId)->get()->getRowArray();
        if (! $u || $u['role'] !== 'pro') { return $this->fail('val.generic', '/messages'); }
        $c = $this->db->table('conversations')->where(['type' => 'team', 'owner_id' => $userId])->get()->getRowArray();
        if ($c) {
            $cid = (int) $c['id'];
        } else {
            $now = date('Y-m-d H:i:s');
            $this->db->table('conversations')->insert(['type' => 'team', 'owner_id' => $userId, 'agreement' => 'waiver', 'last_message_at' => $now, 'created_at' => $now]);
            $cid = (int) $this->db->insertID();
        }
        return redirect()->to('/messages/' . $cid);
    }

    /**
     * Contacter un professionnel — sans compte : la personne indique son nom complet (valant signature de la clause), son téléphone,
     * la ville du besoin et son message. Elle reçoit en coulisses une identité « invité » ; un pro ou un ancien client connecté utilise son compte.
     */
    public function contact(int $profileId)
    {
        $hadUid = (bool) uid();
        $this->db->transBegin(); // tout ou rien : jamais d'identité invité ou de demande à moitié créée
        try {
            $res = $this->doContact($profileId);
            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Erreur SQL : ' . json_encode($this->db->error()));
            }
            $this->db->transCommit();
            return $res;
        } catch (\CodeIgniter\Exceptions\PageNotFoundException $e) {
            $this->db->transRollback();
            throw $e;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            // La cause exacte reste dans writable/logs ; la personne voit un message clair et peut réessayer, jamais une page blanche.
            log_message('critical', 'Contact professionnel #' . $profileId . ' : ' . get_class($e) . ' — ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')');
            if (! $hadUid) {
                session()->remove(['user_id', 'role', 'name', 'guest']);
                $this->response->deleteCookie(\App\Libraries\Guests::COOKIE);
            }
            // Diagnostic temporaire : avec app.debugContact = true dans .env, la cause technique s'affiche à la suite du message.
            $detail = filter_var(env('app.debugContact', false), FILTER_VALIDATE_BOOLEAN) ? ' [' . mb_substr(basename(get_class($e)) . ' : ' . $e->getMessage(), 0, 300) . ']' : '';
            return redirect()->to('/pro/' . $profileId)->withInput()->with('error', t('msg.contact_error') . $detail);
        }
    }

    private function doContact(int $profileId)
    {
        $pf = $this->db->query("SELECT p.id,p.user_id,p.country_id,u.first_name,u.last_name,u.sms_only FROM profiles p JOIN users u ON u.id=p.user_id WHERE p.id=? AND p.visible=1 AND u.status='active'", [$profileId])->getRowArray();
        if (! $pf) { throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(); }
        $back = '/pro/' . $profileId;
        if ((int) $pf['user_id'] === uid() || $this->staff()) { return $this->fail('msg.cannot_self', $back); }
        $in = $this->request->getPost();
        if (trim((string) ($in['website'] ?? '')) !== '') { return redirect()->to($back); } // champ piège anti-robots
        $city = $this->db->table('cities')->where('id', (int) ($in['city_id'] ?? 0))->get()->getRowArray();
        if (! $city) { return $this->fail('val.place', $back); }
        $agreement = ($in['agreement'] ?? '') === 'contract' ? 'contract' : 'waiver';
        $name = trim((string) preg_replace('/\s+/u', ' ', (string) ($in['signed_name'] ?? '')));
        $message = trim((string) ($in['message'] ?? ''));
        // Clause de non-responsabilité : case cochée + nom complet (prénom et nom) écrit en toutes lettres
        if (empty($in['accept']) || mb_strlen($name) < 5 || count(explode(' ', $name)) < 2) { return $this->fail('msg.sign_required', $back); }
        if (mb_strlen($message) < 3 || mb_strlen($message) > 2000) { return $this->fail('msg.message_required', $back); }
        $now = date('Y-m-d H:i:s');
        if (! uid()) {
            $ip = client_ip();
            if ((int) $this->db->query("SELECT COUNT(*) c FROM login_attempts WHERE ip=? AND identifier LIKE 'contact:%' AND created_at>?", [$ip, date('Y-m-d H:i:s', time() - 3600)])->getRow()->c >= 8) { return $this->fail('auth.too_many', $back); }
            $country = $this->db->table('countries')->where('id', (int) ($in['country_id'] ?? $pf['country_id']))->get()->getRowArray() ?: $this->db->table('countries')->where('id', $pf['country_id'])->get()->getRowArray();
            $phone = normalize_phone((string) ($in['phone'] ?? ''), (string) $country['dial']);
            if ($phone === '') { return redirect()->to($back)->withInput()->with('error', phone_msg((string) ($in['phone'] ?? ''), (string) $country['dial'])); }
            $this->db->table('login_attempts')->insert(['ip' => $ip, 'identifier' => 'contact:' . $ip, 'created_at' => $now]);
            $me = \App\Libraries\Guests::create($name, $phone, (int) $country['id'], (int) $city['id'], cur_lang());
            session()->regenerate(true);
            \App\Libraries\Guests::login($me);
            $this->response->setCookie(\App\Libraries\Guests::cookie($me));
        } else {
            $me = $this->db->table('users')->where('id', uid())->get()->getRowArray();
        }
        $reach = Subs::covers((int) $pf['user_id'], (int) $city['id']);
        $this->db->table('leads')->insert([
            'profile_id' => $profileId, 'client_id' => $me['id'], 'city_id' => $city['id'], 'locked' => $reach ? 0 : 1, 'created_at' => $now,
            'message' => $message, 'agreement' => $agreement, 'signed_name' => mb_substr($name, 0, 160), 'signed_at' => $now,
        ]);
        $leadId = (int) $this->db->insertID();
        $who = $me['first_name'] . ' ' . mb_substr($me['last_name'], 0, 1) . '.';
        if (! $reach) {
            // Hors zone : le pro reste visible de tous ; la demande est gardée et il est invité à prendre l'offre qui couvre cette ville.
            $dup = (int) $this->db->query('SELECT COUNT(*) c FROM leads WHERE profile_id=? AND client_id=? AND created_at>?', [$profileId, $me['id'], date('Y-m-d H:i:s', time() - 86400)])->getRow()->c;
            if ($dup <= 1) { Leads::notifyPro($leadId); }
            Notifier::admins('lead', 'a.lead_locked', ['client' => $who, 'pro' => Notifier::name((int) $pf['user_id']), 'city' => $city['name']], 'a.lead_locked_b', '/admin/leads');
            return redirect()->to($back)->with('info', t('msg.locked'))->withCookies();
        }
        $cid = Leads::open((int) $pf['user_id'], (int) $me['id'], $city, $agreement, $name, $message, $who);
        $this->db->table('leads')->where('id', $leadId)->update(['converted_at' => $now, 'conversation_id' => $cid]);
        return redirect()->to('/messages/' . $cid)->with('success', t('msg.sent_ok'))->withCookies();
    }

    public function show(int $id)
    {
        $c = $this->conv($id);
        if (! $c) { throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(); }
        $this->db->query('UPDATE messages SET read_at=NOW() WHERE conversation_id=? AND sender_id<>? AND read_at IS NULL', [$id, uid()]);
        $msgs = $this->db->query('SELECT id,sender_id,body,created_at FROM messages WHERE conversation_id=? ORDER BY id DESC LIMIT 200', [$id])->getResultArray();
        $msgs = array_reverse($msgs);
        $otherId = (int) $c['owner_id'] === uid() ? (int) $c['pro_user_id'] : (int) $c['owner_id'];
        $other = $otherId ? $this->db->table('users')->select('id,first_name,last_name,avatar,phone,role')->where('id', $otherId)->get()->getRowArray() : null;
        $profile = null; $reviewed = false; $canReview = false;
        if ($c['type'] === 'direct') {
            $profile = $this->db->table('profiles')->where('user_id', $c['pro_user_id'])->get()->getRowArray();
            $reviewed = $this->db->table('reviews')->where('conversation_id', $id)->countAllResults() > 0;
            $canReview = (int) $c['owner_id'] === uid() && ! $reviewed && $this->db->table('messages')->where(['conversation_id' => $id, 'sender_id' => $c['pro_user_id']])->countAllResults() > 0;
        }
        $guestLink = '';
        if (session('guest')) {
            $g = $this->db->table('users')->where('id', uid())->get()->getRowArray();
            $guestLink = $g ? \App\Libraries\Guests::link($g, '/messages/' . $id) : '';
        }
        return view('messages/show', compact('c', 'msgs', 'other', 'profile', 'reviewed', 'canReview', 'guestLink'));
    }

    public function send(int $id)
    {
        $c = $this->conv($id);
        if (! $c) { return $this->json(['error' => 'notfound'], 404); }
        $body = trim((string) $this->request->getPost('body'));
        if ($body === '' || mb_strlen($body) > 2000) { return $this->json(['error' => 'invalid'], 422); }
        if ($c['type'] === 'direct' && (int) $c['pro_user_id'] === uid() && ! $c['pro_signed_at']) {
            return $this->json(['error' => 'must_sign', 'message' => t('msg.must_sign')], 403);
        }
        $now = date('Y-m-d H:i:s');
        $this->db->table('messages')->insert(['conversation_id' => $id, 'sender_id' => uid(), 'body' => $body, 'created_at' => $now]);
        $mid = (int) $this->db->insertID();
        $this->db->table('conversations')->where('id', $id)->update(['last_message_at' => $now]);
        $to = (int) $c['owner_id'] === uid() ? (int) $c['pro_user_id'] : (int) $c['owner_id'];
        $unreadMine = $this->db->query('SELECT COUNT(*) c FROM messages WHERE conversation_id=? AND sender_id=? AND read_at IS NULL', [$id, uid()])->getRow()->c;
        if ($to && $unreadMine == 1) {
            Notifier::to($to, 'message', t('notif.new_msg', ['name' => session('name')]), mb_substr($body, 0, 80), '/messages/' . $id);
        }
        return $this->json(['id' => $mid, 'created_at' => $now]);
    }

    public function poll(int $id)
    {
        $c = $this->conv($id);
        if (! $c) { return $this->json(['error' => 'notfound'], 404); }
        $after = (int) $this->request->getGet('after');
        $rows = $this->db->query('SELECT m.id,m.sender_id,m.body,m.created_at,u.first_name FROM messages m JOIN users u ON u.id=m.sender_id WHERE m.conversation_id=? AND m.id>? ORDER BY m.id LIMIT 100', [$id, $after])->getResultArray();
        if ($rows) {
            $this->db->query('UPDATE messages SET read_at=NOW() WHERE conversation_id=? AND sender_id<>? AND read_at IS NULL', [$id, uid()]);
        }
        $out = array_map(static fn ($r) => ['id' => (int) $r['id'], 'mine' => (int) $r['sender_id'] === uid(), 'body' => $r['body'], 'time' => substr($r['created_at'], 11, 5), 'name' => $r['first_name']], $rows);
        return $this->json(['messages' => $out, 'signed' => (bool) $c['pro_signed_at']]);
    }

    public function sign(int $id)
    {
        $c = $this->conv($id);
        $name = trim((string) $this->request->getPost('signed_name'));
        if (! $c || $c['type'] !== 'direct' || (int) $c['pro_user_id'] !== uid()) { return redirect()->to('/messages'); }
        if (mb_strlen($name) < 3 || ! $this->request->getPost('accept')) { return $this->fail('msg.sign_required'); }
        $this->db->table('conversations')->where('id', $id)->update(['pro_signed_name' => mb_substr($name, 0, 160), 'pro_signed_at' => date('Y-m-d H:i:s')]);
        Notifier::user((int) $c['owner_id'], 'agreement', 'n.signed', ['name' => $name], null, '/messages/' . $id);
        Notifier::admins('agreement', 'a.signed', ['name' => $name], 'a.signed_b', '/admin');
        return redirect()->to('/messages/' . $id)->with('success', t('msg.signed'));
    }

    public function review(int $id)
    {
        $c = $this->conv($id);
        $rating = (int) $this->request->getPost('rating');
        if (! $c || $c['type'] !== 'direct' || (int) $c['owner_id'] !== uid() || $rating < 1 || $rating > 5) { return $this->fail('val.generic'); }
        $pf = $this->db->table('profiles')->where('user_id', $c['pro_user_id'])->get()->getRowArray();
        $replied = $this->db->table('messages')->where(['conversation_id' => $id, 'sender_id' => $c['pro_user_id']])->countAllResults();
        if (! $pf || ! $replied || $this->db->table('reviews')->where('conversation_id', $id)->countAllResults()) { return $this->fail('val.generic'); }
        $this->db->transStart();
        $this->db->table('reviews')->insert(['profile_id' => $pf['id'], 'client_id' => uid(), 'conversation_id' => $id, 'rating' => $rating, 'comment' => mb_substr(trim((string) $this->request->getPost('comment')), 0, 500), 'created_at' => date('Y-m-d H:i:s')]);
        $avg = $this->db->query('SELECT AVG(rating) a,COUNT(*) n FROM reviews WHERE profile_id=?', [$pf['id']])->getRowArray();
        $jobs = (int) $pf['jobs_done'] + ($rating >= 4 ? 1 : 0);
        $this->db->table('profiles')->where('id', $pf['id'])->update(['rating_avg' => round((float) $avg['a'], 2), 'reviews_count' => (int) $avg['n'], 'jobs_done' => $jobs, 'stars' => stars_for($jobs)]);
        $this->db->transComplete();
        Notifier::user((int) $c['pro_user_id'], 'review', 'n.review_new', ['rating' => $rating, 'name' => session('name')], 'n.review_new_b', '/pro-area');
        Notifier::admins('review', 'a.review_new', ['name' => Notifier::name((int) $c['pro_user_id']), 'rating' => $rating, 'client' => session('name')], 'a.review_new_b', '/admin/users/' . $c['pro_user_id']);
        return redirect()->to('/messages/' . $id)->with('success', t('msg.review_thanks'));
    }
}
