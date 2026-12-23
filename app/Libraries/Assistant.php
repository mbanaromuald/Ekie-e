<?php

namespace App\Libraries;

use Config\Database;

/**
 * Assistant automatique d'Ekié-e (règles + recherche dans la base).
 * Si un fournisseur d'IA est activé (Admin › Assistant IA : Anthropic ou Groq), il rédige la réponse
 * à partir des faits trouvés par les règles ; en cas d'échec, la réponse des règles est servie telle quelle.
 * Comprend le français, l'anglais, le portugais, l'espagnol et le malgache ; répond dans la langue du site.
 */
class Assistant
{
    /** mots-clés (sans accents, minuscules) ; chips = suggestions de suite ; link = [clé libellé, chemin] */
    private const INTENTS = [
        'greet'      => ['kw' => ['bonjour', 'salut', 'bonsoir', 'hello', ' hi ', 'hey', 'hola', 'buenas', 'bom dia', ' ola', ' oi ', 'manao ahoana', 'salama', 'akory'], 'chips' => ['find', 'plans', 'register']],
        'plans'      => ['kw' => ['forfait', 'offre', 'abonnement', 'tarif', 'prix', 'combien', 'pricing', 'price', 'subscription', 'cost', 'how much', 'cuanto', 'precio', 'suscripcion', 'preco', 'subscricao', 'oferta', 'plans', 'tolotra', 'famandrihana', 'vidiny', 'ohatrinona', 'sarany'], 'chips' => ['pay', 'sos'], 'link' => ['nav.plans', 'plans']],
        'pay'        => ['kw' => ['paie', 'payer', 'paiement', 'mobile money', 'momo', 'orange money', 'mtn', 'payment', ' pay', 'pago', 'pagar', 'pagamento', 'wave', 'm-pesa', 'worldmobile', 'mvola', 'airtel', 'handoa', 'fandoavana', 'aloa', 'vola mivantana'], 'chips' => ['plans', 'team']],
        'register'   => ['kw' => ['inscri', 'creer un compte', 'compte', 'register', 'sign up', 'signup', 'account', 'crear cuenta', 'cuenta', 'registr', 'cadastr', 'conta', 'devenir', 'become', 'join', 'rejoindre', 'hisoratra', 'fisoratana', 'kaonty'], 'chips' => ['contract', 'sos'], 'link' => ['nav.join', 'register?as=pro']],
        'contact'    => ['kw' => ['contacter', 'contact', 'messagerie', 'message', 'chat', 'joindre', 'reach', 'mensaje', 'mensagem', 'whatsapp', 'hifandray', 'hafatra'], 'chips' => ['contract', 'find']],
        'stars'      => ['kw' => ['etoile', 'star', 'avis', 'review', 'rating', 'estrela', 'estrella', 'resena', 'avaliac', 'notation', 'kintana', 'hevitra', 'naoty'], 'chips' => ['register', 'find']],
        'contract'   => ['kw' => ['contrat', 'contract', 'contrato', 'clause', 'responsabilit', 'disclaimer', 'exencion', 'isencao', 'fifanarahana', 'fepetra'], 'chips' => ['register', 'team'], 'link' => ['nav.contract', 'contract']],
        'install'    => ['kw' => ['install', 'telecharger', 'application', 'appli', ' app', 'telephone', 'download', 'instalar', 'baixar', 'descargar', 'mobile', 'pwa', 'hametraka', 'finday'], 'chips' => ['find', 'plans'], 'action' => 'install'],
        'cities'     => ['kw' => ['ville', 'pays', 'country', 'countries', 'city', 'cities', 'couvert', 'coverage', 'cobertura', 'ciudad', 'cidade', 'afrique', 'africa', 'africain', 'tanana', 'firenena', 'madagasikara'], 'chips' => ['find', 'plans']],
        'sos'        => ['kw' => ['sos', 'gratuit', 'free', 'gratis', 'gratuito', 'maimaimpoana'], 'chips' => ['plans', 'register']],
        'newsletter' => ['kw' => ['newsletter', 'lettre', 'boletin', 'boletim', 'gazety', 'taratasy'], 'chips' => ['find'], 'link' => ['footer.newsletter', '#newsletter']],
        'lang'       => ['kw' => ['langue', 'language', 'idioma', 'lingua', 'francais', 'english', 'portugues', 'espanol', 'fiteny', 'malagasy'], 'chips' => ['find']],
        'password'   => ['kw' => ['mot de passe', 'password', 'contrasena', 'palavra-passe', 'palavra passe', 'oubli', 'forgot', 'olvid', 'esquec', 'tenimiafina', 'hadino'], 'chips' => ['team'], 'link' => ['bot.human', 'messages/team']],
        'cookies'    => ['kw' => ['cookie', 'condition', 'termes', 'terms', 'donnees', 'privacy', 'privacidad', 'privacidade', 'rgpd', 'regras', 'reglas', 'conditions', 'fitsipika', 'angona'], 'chips' => ['contract'], 'link' => ['nav.terms', 'terms']],
        'team'       => ['kw' => ['equipe', 'equipo', 'humain', 'human', 'conseiller', 'support', 'aide', 'help', 'ayuda', 'ajuda', 'parler', 'talk', 'hablar', 'falar', 'assistance', 'ekipa', 'fanampiana', 'hiresaka'], 'chips' => ['find'], 'link' => ['bot.human', 'messages/team']],
        'thanks'     => ['kw' => ['merci', 'thanks', 'thank', 'obrigad', 'gracias', 'misaotra'], 'chips' => ['find', 'plans']],
    ];

