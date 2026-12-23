<?php

namespace App\Controllers;

use App\Libraries\Notifier;
use App\Libraries\Otp;
use App\Libraries\PasswordReset;
use App\Libraries\Professions;
use App\Libraries\Uploader;

class Auth extends BaseController
{
    public function login()
    {
        if (uid() && ! session('guest')) {
            return redirect()->to($this->home(urole()));
        }
        return view('auth/login');
    }

    private function home(string $role): string
    {
        return match ($role) { 'pro' => '/pro-area', 'admin' => '/admin', 'agent' => '/agent', default => '/' };
    }

    public function doLogin()
    {
        $ident = trim((string) $this->request->getPost('identifier'));
        $pass = (string) $this->request->getPost('password');
        $ip = client_ip();
        $this->db->table('login_attempts')->where('created_at <', date('Y-m-d H:i:s', time() - 86400))->delete();
        $recent = $this->db->query('SELECT COUNT(*) c FROM login_attempts WHERE ip=? AND created_at>?', [$ip, date('Y-m-d H:i:s', time() - 900)])->getRow()->c;
        if ($recent >= 8) {
            return $this->fail('auth.too_many');
        }
        $user = null;
        if ($ident !== '' && $pass !== '') {
            if (str_contains($ident, '@')) {
                $user = $this->db->table('users')->where('email', mb_strtolower($ident))->get()->getRowArray();
            } else {
                $d = preg_replace('/\D+/', '', $ident);
                if (strlen($d) >= 8) {
                    $rows = $this->db->query('SELECT * FROM users WHERE phone=? OR phone LIKE ? LIMIT 2', [$d, '%' . ltrim($d, '0')])->getResultArray();
                    foreach ($rows as $r) {
                        if ($r['phone'] === $d) { $user = $r; break; }
                    }
                    $user ??= count($rows) === 1 ? $rows[0] : null;
                }
            }
        }
        if (! $user || ! password_verify($pass, $user['password_hash'])) {
            $this->db->table('login_attempts')->insert(['ip' => $ip, 'identifier' => mb_substr($ident, 0, 150), 'created_at' => date('Y-m-d H:i:s')]);
            return $this->fail('auth.bad_credentials');
        }
        if ($user['status'] !== 'active') {
            return $this->fail('auth.blocked');
        }
        if (empty($user['verified_at']) && Otp::required(! empty($user['email']))) { // compte jamais vérifié : code d'abord
            session()->set('verify_uid', (int) $user['id']);
            return redirect()->to('/verify')->with('info', t('otp.verify_first'));
        }
        $this->startSession($user);
        $to = session('intended');
        session()->remove('intended');
        return redirect()->to($to ?: $this->home($user['role']));
    }

