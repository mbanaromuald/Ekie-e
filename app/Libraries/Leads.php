<?php

namespace App\Libraries;

use Config\Database;

/**
 * Demandes de contact : ouverture de conversation quand le pro couvre la ville, sinon demande « hors zone » conservée
 * (avec le message et la signature du client) jusqu'à ce que le pro prenne une offre couvrant cette ville.
 */
class Leads
{
    /** Ouvre (ou retrouve) la conversation client ↔ pro et y dépose le premier message. @return int id de la conversation */
    public static function open(int $proUserId, int $clientId, array $city, string $agreement, string $signedName, string $message, string $who): int
    {
        $db = Database::connect();
        $now = date('Y-m-d H:i:s');
        $c = $db->table('conversations')->where(['type' => 'direct', 'owner_id' => $clientId, 'pro_user_id' => $proUserId])->get()->getRowArray();
        if (! $c) {
            $db->table('conversations')->insert([
                'type' => 'direct', 'owner_id' => $clientId, 'pro_user_id' => $proUserId, 'city_id' => $city['id'], 'agreement' => $agreement === 'contract' ? 'contract' : 'waiver',
                'owner_signed_name' => mb_substr($signedName, 0, 160), 'owner_signed_at' => $now, 'last_message_at' => $now, 'created_at' => $now,
            ]);
            $cid = (int) $db->insertID();
            Notifier::user($proUserId, 'conv', 'notif.new_conv', ['name' => $who, 'city' => $city['name']], 'notif.new_conv_body', '/messages/' . $cid);
            Notifier::admins('conv', 'a.new_conv', ['client' => $who, 'pro' => Notifier::name($proUserId)], 'a.new_conv_b', '/admin');
        } else {
            $cid = (int) $c['id'];
            if (trim($message) !== '') {
                Notifier::user($proUserId, 'message', 'notif.new_msg', ['name' => $who], null, '/messages/' . $cid);
            }
        }
        if (trim($message) !== '') {
            $db->table('messages')->insert(['conversation_id' => $cid, 'sender_id' => $clientId, 'body' => mb_substr(trim($message), 0, 2000), 'created_at' => $now]);
            $db->table('conversations')->where('id', $cid)->update(['last_message_at' => $now]);
        }
        return $cid;
    }

    /** Offre la moins chère qui couvre plus de villes que l'offre actuelle du pro (null s'il n'y en a pas). */
    public static function suggestPlan(int $proUserId): ?array
    {
        $db = Database::connect();
        $cur = (int) $db->query('SELECT COALESCE(MAX(pl.cities_limit),0) m FROM subscriptions s JOIN plans pl ON pl.id=s.plan_id WHERE s.user_id=? AND s.status="active" AND s.ends_at>NOW()', [$proUserId])->getRow()->m;
        $have = (int) $db->query('SELECT COUNT(DISTINCT sc.city_id) n FROM subscriptions s JOIN subscription_cities sc ON sc.subscription_id=s.id WHERE s.user_id=? AND s.status="active" AND s.ends_at>NOW()', [$proUserId])->getRow()->n;
        $plan = $db->query('SELECT id,name,cities_limit,price FROM plans WHERE active=1 AND price>0 AND cities_limit>? ORDER BY price LIMIT 1', [$cur])->getRowArray();
        return $plan ? ['id' => (int) $plan['id'], 'have' => $have, 'name' => $plan['name'], 'n' => (int) $plan['cities_limit'], 'price' => (int) $plan['price']] : null;
    }

    /**
     * Prévient le pro qu'un client le cherche dans une ville hors de son offre, avec l'offre à prendre pour entrer en contact.
     * $manual = relance de l'équipe Ekié (SMS envoyé en plus de la notification dans l'application).
     */
    public static function notifyPro(int $leadId, bool $manual = false): bool
    {
        helper('ekiee');
        $db = Database::connect();
        $l = $db->query('SELECT l.*,p.user_id AS pro_uid,c.name AS city,cu.first_name,cu.last_name,pu.phone AS pro_phone FROM leads l JOIN profiles p ON p.id=l.profile_id JOIN users pu ON pu.id=p.user_id
                         JOIN users cu ON cu.id=l.client_id JOIN cities c ON c.id=l.city_id WHERE l.id=?', [$leadId])->getRowArray();
        if (! $l) {
            return false;
        }
        $pro = (int) $l['pro_uid'];
        $who = $l['first_name'] . ' ' . mb_substr($l['last_name'], 0, 1) . '.';
        $plan = self::suggestPlan($pro);
        $vars = ['city' => $l['city'], 'name' => $who];
        if ($plan) { $vars += ['have' => $plan['have'], 'plan' => $plan['name'], 'n' => $plan['n'], 'price' => money($plan['price'])]; }
        $bodyKey = $plan ? 'notif.lead_upsell' : 'notif.lead_upsell_none';
        $link = '/pro-area/subscribe?city=' . (int) $l['city_id'];
        Notifier::user($pro, 'lead', 'notif.lead_locked', $vars, $bodyKey, $link, ! $manual);
        if ($manual && $l['pro_phone']) {
            $u = $db->table('users')->select('lang')->where('id', $pro)->get()->getRowArray();
            $txt = Notifier::inLang((string) ($u['lang'] ?? 'fr'), static fn () => 'Ekié-e: ' . t('notif.lead_locked', $vars) . ' - ' . t($bodyKey, $vars) . ' ' . base_url('pro-area/subscribe?city=' . (int) $l['city_id']));
            Sms::send('+' . $l['pro_phone'], $txt);
        }
        $db->table('leads')->where('id', $leadId)->update(['notified_at' => date('Y-m-d H:i:s'), 'notified_count' => (int) $l['notified_count'] + 1]);
        return true;
    }

    /** Après une souscription / un changement d'offre : ouvre les conversations des demandes en attente dont la ville est maintenant couverte. */
    public static function release(int $proUserId): int
    {
        $db = Database::connect();
        $rows = $db->query('SELECT l.*,c.name AS city_name,cu.first_name,cu.last_name FROM leads l JOIN profiles p ON p.id=l.profile_id JOIN cities c ON c.id=l.city_id JOIN users cu ON cu.id=l.client_id
                            WHERE p.user_id=? AND l.locked=1 AND l.converted_at IS NULL AND l.signed_name IS NOT NULL AND l.created_at>?', [$proUserId, date('Y-m-d H:i:s', time() - 30 * 86400)])->getResultArray();
        $n = 0;
        foreach ($rows as $l) {
            if (! Subs::covers($proUserId, (int) $l['city_id'])) {
                continue;
            }
            $who = $l['first_name'] . ' ' . mb_substr($l['last_name'], 0, 1) . '.';
            $cid = self::open($proUserId, (int) $l['client_id'], ['id' => $l['city_id'], 'name' => $l['city_name']], (string) $l['agreement'], (string) $l['signed_name'], (string) $l['message'], $who);
            $db->table('leads')->where('id', $l['id'])->update(['locked' => 0, 'converted_at' => date('Y-m-d H:i:s'), 'conversation_id' => $cid]);
            Notifier::user((int) $l['client_id'], 'conv', 'notif.lead_released', ['name' => Notifier::name($proUserId), 'city' => $l['city_name']], 'notif.lead_released_b', '/messages/' . $cid);
            $n++;
        }
        return $n;
    }
}
