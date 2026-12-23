<?php

namespace App\Controllers;

use App\Libraries\EkieNews;
use App\Libraries\Mailer;
use App\Libraries\Notifier;
use App\Libraries\Uploader;

/** Back office d'Ékie-news (routes /admin/news…, réservées aux administrateurs par le filtre auth:admin). */
class AdminNews extends BaseController
{
    private function post(int $id): ?array
    {
        return $id > 0 ? ($this->db->table('news_posts')->where('id', $id)->get()->getRowArray() ?: null) : null;
    }

    public function index()
    {
        $posts = $this->db->query('SELECT id,slug,title,status,published_at,mail_status,mail_total,mail_sent,mail_failed,created_at FROM news_posts ORDER BY id DESC LIMIT 100')->getResultArray();
        return view('admin/news', ['posts' => $posts, 'audience' => EkieNews::audience($this->db)->countAllResults()]);
    }

    public function edit(int $id = 0)
    {
        $post = $this->post($id);
        if ($id > 0 && ! $post) {
            return redirect()->to('/admin/news')->with('error', t('val.generic'));
        }
        return view('admin/news_form', ['post' => $post, 'audience' => EkieNews::audience($this->db)->countAllResults()]);
    }

    public function save(int $id = 0)
    {
        $title = trim((string) $this->request->getPost('title'));
        $excerpt = trim((string) $this->request->getPost('excerpt'));
        $body = trim((string) $this->request->getPost('body'));
        $status = $this->request->getPost('status') === 'published' ? 'published' : 'draft';
        if ($title === '' || mb_strlen($title) > 190 || $body === '' || mb_strlen($body) > 20000 || mb_strlen($excerpt) > 300) {
            return $this->fail('val.generic');
        }
        $old = $this->post($id);
        if ($id > 0 && ! $old) {
            return redirect()->to('/admin/news')->with('error', t('val.generic'));
        }
        $now = date('Y-m-d H:i:s');
        $row = ['title' => $title, 'excerpt' => $excerpt, 'body' => $body, 'status' => $status, 'updated_at' => $now];
        if ($status === 'published' && empty($old['published_at'])) {
            $row['published_at'] = $now;
        }
        $oldCover = $old['cover'] ?? null;
        $dropCover = false;
        $file = $this->request->getFile('cover');
        if ($file && $file->isValid() && $file->getSize() > 0) {
            $r = Uploader::store($file, 'news', true, 5);
            if (is_string($r)) {
                return $this->fail('val.' . $r);
            }
            $row['cover'] = $r['path'];
            $dropCover = true;
        } elseif ($old && $this->request->getPost('cover_remove')) {
            $row['cover'] = null;
            $dropCover = true;
        }
        if ($old) {
            // L'adresse (slug) ne change pas à la modification : les liens déjà partagés restent valides.
            $this->db->table('news_posts')->where('id', $id)->update($row);
        } else {
            $this->db->table('news_posts')->insert($row + ['slug' => EkieNews::slug($this->db, $title), 'author_id' => uid() ?: null, 'created_at' => $now]);
            $id = (int) $this->db->insertID();
        }
        if ($dropCover) {
            Uploader::delete($oldCover);
        }
        return redirect()->to('/admin/news/' . $id)->with('success', t('enews.admin.saved'));
    }

    public function delete(int $id)
    {
        $p = $this->post($id);
        if ($p) {
            Uploader::delete($p['cover'] ?? null);
            $this->db->table('news_posts')->where('id', $id)->delete();
        }
        return redirect()->to('/admin/news')->with('success', t('enews.admin.deleted'));
    }

