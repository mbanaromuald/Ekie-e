<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Rubrique « Annonces » : opportunités publiées par l'administrateur, lisibles par tout le monde.
 * Le contact (nom + téléphone du propriétaire de l'annonce) n'est JAMAIS envoyé au navigateur sauf pour :
 *   • un professionnel connecté ayant un abonnement actif ;  • l'équipe (administrateur / agent).
 */
class Announcements extends BaseController
{
    private const PER_PAGE = 12;
    private const LIVE = "a.status='published' AND (a.expires_at IS NULL OR a.expires_at >= CURDATE())";

    public function index()
    {
        $l = 'name_' . cur_lang();
        $page = max(1, (int) $this->request->getGet('page'));
        $q = trim((string) $this->request->getGet('q'));
        $where = self::LIVE;
        $bind = [];
        if ($q !== '') {
            $where .= ' AND (a.title LIKE ? OR a.body LIKE ?)';
            $like = '%' . $q . '%';
            $bind = [$like, $like];
        }
        $total = (int) $this->db->query("SELECT COUNT(*) c FROM announcements a WHERE $where", $bind)->getRow()->c;
        $rows = $this->db->query(
            "SELECT a.id,a.title,a.body,a.budget,a.published_at,a.expires_at,ci.name AS city,co.iso,pr.$l AS profession
             FROM announcements a
             LEFT JOIN cities ci ON ci.id=a.city_id LEFT JOIN countries co ON co.id=a.country_id LEFT JOIN professions pr ON pr.id=a.profession_id
             WHERE $where ORDER BY a.published_at DESC, a.id DESC LIMIT ? OFFSET ?",
            array_merge($bind, [self::PER_PAGE, ($page - 1) * self::PER_PAGE])
        )->getResultArray();
        return view('annonces/index', ['rows' => $rows, 'q' => $q, 'page' => $page, 'pages' => max(1, (int) ceil($total / self::PER_PAGE))]);
    }

    public function show(int $id)
    {
        $l = 'name_' . cur_lang();
        $a = $this->db->query(
            "SELECT a.*,ci.name AS city,co.iso,co.$l AS country,pr.$l AS profession
             FROM announcements a
             LEFT JOIN cities ci ON ci.id=a.city_id LEFT JOIN countries co ON co.id=a.country_id LEFT JOIN professions pr ON pr.id=a.profession_id
             WHERE a.id=?",
            [$id]
        )->getRowArray();
        $staff = in_array(urole(), ['admin', 'agent'], true);
        $live = $a && $a['status'] === 'published' && (empty($a['expires_at']) || $a['expires_at'] >= date('Y-m-d'));
        if (! $a || (! $live && ! $staff)) {
            throw PageNotFoundException::forPageNotFound();
        }

        // Qui peut voir le contact ? (la décision est prise ICI, côté serveur)
        $reason = 'login';
        $canSee = false;
        if ($staff) {
            $canSee = true;
        } elseif (uid()) {
            if (urole() === 'pro') {
                $has = $this->db->query('SELECT 1 FROM subscriptions WHERE user_id=? AND status="active" AND ends_at>NOW() LIMIT 1', [(int) uid()])->getNumRows() > 0;
                $canSee = $has;
                $reason = $has ? '' : 'subscribe';
            } else {
                $reason = 'pros_only';
            }
        }
        $contact = $canSee ? ['name' => (string) $a['contact_name'], 'phone' => (string) $a['contact_phone']] : null;
        unset($a['contact_name'], $a['contact_phone']); // le numéro ne quitte jamais le serveur pour un visiteur non autorisé
        return view('annonces/show', ['a' => $a, 'contact' => $contact, 'reason' => $reason, 'live' => $live]);
    }
}
