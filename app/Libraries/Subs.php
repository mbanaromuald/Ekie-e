<?php

namespace App\Libraries;

use Config\Database;

class Subs
{
    /** Prix minimum (FCFA) de l'offre à partir duquel les réalisations d'un pro sont visibles des clients (réglage « works_min_price »). */
    public static function worksMinPrice(): int
    {
        return max(0, (int) setting('works_min_price', '5000'));
    }

    /** Réglage admin « works_visibility » : plan (selon l'offre), all (visibles pour tous les pros), none (masquées pour tous). */
    public static function worksMode(): string
    {
        $m = (string) setting('works_visibility', 'plan');
        return in_array($m, ['plan', 'all', 'none'], true) ? $m : 'plan';
    }

    /** Fragment SQL : le pro ($userCol) a-t-il un abonnement actif dont l'offre atteint ce prix ? */
    public static function worksExistsSql(string $userCol): string
    {
        $mode = self::worksMode();
        if ($mode === 'all') {
            return '1=1';
        }
        if ($mode === 'none') {
            return '0=1';
        }
        $min = self::worksMinPrice();
        if ($min <= 0) {
            return '1=1';
        }
        return "EXISTS(SELECT 1 FROM subscriptions ws JOIN plans wp ON wp.id=ws.plan_id WHERE ws.user_id=$userCol AND ws.status='active' AND ws.ends_at>NOW() AND wp.price>=$min)";
    }

    public static function worksVisible(int $userId): bool
    {
        return (bool) Database::connect()->query('SELECT ' . self::worksExistsSql('?') . ' AS ok', [$userId])->getRow('ok');
    }

    /** Offre la moins chère qui débloque l'affichage des réalisations. @return array{name:string,price:int}|null */
    public static function worksPlan(): ?array
    {
        $r = Database::connect()->query('SELECT name,price FROM plans WHERE active=1 AND price>0 AND price>=? ORDER BY price LIMIT 1', [self::worksMinPrice()])->getRowArray();
        return $r ? ['name' => $r['name'], 'price' => (int) $r['price']] : null;
    }

    /** Le pro est-il joignable dans cette ville (abonnement actif couvrant la ville) ? */
    public static function covers(int $proUserId, int $cityId): bool
    {
        $r = Database::connect()->query(
            'SELECT 1 FROM subscriptions s JOIN subscription_cities sc ON sc.subscription_id=s.id
             WHERE s.user_id=? AND s.status="active" AND s.ends_at>NOW() AND sc.city_id=? LIMIT 1',
            [$proUserId, $cityId]
        );
        return $r->getNumRows() > 0;
    }

    /** Crée l'abonnement (et ses villes) correspondant à un paiement. */
    private static function createFromPayment(array $p): void
    {
        $db = Database::connect();
        $days = max(1, (int) setting('sub_days', '30'));
        $now = date('Y-m-d H:i:s');
        $db->table('subscriptions')->insert([
            'user_id' => $p['user_id'], 'plan_id' => $p['plan_id'], 'payment_id' => $p['id'], 'source' => 'payment',
            'status' => 'active', 'starts_at' => $now, 'ends_at' => date('Y-m-d H:i:s', time() + $days * 86400), 'created_at' => $now,
        ]);
        $sid = $db->insertID();
        foreach (array_unique(array_map('intval', json_decode($p['cities_json'], true) ?: [])) as $cid) {
            $db->query('INSERT IGNORE INTO subscription_cities (subscription_id,city_id) VALUES (?,?)', [$sid, $cid]);
        }
    }

    /**
     * Activation immédiate du forfait dès que la passerelle a accepté la demande de paiement (réglage « activate_on_choice »).
     * Le forfait est annulé si le paiement échoue, ou s'il reste sans réponse plus de 24 h (voir reconcileUser).
     * Un utilisateur qui a déjà laissé un paiement impayé n'en bénéficie plus : il faut alors attendre la confirmation.
     */
    public static function provisionalActivate(int $paymentId): bool
    {
        if (setting('activate_on_choice', '1') !== '1') {
            return false;
        }
        $db = Database::connect();
        $p = $db->table('payments')->where('id', $paymentId)->get()->getRowArray();
        if (! $p || $p['status'] !== 'pending') {
            return false;
        }
        if ($db->table('payments')->where(['user_id' => $p['user_id'], 'error' => 'unpaid_timeout'])->countAllResults() > 0) {
            return false;
        }
        if ($db->table('subscriptions')->where('payment_id', $paymentId)->countAllResults() === 0) {
            self::createFromPayment($p);
            Notifier::user((int) $p['user_id'], 'payment', 'notif.sub_active', [], 'notif.sub_provisional', '/pro-area', false, true);
        }
        return true;
    }