    /** E-mail de test envoyé uniquement à l'administrateur connecté. */
    public function test(int $id)
    {
        $p = $this->post($id);
        $me = $this->currentUser();
        if (! $p || empty($me['email'])) {
            return $this->fail('val.generic', '/admin/news');
        }
        $unsub = EkieNews::unsubUrl((int) $me['id']);
        $ok = Mailer::send($me['email'], '[TEST] ' . EkieNews::subject($p), EkieNews::mailHtml($p, $unsub), $unsub);
        return redirect()->to('/admin/news/' . $id)->with($ok ? 'success' : 'error', $ok ? t('enews.admin.test_ok', ['mail' => $me['email']]) : t('enews.admin.test_ko'));
    }

    /** Envoie le lot suivant — appelé en boucle par le navigateur (barre de progression). */
    public function send(int $id)
    {
        $p = $this->post($id);
        if (! $p) {
            return $this->json(['error' => 'notfound'], 404);
        }
        if ($p['status'] !== 'published') {
            return $this->json(['error' => 'draft'], 422);
        }
        $lock = 'ekiee_news_' . $id;
        if (! (int) $this->db->query('SELECT GET_LOCK(?,0) l', [$lock])->getRow('l')) { // un autre envoi du même lot est en cours
            return $this->json(['busy' => true, 'done' => false, 'sent' => (int) $p['mail_sent'], 'failed' => (int) $p['mail_failed'], 'total' => (int) $p['mail_total']]);
        }
        try {
            return $this->sendBatch($p);
        } finally {
            $this->db->query('SELECT RELEASE_LOCK(?)', [$lock]);
        }
    }

    private function sendBatch(array $p)
    {
        @set_time_limit(120);
        $id = (int) $p['id'];
        if ($p['mail_status'] === 'done') {
            if ((int) $p['mail_sent'] > 0) { // déjà envoyé : jamais deux fois
                return $this->json(['done' => true, 'sent' => (int) $p['mail_sent'], 'failed' => (int) $p['mail_failed'], 'total' => (int) $p['mail_total']]);
            }
            $p['mail_status'] = 'none'; // aucun e-mail délivré (configuration e-mail ?) : on peut recommencer
        }
        if ($p['mail_status'] === 'none') {
            $total = EkieNews::audience($this->db)->countAllResults();
            if ($total < 1) {
                return $this->json(['error' => 'none'], 422);
            }
            $p['mail_total'] = $total; $p['mail_sent'] = 0; $p['mail_failed'] = 0; $p['mail_last_id'] = 0;
        }
        $rows = EkieNews::audience($this->db)->where('u.id >', (int) $p['mail_last_id'])->orderBy('u.id')->limit(EkieNews::BATCH)->get()->getResultArray();
        $svc = service('language');
        $loc = $svc->getLocale();
        $sent = (int) $p['mail_sent']; $failed = (int) $p['mail_failed']; $last = (int) $p['mail_last_id'];
        foreach ($rows as $u) {
            $svc->setLocale(in_array($u['lang'], self::LANGS, true) ? $u['lang'] : 'fr'); // pied d'e-mail dans la langue du compte
            $unsub = EkieNews::unsubUrl((int) $u['id']);
            if (Mailer::send($u['email'], EkieNews::subject($p), EkieNews::mailHtml($p, $unsub), $unsub)) { $sent++; } else { $failed++; }
            $last = (int) $u['id'];
        }
        $svc->setLocale($loc);
        $done = count($rows) < EkieNews::BATCH;
        $this->db->table('news_posts')->where('id', $id)->update([
            'mail_total' => (int) $p['mail_total'], 'mail_sent' => $sent, 'mail_failed' => $failed, 'mail_last_id' => $last,
            'mail_status' => $done ? 'done' : 'sending', 'mail_at' => date('Y-m-d H:i:s'),
        ]);
        if ($done) {
            Notifier::admins('admin', 'a.audit', ['what_k' => 'op.newsletter', 'admin' => Notifier::name((int) uid()), 'target' => ' · ' . mb_substr((string) $p['title'], 0, 60)], 'a.audit_b', '/admin', (int) uid());
        }
        return $this->json(['done' => $done, 'sent' => $sent, 'failed' => $failed, 'total' => (int) $p['mail_total']]);
    }
}