    private static function norm(string $s): string
    {
        $s = mb_strtolower($s);
        if (function_exists('transliterator_transliterate')) {
            $t = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $s);
            if (is_string($t)) {
                $s = $t;
            }
        } else {
            $s = strtr($s, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'ä' => 'a', 'ã' => 'a', 'á' => 'a', 'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'õ' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u', 'ç' => 'c', 'ñ' => 'n']);
        }
        return trim(preg_replace('/[^a-z0-9\- ]+/', ' ', $s) ?? '');
    }

    /**
     * @param array<int,array{role:string,content:string}> $history échanges précédents (user|assistant)
     * @param bool $useAi false = règles seules (ex. limite de questions atteinte)
     * @return array{reply:string,pros:array,chips:array,link:?array,action:?string}
     */
    public static function reply(string $question, array $history = [], bool $useAi = true): array
    {
        $base = self::rules($question);
        $provider = $useAi ? Ai::active() : null;
        if ($provider === null) {
            return $base;
        }
        $r = Ai::chat($provider, self::systemPrompt($base), array_merge(array_slice($history, -8), [['role' => 'user', 'content' => mb_substr($question, 0, 400)]]));
        if ($r['ok']) {
            $base['reply'] = mb_substr($r['text'], 0, 1500);
        }
        return $base;
    }

    /** Consignes + faits vérifiés de la plateforme : l'IA ne doit rien inventer au-delà. */
    private static function systemPrompt(array $base): string
    {
        $db = Database::connect();
        $langs = ['fr' => 'français', 'en' => 'anglais', 'pt' => 'portugais', 'es' => 'espagnol', 'ar' => 'arabe', 'mg' => 'malgache'];
        $plans = [];
        foreach ($db->query('SELECT name,cities_limit,price FROM plans WHERE active=1 ORDER BY sort')->getResultArray() as $p) {
            $plans[] = $p['name'] . ' : ' . ((int) $p['price'] === 0 ? 'gratuit' : (int) $p['cities_limit'] . ' ville(s), ' . money($p['price']));
        }
        $cities = (int) $db->query('SELECT COUNT(*) c FROM cities')->getRow()->c;
        $countries = (int) $db->query('SELECT COUNT(*) c FROM countries')->getRow()->c;
        $pros = array_map(static fn ($x) => $x['name'] . ($x['city'] !== '' ? ' (' . $x['city'] . ')' : '') . ', ' . $x['stars'] . ' étoile(s)', $base['pros']);
        $site = setting('site_name', 'Ekié-e');
        $lines = [
            'Tu es « Ekié », l\'assistant de ' . $site . ', plateforme qui met en relation des clients avec des professionnels et artisans en Afrique.',
            'Réponds toujours en ' . ($langs[cur_lang()] ?? 'français') . ', en 1 à 4 phrases courtes, ton chaleureux et simple, texte brut sans markdown ni URL.',
            'N\'invente jamais de professionnel, de prix, de ville, de délai ni de fonctionnalité : utilise uniquement les FAITS ci-dessous. Si l\'information manque, propose d\'écrire à l\'équipe ' . $site . '.',
            'Les fiches de professionnels, les liens et les boutons de suggestion s\'affichent automatiquement sous ta réponse : contente-toi de les annoncer.',
            'Refuse poliment les sujets sans rapport avec la plateforme.',
            '',
            'FAITS :',
            '- Forfaits des professionnels : ' . ($plans ? implode(' ; ', $plans) : 'non renseignés') . '.',
            '- Couverture : ' . $cities . ' villes dans ' . $countries . ' pays.',
            '- Réponse de référence du moteur interne : « ' . $base['reply'] . ' »',
            '- Professionnels trouvés pour cette question : ' . ($pros ? implode(' ; ', $pros) : 'aucun') . '.',
        ];
        $extra = trim(setting('ai_instructions', ''));
        if ($extra !== '') {
            $lines[] = '';
            $lines[] = 'CONSIGNES DE L\'ADMINISTRATEUR :';
            $lines[] = $extra;
        }
        return implode("\n", $lines);
    }

    /** Réponse calculée par les règles et la recherche dans la base (sans IA). */
    private static function rules(string $question): array
    {
        $q = ' ' . self::norm(mb_substr($question, 0, 200)) . ' ';
        $db = Database::connect();
        $l = 'name_' . cur_lang();

        // 1) Recherche d'un professionnel : métier (toutes langues) + ville éventuelle
        $prof = null;
        $best = 0;
        foreach ($db->query('SELECT id,name_fr,name_en,name_pt,name_es,name_mg,' . $l . ' AS name FROM professions WHERE status="active"')->getResultArray() as $p) {
            foreach (['name_fr', 'name_en', 'name_pt', 'name_es', 'name_mg'] as $c) {
                $n = self::norm(explode('(', $p[$c])[0]);
                $n = trim(preg_replace('#\s*/.*$#', '', $n) ?? $n);
                if (mb_strlen($n) >= 4 && str_contains($q, $n) && mb_strlen($n) > $best) {
                    $best = mb_strlen($n);
                    $prof = $p;
                }
            }
        }
        if ($prof) {
            $city = self::findCity($q);
            $sql = 'SELECT p.id,u.first_name,u.last_name,p.stars,p.rating_avg,COALESCE(ci.name,"") AS city FROM profiles p JOIN users u ON u.id=p.user_id AND u.status="active" LEFT JOIN cities ci ON ci.id=p.city_id WHERE p.visible=1 AND p.profession_id=?' . ($city ? ' AND p.city_id=?' : '') . ' ORDER BY p.verified DESC,p.stars DESC,p.rating_avg DESC LIMIT 4';
            $rows = $db->query($sql, $city ? [$prof['id'], $city['id']] : [$prof['id']])->getResultArray();
            $pros = array_map(static fn ($r) => ['name' => $r['first_name'] . ' ' . $r['last_name'], 'city' => $r['city'], 'stars' => (int) $r['stars'], 'rating' => (float) $r['rating_avg'], 'url' => base_url('pro/' . $r['id'])], $rows);
            $vars = ['prof' => $prof['name'], 'city' => $city['name'] ?? ''];
            if ($pros) {
                $txt = t($city ? 'bot.a.found_city' : 'bot.a.found', $vars + ['n' => count($pros)]);
            } else {
                $txt = t($city ? 'bot.a.none_city' : 'bot.a.none', $vars);
            }
            $link = ['label' => t('bot.see_all'), 'url' => base_url('search?prof=' . $prof['id'] . ($city ? '&city=' . $city['id'] : ''))];
            return ['reply' => $txt, 'pros' => $pros, 'chips' => self::chips(['plans', 'register']), 'link' => $link, 'action' => null];
        }

        // 2) Questions fréquentes
        $bestKey = null;
        $bestScore = 0;
        foreach (self::INTENTS as $key => $def) {
            $score = 0;
            foreach ($def['kw'] as $kw) {
                if (str_contains($q, $kw)) {
                    $score += mb_strlen(trim($kw)) + 1;
                }
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestKey = $key;
            }
        }
        if ($bestKey === null || $bestScore < 3) {
            return ['reply' => t('bot.a.fallback'), 'pros' => [], 'chips' => self::chips(['find', 'plans', 'register', 'team']), 'link' => ['label' => t('bot.human'), 'url' => base_url('messages/team')], 'action' => null];
        }
        $def = self::INTENTS[$bestKey];
        $vars = [];
        if ($bestKey === 'plans') {
            $parts = [];
            foreach ($db->query('SELECT name,cities_limit,price FROM plans WHERE active=1 ORDER BY sort')->getResultArray() as $p) {
                $parts[] = (int) $p['price'] === 0
                    ? $p['name'] . ' : ' . t('plans.free')
                    : $p['name'] . ' : ' . t('plans.cities', ['n' => (int) $p['cities_limit']]) . ' — ' . money($p['price']) . ' (' . fx_line((float) $p['price']) . ')';
            }
            $vars['list'] = "\n• " . implode("\n• ", $parts);
        } elseif ($bestKey === 'cities') {
            $vars['n'] = number_format((int) $db->query('SELECT COUNT(*) c FROM cities')->getRow()->c, 0, ',', ' ');
            $vars['c'] = (int) $db->query('SELECT COUNT(*) c FROM countries')->getRow()->c;
        }
        $link = isset($def['link']) ? ['label' => str_starts_with($def['link'][0], 'bot.') || str_contains($def['link'][0], '.') ? t($def['link'][0]) : $def['link'][0], 'url' => str_starts_with($def['link'][1], '#') ? base_url() . $def['link'][1] : base_url($def['link'][1])] : null;
        return ['reply' => t('bot.a.' . $bestKey, $vars), 'pros' => [], 'chips' => self::chips($def['chips'] ?? ['find']), 'link' => $link, 'action' => $def['action'] ?? null];
    }

    private static function findCity(string $q): ?array
    {
        $db = Database::connect();
        $w = array_values(array_filter(explode(' ', trim($q)), static fn ($x) => $x !== ''));
        $stop = ['dans', 'pour', 'avec', 'dans', 'from', 'near', 'with', 'para', 'por', 'cerca', 'proche', 'a', 'de', 'du', 'des', 'in', 'at', 'en', 'the', 'les', 'une', 'un', 'chez', 'sur'];
        $cands = [];
        for ($n = 3; $n >= 1; $n--) {
            for ($i = 0; $i + $n <= count($w); $i++) {
                $g = array_slice($w, $i, $n);
                $s = implode(' ', $g);
                if ($n === 1 && (mb_strlen($s) < 4 || in_array($s, $stop, true))) {
                    continue;
                }
                $cands[] = $s;
            }
        }
        foreach (array_slice(array_unique($cands), 0, 25) as $c) {
            $r = $db->query('SELECT id,name FROM cities WHERE name=? LIMIT 1', [$c])->getRowArray();
            if ($r) {
                return $r;
            }
        }
        return null;
    }

    /** @return array<int,string> libellés de suggestions (envoyés comme question suivante) */
    private static function chips(array $keys): array
    {
        return array_map(static fn ($k) => t('bot.c.' . $k), $keys);
    }

    public static function welcome(): array
    {
        return ['reply' => t('bot.welcome'), 'pros' => [], 'chips' => self::chips(['find', 'plans', 'register', 'pay', 'install', 'team']), 'link' => null, 'action' => null];
    }
}
