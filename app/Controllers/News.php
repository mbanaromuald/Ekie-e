<?php

namespace App\Controllers;

use App\Libraries\EkieNews;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Rubrique publique Ékie-news : actualités de promotion des métiers des jeunes africains. */
class News extends BaseController
{
    private const PER_PAGE = 9;

    public function index()
    {
        $page = max(1, (int) $this->request->getGet('page'));
        $total = (int) $this->db->query("SELECT COUNT(*) c FROM news_posts WHERE status='published'")->getRow()->c;
        $posts = $this->db->query(
            "SELECT id,slug,title,excerpt,cover,published_at FROM news_posts WHERE status='published' ORDER BY published_at DESC, id DESC LIMIT ? OFFSET ?",
            [self::PER_PAGE, ($page - 1) * self::PER_PAGE]
        )->getResultArray();
        return view('news/index', ['posts' => $posts, 'page' => $page, 'pages' => max(1, (int) ceil($total / self::PER_PAGE))]);
    }

    public function show(string $slug)
    {
        $post = $this->db->table('news_posts')->where('slug', $slug)->get()->getRowArray();
        // Un brouillon n'est visible que par un administrateur (aperçu).
        if (! $post || ($post['status'] !== 'published' && urole() !== 'admin')) {
            throw PageNotFoundException::forPageNotFound();
        }
        $more = $this->db->query(
            "SELECT slug,title,cover,published_at FROM news_posts WHERE status='published' AND id<>? ORDER BY published_at DESC, id DESC LIMIT 3",
            [(int) $post['id']]
        )->getResultArray();
        return view('news/show', ['post' => $post, 'more' => $more]);
    }

    /** Lien « Se désinscrire » présent dans chaque e-mail (signé : seul le titulaire du lien peut l'utiliser). */
    public function unsubscribe(int $uid, string $sig)
    {
        if (! EkieNews::validSig($uid, $sig)) {
            return view('news/unsub', ['mode' => 'invalid', 'uid' => 0]);
        }
        $this->db->query('INSERT IGNORE INTO news_optouts (user_id, created_at) VALUES (?, ?)', [$uid, date('Y-m-d H:i:s')]);
        return view('news/unsub', ['mode' => 'unsub', 'uid' => $uid]);
    }

    public function resubscribe(int $uid, string $sig)
    {
        if (! EkieNews::validSig($uid, $sig)) {
            return view('news/unsub', ['mode' => 'invalid', 'uid' => 0]);
        }
        $this->db->table('news_optouts')->where('user_id', $uid)->delete();
        return view('news/unsub', ['mode' => 'resub', 'uid' => $uid]);
    }
}
