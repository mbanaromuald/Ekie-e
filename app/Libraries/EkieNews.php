<?php

namespace App\Libraries;

/**
 * Ékie-news : actualités de promotion des métiers des jeunes africains, saisies par l'administrateur et envoyées par e-mail
 * à tous les comptes. Tables : news_posts (actualités) et news_optouts (comptes désinscrits) — créées par Migrator (version 3).
 */
class EkieNews
{
    /** Nombre d'e-mails envoyés à chaque appel du navigateur (évite les délais d'attente du serveur). */
    public const BATCH = 10;

    /** Signature infalsifiable du lien de désinscription d'un compte (pas besoin de jeton stocké en base). */
    public static function sig(int $uid): string
    {
        $key = 'ekiee-news|' . (string) (config('Encryption')->key ?? '') . '|' . (string) env('app.baseURL', '');
        return substr(hash_hmac('sha256', 'optout|' . $uid, $key), 0, 32);
    }

    public static function validSig(int $uid, string $sig): bool
    {
        return $uid > 0 && hash_equals(self::sig($uid), $sig);
    }

    public static function unsubUrl(int $uid): string
    {
        return base_url('news/unsubscribe/' . $uid . '/' . self::sig($uid));
    }

    public static function resubUrl(int $uid): string
    {
        return base_url('news/subscribe/' . $uid . '/' . self::sig($uid));
    }

    /** Comptes destinataires : e-mail renseigné, compte actif, ni invité ni démo, non désinscrit d'Ékie-news. */
    public static function audience($db)
    {
        return $db->table('users u')->select('u.id,u.email,u.first_name,u.lang')
            ->join('news_optouts o', 'o.user_id = u.id', 'left')
            ->where('o.user_id', null)
            ->where('u.status', 'active')->where('u.is_guest', 0)->where('u.is_demo', 0)
            ->where('u.email IS NOT NULL', null, false)->where("u.email <> ''", null, false);
    }

    /** Adresse lisible et unique (les accents sont retirés). */
    public static function slug($db, string $title, int $ignoreId = 0): string
    {
        $s = mb_strtolower(trim($title));
        $s = strtr($s, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'õ' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ú' => 'u', 'ÿ' => 'y', 'ñ' => 'n', 'œ' => 'oe', 'æ' => 'ae',
        ]);
        $s = trim((string) preg_replace('/[^a-z0-9]+/', '-', $s), '-');
        $base = $s !== '' ? substr($s, 0, 100) : 'actualite';
        $s = $base;
        $i = 1;
        while ($db->table('news_posts')->where('slug', $s)->where('id !=', $ignoreId)->countAllResults() > 0) {
            $i++;
            $s = $base . '-' . $i;
        }
        return $s;
    }

    /**
     * Texte de l'actualité -> HTML sûr : paragraphes séparés par une ligne vide ; une ligne « ## … » devient un intertitre.
     * $email = true : styles en ligne (les e-mails n'ont pas accès à la feuille de style du site).
     */
    public static function render(string $body, bool $email = false): string
    {
        $out = '';
        foreach (preg_split('/\R{2,}/', trim($body)) ?: [] as $para) {
            $para = trim($para);
            if ($para === '') {
                continue;
            }
            if (str_starts_with($para, '## ')) {
                $h = esc(trim(substr($para, 3)));
                $out .= $email ? '<h2 style="font-family:Georgia,serif;font-weight:400;color:#082F6B;font-size:20px;margin:18px 0 8px">' . $h . '</h2>' : '<h2>' . $h . '</h2>';
                continue;
            }
            $out .= ($email ? '<p style="margin:0 0 14px">' : '<p>') . nl2br(esc($para)) . '</p>';
        }
        return $out;
    }

    /** E-mail complet d'une actualité pour un compte donné (dans la langue du compte). */
    public static function mailHtml(array $post, string $unsubUrl): string
    {
        return view('emails/news', ['post' => $post, 'unsubUrl' => $unsubUrl]);
    }

    public static function subject(array $post): string
    {
        return 'Ékie-news · ' . $post['title'];
    }
}
