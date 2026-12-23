<?php

namespace App\Controllers;

use App\Libraries\Notifier;

/** Back office des annonces (routes /admin/annonces…, réservées aux administrateurs par le filtre auth:admin). */
class AdminAnnouncements extends BaseController
{
    private function row(int $id): ?array
    {
        return $id > 0 ? ($this->db->table('announcements')->where('id', $id)->get()->getRowArray() ?: null) : null;
    }

    public function index()
    {
        $rows = $this->db->query(
            "SELECT a.id,a.title,a.status,a.published_at,a.expires_at,a.created_at,ci.name AS city,
                    IF(u.role='pro',CONCAT(u.first_name,' ',u.last_name),'') AS pro_author
             FROM announcements a LEFT JOIN cities ci ON ci.id=a.city_id LEFT JOIN users u ON u.id=a.author_id
             ORDER BY a.status='pending' DESC, a.id DESC LIMIT 200"
        )->getResultArray();
        return view('admin/annonces', ['rows' => $rows]);
    }

    public function edit(int $id = 0)
    {
        $a = $this->row($id);
        if ($id > 0 && ! $a) {
            return redirect()->to('/admin/annonces')->with('error', t('val.generic'));
        }
        // Téléphone affiché sans l'indicatif du pays (l'indicatif est celui du pays choisi)
        if ($a && $a['country_id']) {
            $dial = (string) ($this->db->table('countries')->select('dial')->where('id', (int) $a['country_id'])->get()->getRow('dial') ?? '');
            if ($dial !== '' && str_starts_with((string) $a['contact_phone'], $dial)) {
                $a['contact_phone'] = substr((string) $a['contact_phone'], strlen($dial));
            }
        }
        $l = 'name_' . cur_lang();
        $profs = $this->db->query("SELECT id,$l AS name FROM professions WHERE status='active' ORDER BY $l")->getResultArray();
        $pro = $this->proAuthor($a) ? $this->db->query('SELECT id,first_name,last_name,phone FROM users WHERE id=?', [(int) $a['author_id']])->getRowArray() : null;
        return view('admin/annonce_form', ['a' => $a, 'profs' => $profs, 'pro' => $pro] + $this->refData());
    }

    /** Champs communs (admin et pro) validés ; renvoie une redirection avec l'erreur si un champ est invalide. */
    protected function fields(array $in): array|\CodeIgniter\HTTP\ResponseInterface
    {
        $title = trim((string) ($in['title'] ?? ''));
        $body = trim((string) ($in['body'] ?? ''));
        $budget = mb_substr(trim((string) ($in['budget'] ?? '')), 0, 80);
        $cname = mb_substr(trim((string) ($in['contact_name'] ?? '')), 0, 120);
        if (mb_strlen($title) < 3 || mb_strlen($title) > 190 || mb_strlen($body) < 10 || mb_strlen($body) > 5000 || $cname === '') {
            return $this->fail('val.generic');
        }
        $country = $this->db->table('countries')->where('id', (int) ($in['country_id'] ?? 0))->get()->getRowArray();
        $city = $this->db->table('cities')->where('id', (int) ($in['city_id'] ?? 0))->get()->getRowArray();
        if (! $country || ! $city || (int) $city['country_id'] !== (int) $country['id']) {
            return $this->fail('val.place');
        }
        $phone = normalize_phone((string) ($in['contact_phone'] ?? ''), (string) $country['dial']);
        if ($phone === '') {
            return redirect()->back()->withInput()->with('error', phone_msg((string) ($in['contact_phone'] ?? ''), (string) $country['dial']));
        }
        $profId = (int) ($in['profession_id'] ?? 0);
        if ($profId > 0 && ! $this->db->table('professions')->where('id', $profId)->countAllResults()) {
            $profId = 0;
        }
        $exp = trim((string) ($in['expires_at'] ?? ''));
        $expOk = $exp !== '' && ($d = \DateTime::createFromFormat('Y-m-d', $exp)) && $d->format('Y-m-d') === $exp;
        return [
            'title' => $title, 'body' => $body, 'country_id' => (int) $country['id'], 'city_id' => (int) $city['id'],
            'profession_id' => $profId > 0 ? $profId : null, 'budget' => $budget, 'contact_name' => $cname, 'contact_phone' => $phone,
            'expires_at' => $expOk ? $exp : null, 'updated_at' => date('Y-m-d H:i:s'),
        ];
    }

    /** Auteur professionnel d'une opportunité proposée (0 si l'annonce a été écrite par l'équipe). */
    private function proAuthor(?array $a): int
    {
        if (! $a || empty($a['author_id'])) {
            return 0;
        }
        return $this->db->table('users')->where(['id' => (int) $a['author_id'], 'role' => 'pro'])->countAllResults() ? (int) $a['author_id'] : 0;
    }

    public function save(int $id = 0)
    {
        $in = (array) $this->request->getPost();
        $row = $this->fields($in);
        if (! is_array($row)) {
            return $row;
        }
        $old = $this->row($id);
        if ($id > 0 && ! $old) {
            return redirect()->to('/admin/annonces')->with('error', t('val.generic'));
        }
        $status = (string) ($in['status'] ?? '');
        // « À valider » reste possible tant que l'opportunité proposée par un pro n'a pas été traitée
        $status = $status === 'published' ? 'published' : ($status === 'pending' && ($old['status'] ?? '') === 'pending' ? 'pending' : 'draft');
        $row['status'] = $status;
        $now = $row['updated_at'];
        if ($status === 'published' && empty($old['published_at'])) {
            $row['published_at'] = $now;
        }
        if ($old) {
            $this->db->table('announcements')->where('id', $id)->update($row);
            $author = $this->proAuthor($old);
            if ($author && $status === 'published' && $old['status'] !== 'published') {
                Notifier::user($author, 'system', 'ann.notif_pub_t', ['title' => $row['title']], 'ann.notif_pub_b', '/annonces/' . $id);
            }
        } else {
            $this->db->table('announcements')->insert($row + ['author_id' => uid() ?: null, 'created_at' => $now]);
            $id = (int) $this->db->insertID();
        }
        return redirect()->to('/admin/annonces/' . $id)->with('success', t('ann.admin.saved'));
    }

    /** Refus d'une opportunité proposée par un pro, avec un motif qui lui est envoyé. */
    public function reject(int $id)
    {
        $a = $this->row($id);
        if (! $a || $a['status'] !== 'pending') {
            return redirect()->to('/admin/annonces')->with('error', t('val.generic'));
        }
        $note = mb_substr(trim((string) $this->request->getPost('note')), 0, 255);
        $this->db->table('announcements')->where('id', $id)->update(['status' => 'rejected', 'review_note' => $note, 'updated_at' => date('Y-m-d H:i:s')]);
        if ($author = $this->proAuthor($a)) {
            Notifier::user($author, 'system', 'ann.notif_rej_t', ['title' => $a['title'], 'note' => $note], $note !== '' ? 'ann.notif_rej_note' : 'ann.notif_rej_b', '/pro-area/annonces');
        }
        return redirect()->to('/admin/annonces')->with('success', t('ann.admin.rejected_ok'));
    }

    public function delete(int $id)
    {
        $this->db->table('announcements')->where('id', $id)->delete();
        return redirect()->to('/admin/annonces')->with('success', t('ann.admin.deleted'));
    }
}
