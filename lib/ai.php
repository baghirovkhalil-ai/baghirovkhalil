<?php
declare(strict_types=1);
/** AI görünməsinin ölçülməsi: AI robotlarının oxuduğu səhifələr və AI cavablarından gələn ziyarətlər. Yalnız gündəlik saylar yazılır, IP və şəxsi məlumat yox. */

const AI_BOTS = [
    'ChatGPT (istifadəçi soruşanda)' => 'ChatGPT-User',
    'ChatGPT axtarış indeksi' => 'OAI-SearchBot',
    'ChatGPT öyrənmə' => 'GPTBot',
    'Perplexity' => 'PerplexityBot|Perplexity-User',
    'Claude (istifadəçi soruşanda)' => 'Claude-User',
    'Claude axtarış indeksi' => 'Claude-SearchBot',
    'Claude öyrənmə' => 'ClaudeBot',
    'Google (Gemini, AI cavabları)' => 'Googlebot|Google-Extended|GoogleOther',
    'Bing (Copilot)' => 'bingbot',
    'Meta AI' => 'meta-externalagent|meta-externalfetcher|meta-webindexer',
    'Apple' => 'Applebot',
    'Yandex' => 'YandexBot|YandexAdditional',
];
const AI_REFS = [
    'ChatGPT' => 'chatgpt.com|chat.openai.com', 'Perplexity' => 'perplexity.ai|perplexity', 'Gemini' => 'gemini.google.com',
    'Copilot' => 'copilot.microsoft.com', 'Claude' => 'claude.ai', 'Meta AI' => 'meta.ai', 'Grok' => 'grok.com', 'DeepSeek' => 'chat.deepseek.com',
];

function ai_ref_name(string $s): string {
    foreach (AI_REFS as $n => $h) if (preg_match('~(^|//|\.)(' . str_replace('.', '\.', $h) . ')(/|$|\?|:)~i', $s)) return $n;
    return '';
}

/** Səhifə göndəriləndən sonra çağırılır, səhv olsa sayta təsir etmir. */
function ai_log(string $page): void {
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    $kind = ''; $name = '';
    foreach (AI_BOTS as $n => $re) if ($ua !== '' && preg_match('~' . $re . '~i', $ua)) { $kind = 'bot'; $name = $n; break; }
    if ($kind === '') {
        $name = ai_ref_name((string)($_SERVER['HTTP_REFERER'] ?? '')) ?: ai_ref_name((string)(is_string($_GET['utm_source'] ?? null) ? $_GET['utm_source'] : ''));
        if ($name === '') return;
        $kind = 'visit';
    }
    if (function_exists('fastcgi_finish_request')) fastcgi_finish_request(); elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
    ai_count($kind, $name, $page);
    if (random_int(1, 500) === 1) { try { q('DELETE FROM ai_hits WHERE d < (CURDATE() - INTERVAL 400 DAY)'); } catch (Throwable $e) {} }
}

/** Gündəlik sayğac. kind: bot, visit, wa (WhatsApp kliki), call (zəng kliki). */
function ai_count(string $kind, string $name, string $page): void {
    $sql = 'INSERT INTO ai_hits (d, kind, name, page, n, last_at) VALUES (CURDATE(),?,?,?,1,NOW()) ON DUPLICATE KEY UPDATE n=LEAST(n+1, 100000), last_at=NOW()';
    $a = [$kind, $name, mb_substr($page, 0, 120)];
    try { q($sql, $a); }
    catch (Throwable $e) { try { ai_schema(); q($sql, $a); } catch (Throwable $e) { error_log('ai_log: ' . $e->getMessage()); } }
}

function ai_schema(): void {
    q("CREATE TABLE IF NOT EXISTS ai_hits (d DATE NOT NULL, kind VARCHAR(8) NOT NULL, name VARCHAR(60) NOT NULL, page VARCHAR(120) NOT NULL, n INT UNSIGNED NOT NULL DEFAULT 0, last_at DATETIME NOT NULL,
      PRIMARY KEY (d, kind, name, page), KEY idx_kind (kind, d)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}
