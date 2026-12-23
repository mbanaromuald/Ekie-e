<?php

namespace App\Controllers;

class Account extends BaseController
{
    public function notifications()
    {
        $rows = $this->db->query('SELECT * FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 60', [uid()])->getResultArray();
        $html = view('pages/notifications', ['rows' => $rows]);
        $this->db->table('notifications')->where('user_id', uid())->where('read_at', null)->update(['read_at' => date('Y-m-d H:i:s')]);
        return $html;
    }

    public function unread()
    {
        $staff = in_array(urole(), ['agent', 'admin'], true);
        $n = (int) $this->db->query('SELECT COUNT(*) c FROM notifications WHERE user_id=? AND read_at IS NULL', [uid()])->getRow()->c;
        $m = (int) $this->db->query(
            'SELECT COUNT(*) c FROM messages m JOIN conversations c ON c.id=m.conversation_id
             WHERE m.read_at IS NULL AND m.sender_id<>? AND (c.owner_id=? OR c.pro_user_id=?' . ($staff ? " OR c.type='team'" : '') . ')',
            [uid(), uid(), uid()]
        )->getRow()->c;
        $out = ['notifications' => $n, 'messages' => $m, 'total' => $n + $m];
        $out['max_id'] = (int) $this->db->query('SELECT COALESCE(MAX(id),0) c FROM notifications WHERE user_id=?', [uid()])->getRow()->c;
        $after = $this->request->getGet('after');
        if ($after !== null && $after !== '') {
            // Notifications reçues depuis le dernier passage (les opérations faites par la personne elle-même sont déjà marquées lues)
            $out['fresh'] = $this->db->query('SELECT id,type,title,body,link FROM notifications WHERE user_id=? AND id>? AND read_at IS NULL ORDER BY id DESC LIMIT 5', [uid(), (int) $after])->getResultArray();
            $out['fresh'] = array_reverse($out['fresh']);
        }
        return $this->json($out);
    }

    /** Enregistre l'abonnement push du navigateur (ou le retire : remove=1). Un appareil n'appartient qu'au dernier compte connecté. */
    public function pushSubscribe()
    {
        $ep = trim((string) $this->request->getPost('endpoint'));
        if ($ep === '' || strlen($ep) > 1000 || ! preg_match('#^https://#', $ep)) {
            return $this->json(['ok' => false], 422);
        }
        $hash = hash('sha256', $ep);
        if ($this->request->getPost('remove')) {
            $this->db->table('push_subscriptions')->where(['endpoint_hash' => $hash, 'user_id' => uid()])->delete();
            return $this->json(['ok' => true]);
        }
        $p256 = (string) $this->request->getPost('p256dh');
        $auth = (string) $this->request->getPost('auth');
        if (! preg_match('/^[A-Za-z0-9_-]{80,100}$/', $p256) || ! preg_match('/^[A-Za-z0-9_-]{16,30}$/', $auth)) {
            return $this->json(['ok' => false], 422);
        }
        $row = ['user_id' => uid(), 'endpoint' => $ep, 'p256dh' => $p256, 'auth' => $auth, 'ua' => mb_substr((string) $this->request->getUserAgent(), 0, 190)];
        if ($this->db->table('push_subscriptions')->where('endpoint_hash', $hash)->countAllResults()) {
            $this->db->table('push_subscriptions')->where('endpoint_hash', $hash)->update($row);
        } else {
            $this->db->table('push_subscriptions')->insert($row + ['endpoint_hash' => $hash, 'created_at' => date('Y-m-d H:i:s')]);
        }
        return $this->json(['ok' => true]);
    }
}