    /** Annule l'abonnement actif rattaché à un paiement (paiement échoué ou non confirmé). */
    /** Marque un paiement comme échoué et annule le forfait provisoire qui lui était lié. */
    public static function rejectPayment(int $paymentId, string $reason): void
    {
        Database::connect()->table('payments')->where(['id' => $paymentId, 'status' => 'pending'])->update(['status' => 'failed', 'error' => mb_substr($reason, 0, 250), 'updated_at' => date('Y-m-d H:i:s')]);
        self::cancelForPayment($paymentId);
    }

    private static function cancelForPayment(int $paymentId): void
    {
        $db = Database::connect();
        $db->table('subscriptions')->where(['payment_id' => $paymentId, 'status' => 'active'])->update(['status' => 'cancelled']);
        $p = $db->query('SELECT y.user_id,y.amount_xaf,pl.name plan FROM payments y JOIN plans pl ON pl.id=y.plan_id WHERE y.id=?', [$paymentId])->getRowArray();
        if ($p) {
            helper('ekiee');
            Notifier::user((int) $p['user_id'], 'payment', 'n.pay_failed', ['plan' => $p['plan']], 'n.pay_failed_b', '/pro-area/subscribe', true);
            Notifier::admins('payment', 'a.pay_failed', ['name' => Notifier::name((int) $p['user_id']), 'plan' => $p['plan'], 'amount' => money($p['amount_xaf'])], 'a.pay_failed_b', '/admin/payments');
        }
    }

    /** Synchronise les paiements en attente d'un utilisateur ; ceux restés sans réponse plus de 24 h sont clos et leur forfait provisoire annulé. */
    public static function reconcileUser(int $userId): void
    {
        $db = Database::connect();
        foreach ($db->table('payments')->where(['user_id' => $userId, 'status' => 'pending'])->get()->getResultArray() as $p) {
            if (self::syncPayment($p) !== 'pending') {
                continue;
            }
            if (strtotime((string) $p['created_at']) < time() - 86400) {
                $db->table('payments')->where('id', $p['id'])->update(['status' => 'failed', 'error' => 'unpaid_timeout', 'updated_at' => date('Y-m-d H:i:s')]);
                self::cancelForPayment((int) $p['id']);
            }
        }
    }

    /**
     * Changement de forfait par l'administrateur : remplace l'abonnement actif (ou en crée un), ajuste les villes au quota du forfait.
     * $planId = 0 → annule les abonnements actifs. $days = null → conserve la date de fin actuelle.
     */
    public static function changePlan(int $userId, int $planId, ?int $days, bool $countryWide = false): bool
    {
        $db = Database::connect();
        $now = date('Y-m-d H:i:s');
        $active = $db->query('SELECT * FROM subscriptions WHERE user_id=? AND status="active" AND ends_at>NOW() ORDER BY ends_at DESC', [$userId])->getResultArray();
        if ($planId === 0) {
            $db->table('subscriptions')->where(['user_id' => $userId, 'status' => 'active'])->update(['status' => 'cancelled']);
            Notifier::user($userId, 'payment', 'n.plan_cancelled', [], 'n.by_admin', '/pro-area', true);
            Notifier::admins('payment', 'a.plan_cancelled', ['name' => Notifier::name($userId)], 'a.by', '/admin/users/' . $userId, (int) uid());
            return true;
        }
        $plan = $db->table('plans')->where('id', $planId)->get()->getRowArray();
        $prof = $db->table('profiles')->where('user_id', $userId)->get()->getRowArray();
        if (! $plan) {
            return false;
        }
        $db->transStart();
        $ends = $days !== null ? date('Y-m-d H:i:s', time() + $days * 86400) : ($active ? $active[0]['ends_at'] : date('Y-m-d H:i:s', time() + max(1, (int) setting('sub_days', '30')) * 86400));
        if ($active) {
            $sid = (int) $active[0]['id'];
            $db->table('subscriptions')->where('id', $sid)->update(['plan_id' => $plan['id'], 'ends_at' => $ends, 'source' => 'admin']);
            foreach (array_slice($active, 1) as $x) { $db->table('subscriptions')->where('id', $x['id'])->update(['status' => 'cancelled']); }
        } else {
            $db->table('subscriptions')->insert(['user_id' => $userId, 'plan_id' => $plan['id'], 'source' => 'admin', 'status' => 'active', 'starts_at' => $now, 'ends_at' => $ends, 'created_at' => $now]);
            $sid = (int) $db->insertID();
        }
        $limit = (int) $plan['cities_limit'];
        if ($prof && $limit > 0) { $db->query('INSERT IGNORE INTO subscription_cities (subscription_id,city_id) VALUES (?,?)', [$sid, $prof['city_id']]); }
        if ($prof && $countryWide && $limit > 1) {
            $db->query('INSERT IGNORE INTO subscription_cities (subscription_id,city_id) SELECT ?,id FROM cities WHERE country_id=? ORDER BY id LIMIT ' . $limit, [$sid, $prof['country_id']]);
        }
        // Quota du forfait : on retire les villes en trop (la ville du profil est conservée en priorité)
        $keep = $db->query('SELECT city_id FROM subscription_cities WHERE subscription_id=? ORDER BY (city_id=?) DESC, city_id LIMIT ' . $limit, [$sid, (int) ($prof['city_id'] ?? 0)])->getResultArray();
        $ids = array_map('intval', array_column($keep, 'city_id'));
        if ($ids) { $db->query('DELETE FROM subscription_cities WHERE subscription_id=? AND city_id NOT IN (' . implode(',', $ids) . ')', [$sid]); }
        else { $db->table('subscription_cities')->where('subscription_id', $sid)->delete(); }
        $db->transComplete();
        if ($db->transStatus()) {
            Notifier::user($userId, 'payment', 'notif.plan_changed', ['plan' => $plan['name']], 'n.plan_changed_b', '/pro-area', true);
            Notifier::admins('payment', 'a.plan_changed', ['name' => Notifier::name($userId), 'plan' => $plan['name'], 'admin' => Notifier::name((int) uid())], 'a.plan_changed_b', '/admin/users/' . $userId, (int) uid());
            Leads::release($userId);
        }
        return $db->transStatus();
    }

