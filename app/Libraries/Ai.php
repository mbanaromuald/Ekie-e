<?php

namespace App\Libraries;

/**
 * Fournisseurs d'IA du chatbot (Anthropic Claude, Groq), choisis et paramétrés dans Admin › Assistant IA.
 * Réglages (table settings) : ai_provider (rules|anthropic|groq), ai_{fournisseur}_key, ai_{fournisseur}_model,
 * ai_temperature, ai_max_tokens, ai_instructions. Une clé absente de la base peut venir du .env
 * (ANTHROPIC_API_KEY / GROQ_API_KEY).
 */
class Ai
{
    public const PROVIDERS = [
        'anthropic' => [
            'label'  => 'Anthropic (Claude)',
            'url'    => 'https://api.anthropic.com/v1/messages',
            'env'    => 'ANTHROPIC_API_KEY',
            'model'  => 'claude-haiku-5-5',
            'models' => ['claude-haiku-5-5', 'claude-sonnet-5-5', 'claude-opus-5-5'],
            'console' => 'https://console.anthropic.com/settings/keys',
        ],
        'groq' => [
            'label'  => 'Groq',
            'url'    => 'https://api.groq.com/openai/v1/chat/completions',
            'env'    => 'GROQ_API_KEY',
            'model'  => 'llama-3.3-70b-versatile',
            'models' => ['llama-3.3-70b-versatile', 'llama-3.1-8b-instant', 'openai/gpt-oss-120b', 'openai/gpt-oss-20b'],
            'console' => 'https://console.groq.com/keys',
        ],
    ];

    /** Fournisseur actif, ou null si le chatbot reste sur ses règles internes (ou si la clé manque). */
    public static function active(): ?string
    {
        $p = setting('ai_provider', 'rules');
        return isset(self::PROVIDERS[$p]) && self::key($p) !== '' ? $p : null;
    }

    public static function key(string $p): string
    {
        $k = trim(setting('ai_' . $p . '_key', ''));
        return $k !== '' ? $k : trim((string) (getenv(self::PROVIDERS[$p]['env']) ?: ''));
    }

    public static function model(string $p): string
    {
        $m = trim(setting('ai_' . $p . '_model', ''));
        return $m !== '' ? $m : self::PROVIDERS[$p]['model'];
    }

    /** « sk-…a1b2 » : pour montrer qu'une clé est enregistrée sans l'afficher. */
    public static function mask(string $k): string
    {
        return $k === '' ? '' : mb_substr($k, 0, 4) . '…' . mb_substr($k, -4);
    }

    /**
     * Envoie une conversation au fournisseur.
     * @param array<int,array{role:string,content:string}> $messages rôles user|assistant, le dernier est user
     * @return array{ok:bool,text:string,error:string,ms:int,model:string}
     */
    public static function chat(string $provider, string $system, array $messages): array
    {
        $model = self::model($provider);
        $key = self::key($provider);
        $out = ['ok' => false, 'text' => '', 'error' => '', 'ms' => 0, 'model' => $model];
        if (! isset(self::PROVIDERS[$provider]) || $key === '') {
            $out['error'] = 'Clé API manquante';
            return $out;
        }
        if (! function_exists('curl_init')) {
            $out['error'] = 'Extension PHP cURL absente';
            return $out;
        }
        $temp = max(0.0, min(1.0, (float) setting('ai_temperature', '0.4')));
        $max = max(64, min(2048, (int) setting('ai_max_tokens', '400')));
        $messages = self::alternate($messages);

        if ($provider === 'anthropic') {
            $headers = ['Content-Type: application/json', 'x-api-key: ' . $key, 'anthropic-version: 2023-06-01'];
            $body = ['model' => $model, 'max_tokens' => $max, 'temperature' => $temp, 'system' => $system, 'messages' => $messages];
        } else {
            $headers = ['Content-Type: application/json', 'Authorization: Bearer ' . $key];
            $body = ['model' => $model, 'max_completion_tokens' => $max, 'temperature' => $temp, 'messages' => array_merge([['role' => 'system', 'content' => $system]], $messages)];
        }

        $t0 = microtime(true);
        $ch = curl_init(self::PROVIDERS[$provider]['url']);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE), CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_TIMEOUT => 25, CURLOPT_HTTPHEADER => $headers]);
        $res = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $cerr = curl_error($ch);
        curl_close($ch);
        $out['ms'] = (int) round((microtime(true) - $t0) * 1000);

        $j = is_string($res) ? json_decode($res, true) : null;
        if ($res === false || $http >= 300 || ! is_array($j)) {
            $msg = is_array($j) ? (string) ($j['error']['message'] ?? $j['error']['type'] ?? '') : '';
            $out['error'] = 'HTTP ' . $http . ($msg !== '' ? ' — ' . $msg : ($cerr !== '' ? ' — ' . $cerr : ''));
            log_message('error', 'Assistant IA (' . $provider . ') : ' . $out['error']);
            return $out;
        }
        $text = $provider === 'anthropic'
            ? implode('', array_map(static fn ($b) => ($b['type'] ?? '') === 'text' ? (string) $b['text'] : '', $j['content'] ?? []))
            : (string) ($j['choices'][0]['message']['content'] ?? '');
        $text = trim(preg_replace('/<think>.*?<\/think>/s', '', $text) ?? $text);
        $out['ok'] = $text !== '';
        $out['text'] = $text;
        $out['error'] = $text === '' ? 'Réponse vide' : '';
        return $out;
    }

    /** Les deux API exigent : premier message « user », rôles alternés. */
    private static function alternate(array $messages): array
    {
        $r = [];
        foreach ($messages as $m) {
            $role = ($m['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
            $txt = trim((string) ($m['content'] ?? ''));
            if ($txt === '' || ($r === [] && $role === 'assistant')) {
                continue;
            }
            if ($r !== [] && end($r)['role'] === $role) {
                $r[count($r) - 1]['content'] .= "\n" . $txt;
            } else {
                $r[] = ['role' => $role, 'content' => $txt];
            }
        }
        return $r;
    }
}