    private function startSession(array $u): void
    {
        session()->regenerate(true);
        session()->set(['user_id' => (int) $u['id'], 'role' => $u['role'], 'name' => $u['first_name'], 'lang' => $u['lang'], 'guest' => 0]);
        $this->db->table('users')->where('id', $u['id'])->update(['last_login' => date('Y-m-d H:i:s')]);
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT) && (string) $this->request->getPost('password') !== '') {
            $this->db->table('users')->where('id', $u['id'])->update(['password_hash' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT)]);
        }
    }

    public function register()
    {
        if (uid() && ! session('guest')) {
            return redirect()->to('/');
        }
        return view('auth/register', $this->refData() + ['worksPlan' => \App\Libraries\Subs::worksPlan(), 'role' => 'pro', 'verifyChannels' => Otp::channels(true)]);
    }

    public function doRegister()
    {
        $p = $this->request->getPost();
        $role = 'pro'; // plus de compte client : tout internaute peut contacter un pro sans s'inscrire
        $first = trim((string) ($p['first_name'] ?? ''));
        $last = trim((string) ($p['last_name'] ?? ''));
        $email = mb_strtolower(trim((string) ($p['email'] ?? '')));
        $pass = (string) ($p['password'] ?? '');
        $country = $this->db->table('countries')->where('id', (int) ($p['country_id'] ?? 0))->get()->getRowArray();
        $city = $this->db->table('cities')->where('id', (int) ($p['city_id'] ?? 0))->get()->getRowArray();
        if (mb_strlen($first) < 2 || mb_strlen($last) < 2 || mb_strlen($first) > 80 || mb_strlen($last) > 80) { return $this->fail('val.name'); }
        if (! $country || ! $city || (int) $city['country_id'] !== (int) $country['id']) { return $this->fail('val.place'); }
        $quartier = mb_substr(trim((string) ($p['quartier'] ?? '')), 0, 100);
        if (mb_strlen($quartier) < 2) { return $this->fail('val.quartier'); }
        $phone = normalize_phone((string) ($p['phone'] ?? ''), $country['dial']);
        if ($phone === '') { return redirect()->back()->withInput()->with('error', phone_msg((string) ($p['phone'] ?? ''), $country['dial'])); }
        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) { return $this->fail('val.email'); }
        if (strlen($pass) < 8) { return $this->fail('val.password'); }
        if ($pass !== (string) ($p['password2'] ?? '')) { return $this->fail('val.password_match'); }
        if (empty($p['terms'])) { return $this->fail('val.terms'); }
        if (($p['disclaimer'] ?? '') !== 'yes') { return $this->fail('val.disclaimer'); }
        $nat = strtoupper(trim((string) ($p['nationality'] ?? '')));
        if ($nat !== 'XX' && ! $this->db->table('countries')->where('iso', $nat)->countAllResults()) { return $this->fail('val.nationality'); }
        $files = [];
        if ($role === 'pro') {
            foreach ((array) $this->request->getFileMultiple('works') as $f) {
                if ($f && $f->getError() !== UPLOAD_ERR_NO_FILE) { $files[] = $f; }
            }
            if (count($files) < 1) { return $this->fail('val.works_required'); }
            if (count($files) > 5) { return $this->fail('val.works_count'); }
            foreach ($files as $f) {
                $c = Uploader::check($f);
                if (is_string($c)) { return $this->fail('val.' . $c); }
            }
        }
        // Un compte « client » existant avec les mêmes informations devient un compte pro (même mot de passe exigé) : une personne peut être les deux.
        $byPhone = $this->db->table('users')->where('phone', $phone)->get()->getRowArray();
        $byEmail = $email !== '' ? $this->db->table('users')->where('email', $email)->get()->getRowArray() : null;
        $upgrade = null;
        if ($byPhone || $byEmail) {
            $ex = $byPhone ?: $byEmail;
            if ($byPhone && $byEmail && (int) $byPhone['id'] !== (int) $byEmail['id']) { return $this->fail('val.exists'); }
            if ($ex['role'] !== 'client' || (int) $ex['is_guest'] === 1) { return $this->fail('val.exists'); }
            if (! password_verify($pass, $ex['password_hash'])) { return $this->fail('val.exists_client'); }
            if ($ex['status'] !== 'active') { return $this->fail('auth.blocked'); }
            $upgrade = $ex;
        }
        $channel = (string) ($p['verify_via'] ?? '');
        $needOtp = ! $upgrade && Otp::required($email !== '');
        if ($needOtp) {
            $avail = Otp::channels($email !== '');
            if ($channel === 'email' && $email === '') { return $this->fail('otp.need_email'); }
            if (! in_array($channel, $avail, true)) { $channel = $avail[0]; }
        }
        $prof = null;
        if ($role === 'pro') {
            $prof = Professions::resolve($p, $first . ' ' . $last);
            if (is_string($prof)) { return $this->fail($prof); }
        }
        $now = date('Y-m-d H:i:s');
        $this->db->transStart();
        if ($upgrade) {
            $id = (int) $upgrade['id'];
            $this->db->table('users')->where('id', $id)->update(['role' => 'pro', 'country_id' => $country['id'], 'city_id' => $city['id'], 'nationality' => $nat, 'disclaimer_at' => $now, 'updated_at' => $now]);
        } else {
            $this->db->table('users')->insert([
                'role' => $role, 'first_name' => $first, 'last_name' => $last, 'email' => $email ?: null, 'phone' => $phone,
                'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'country_id' => $country['id'], 'city_id' => $city['id'], 'nationality' => $nat, 'disclaimer_at' => date('Y-m-d H:i:s'),
                'lang' => cur_lang(), 'verified_at' => $needOtp ? null : $now, 'created_at' => $now,
            ]);
            $id = (int) $this->db->insertID();
        }
        if ($role === 'pro' && ! empty($prof['_new'])) { $this->db->table('professions')->where('id', $prof['id'])->update(['created_by' => $id]); }
        if ($role === 'pro') {
            $this->db->table('profiles')->insert([
                'user_id' => $id, 'profession_id' => $prof['id'], 'country_id' => $country['id'], 'city_id' => $city['id'], 'quartier' => $quartier,
                'headline' => mb_substr(trim((string) ($p['headline'] ?? '')), 0, 160), 'created_at' => $now,
            ]);
        }
        $this->db->transComplete();
        if (! $this->db->transStatus()) { return $this->fail('val.generic'); }
        if ($role === 'pro') {
            $pid = (int) $this->db->table('profiles')->select('id')->where('user_id', $id)->get()->getRow('id');
            foreach ($files as $f) {
                $r = Uploader::store($f, 'works', false, 8);
                if (is_array($r)) {
                    $this->db->table('profile_media')->insert(['profile_id' => $pid, 'type' => $r['type'], 'path' => $r['path'], 'caption' => '', 'created_at' => $now]);
                }
            }
        }
        $u = $this->db->table('users')->where('id', $id)->get()->getRowArray();
        Notifier::admins('user', 'a.new_user', ['name' => $first . ' ' . $last, 'role' => $upgrade ? 'client → pro' : $role, 'city' => $city['name']], 'a.new_user_b', '/admin/users/' . $id);
        if (! empty($prof['_new'])) { session()->set('reg_prof_new', $prof['name_fr']); }
        if ($needOtp) { // compte créé mais non activé : on envoie le code, la session démarre après validation
            session()->set('verify_uid', $id);
            $res = Otp::send($u, $channel, client_ip());
            return redirect()->to('/verify')->with($res === 'sent' ? 'info' : 'error', $res === 'sent' ? t('otp.sent', ['to' => Otp::mask($u, $channel)]) : t($res === 'failed' ? 'otp.send_failed' : 'otp.too_many'));
        }
        return $this->finishRegistration($u);
    }

    /** Démarre la session d'un compte pro tout juste créé / activé et le dirige vers son espace. */
    private function finishRegistration(array $u)
    {
        $this->startSession($u);
        $id = (int) $u['id'];
        Notifier::user($id, 'welcome', 'n.welcome', [], 'n.welcome_b', '/pro-area', false, true);
        $r = redirect()->to('/pro-area')->with('success', t('auth.welcome'));
        if ($name = session('reg_prof_new')) { session()->remove('reg_prof_new'); $r = $r->with('info', t('prof.pending_info', ['name' => $name])); }
        return $r;
    }

    /* ---------------- Vérification du compte (code SMS / WhatsApp / e-mail) ---------------- */
    private function pendingUser(): ?array
    {
        $id = (int) session('verify_uid');
        $u = $id ? $this->db->table('users')->where('id', $id)->get()->getRowArray() : null;
        return $u && $u['status'] === 'active' && empty($u['verified_at']) ? $u : null;
    }

    public function verifyForm()
    {
        $u = $this->pendingUser();
        if (! $u) { return redirect()->to('/login'); }
        $channels = Otp::channels(! empty($u['email']));
        if (! $channels) { // plus aucun canal disponible : on ne bloque personne
            $this->db->table('users')->where('id', $u['id'])->update(['verified_at' => date('Y-m-d H:i:s')]);
            $u['verified_at'] = date('Y-m-d H:i:s');
            session()->remove('verify_uid');
            return $this->finishRegistration($u);
        }
        $masks = []; foreach ($channels as $c) { $masks[$c] = Otp::mask($u, $c); }
        return view('auth/verify', ['channels' => $channels, 'masks' => $masks]);
    }

    public function verifyCode()
    {
        $u = $this->pendingUser();
        if (! $u) { return redirect()->to('/login'); }
        $ip = client_ip();
        $recent = (int) $this->db->query("SELECT COUNT(*) c FROM login_attempts WHERE ip=? AND identifier LIKE 'otp:%' AND created_at>?", [$ip, date('Y-m-d H:i:s', time() - 900)])->getRow()->c;
        if ($recent >= 15) { return redirect()->to('/verify')->with('error', t('auth.too_many')); }
        $code = preg_replace('/\D+/', '', (string) $this->request->getPost('code'));
        if (! Otp::verify((int) $u['id'], (string) $code)) {
            $this->db->table('login_attempts')->insert(['ip' => $ip, 'identifier' => 'otp:' . $u['id'], 'created_at' => date('Y-m-d H:i:s')]);
            return redirect()->to('/verify')->with('error', t('otp.invalid'));
        }
        session()->remove('verify_uid');
        $u['verified_at'] = date('Y-m-d H:i:s');
        return $this->finishRegistration($u);
    }

    public function verifyResend()
    {
        $u = $this->pendingUser();
        if (! $u) { return redirect()->to('/login'); }
        $ch = (string) $this->request->getPost('channel');
        $res = Otp::send($u, $ch, client_ip());
        return redirect()->to('/verify')->with($res === 'sent' ? 'info' : 'error', $res === 'sent' ? t('otp.sent', ['to' => Otp::mask($u, $ch)]) : t($res === 'too_many' ? 'otp.too_many' : ($res === 'failed' ? 'otp.send_failed' : 'otp.bad_channel')));
    }

    public function logout()
    {
        session()->destroy();
        $this->response->deleteCookie(\App\Libraries\Guests::COOKIE);
        return redirect()->to('/')->withCookies();
    }

    /* ---------------- Mot de passe oublié ---------------- */
    public function forgot()
    {
        return view('auth/forgot');
    }

    public function sendReset()
    {
        $ident = mb_substr(trim((string) $this->request->getPost('identifier')), 0, 150);
        if ($ident === '') { return $this->fail('val.generic'); }
        if (PasswordReset::request($ident, client_ip()) === 'too_many') { return $this->fail('pr.too_many'); }
        session()->set('reset_ident', $ident);
        return redirect()->to('/reset-password')->with('info', t('pr.sent'));
    }

    public function resetForm(?string $token = null)
    {
        if ($token !== null && ! PasswordReset::peekToken($token)) {
            return redirect()->to('/forgot-password')->with('error', t('pr.invalid'));
        }
        return view('auth/reset', ['token' => $token ?? '', 'ident' => (string) session('reset_ident')]);
    }

    public function doReset()
    {
        $token = trim((string) $this->request->getPost('token'));
        $ident = mb_substr(trim((string) $this->request->getPost('identifier')), 0, 150);
        $code = preg_replace('/\D+/', '', (string) $this->request->getPost('code'));
        $pass = (string) $this->request->getPost('password');
        $back = $token !== '' ? '/reset-password/' . $token : '/reset-password';
        $no = fn (string $key) => redirect()->to($back)->with('error', t($key)); // sans réinjecter les mots de passe
        if (strlen($pass) < 8) { return $no('val.password'); }
        if ($pass !== (string) $this->request->getPost('password2')) { return $no('val.password_match'); }
        $ip = client_ip();
        $recent = (int) $this->db->query("SELECT COUNT(*) c FROM login_attempts WHERE ip=? AND identifier LIKE 'reset:%' AND created_at>?", [$ip, date('Y-m-d H:i:s', time() - 900)])->getRow()->c;
        if ($recent >= 10) { return $no('auth.too_many'); }
        $r = PasswordReset::verify($token, $ident, (string) $code);
        if (! $r) {
            $this->db->table('login_attempts')->insert(['ip' => $ip, 'identifier' => 'reset:' . mb_substr($ident, 0, 140), 'created_at' => date('Y-m-d H:i:s')]);
            return $no('pr.invalid');
        }
        PasswordReset::complete($r, $pass);
        session()->remove('reset_ident');
        return redirect()->to('/login')->with('success', t('pr.done'));
    }

    /** Lien personnel d'un invité (reçu par SMS / WhatsApp ou affiché dans la conversation) : retrouve ses conversations sans mot de passe. */
    public function guest(string $token)
    {
        $u = preg_match('/^[a-f0-9]{40}$/', $token) ? $this->db->table('users')->where(['guest_token' => $token, 'is_guest' => 1, 'status' => 'active'])->get()->getRowArray() : null;
        if (! $u) { return redirect()->to('/')->with('error', t('guest.bad_link')); }
        session()->regenerate(true);
        \App\Libraries\Guests::login($u);
        $to = (string) $this->request->getGet('to');
        $to = preg_match('#^/messages(/\d+)?$#', $to) ? $to : '/messages';
        $this->response->setCookie(\App\Libraries\Guests::cookie($u));
        return redirect()->to($to)->withCookies();
    }
}