    /** Active l'abonnement lié à un paiement réussi (idempotent). */
    public static function activatePayment(int $paymentId): bool
    {
        $db = Database::connect();
        $db->transStart();
        $p = $db->query('SELECT * FROM payments WHERE id=? FOR UPDATE', [$paymentId])->getRowArray();
        if (! $p) {
            $db->transComplete();
            return false;
        }
        if ($p['status'] === 'successful') { // déjà traité (webhook + vérification simultanés)
            $db->transComplete();
            return true;
        }
        if ($db->table('subscriptions')->where('payment_id', $paymentId)->countAllResults() === 0) {
            self::createFromPayment($p);
        }
        $db->table('payments')->where('id', $paymentId)->update(['status' => 'successful', 'updated_at' => date('Y-m-d H:i:s')]);
        $db->transComplete();
        if ($db->transStatus()) {
            helper('ekiee');
            $plan = (string) $db->table('plans')->select('name')->where('id', $p['plan_id'])->get()->getRow('name');
            $vars = ['plan' => $plan, 'amount' => money($p['amount_xaf'])];
            Notifier::user((int) $p['user_id'], 'payment', 'notif.sub_active', $vars, 'n.pay_ok_b', '/pro-area', true);
            Notifier::admins('payment', 'a.pay_ok', $vars + ['name' => Notifier::name((int) $p['user_id'])], 'a.pay_ok_b', '/admin/payments');
            Leads::release((int) $p['user_id']);
        }
        return $db->transStatus();
    }

    /** Synchronise un paiement avec la passerelle. Retourne le statut local. */
    public static function syncPayment(array $p): string
    {
        if ($p['status'] !== 'pending') {
            return $p['status'];
        }
        $st = Gateway::make((string) ($p['gateway'] ?? ''))->status((string) ($p['gateway_reference'] ?? ''), (string) $p['external_reference']);
        if (! $st) {
            return 'pending';
        }
        $db = Database::connect();
        if ($st['status'] === 'SUCCESSFUL') {
            $paid = $st['amount'];
            if ($paid !== null && abs($paid - (float) $p['amount']) > max(1.0, (float) $p['amount'] * 0.01)) {
                $db->table('payments')->where('id', $p['id'])->update(['status' => 'failed', 'error' => 'amount_mismatch', 'updated_at' => date('Y-m-d H:i:s')]);
                self::cancelForPayment((int) $p['id']);
                return 'failed';
            }
            return self::activatePayment((int) $p['id']) ? 'successful' : 'pending';
        }
        if ($st['status'] === 'FAILED') {
            $db->table('payments')->where('id', $p['id'])->update(['status' => 'failed', 'error' => mb_substr((string) ($st['reason'] ?? 'failed'), 0, 250), 'updated_at' => date('Y-m-d H:i:s')]);
            self::cancelForPayment((int) $p['id']);
            return 'failed';
        }
        return 'pending';
    }
}
