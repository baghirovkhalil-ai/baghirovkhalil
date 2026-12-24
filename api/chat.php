<?php
declare(strict_types=1);
/** AI köməkçinin ünvanı. POST JSON: {sid,text,lang,page,eu} və ya {sid,lead:{name,phone}}. Cavab: {ok,sid,text,form,lead} */
require dirname(__DIR__) . '/lib/bootstrap.php';
require dirname(__DIR__) . '/lib/chat.php';
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
function out(int $code, array $body): never { http_response_code($code); echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(405, ['ok' => false]);
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && !preg_match('~^https://(www\.)?baghirovkhalil\.com$~', $origin)) out(403, ['ok' => false]);
if (!bk_installed()) out(503, ['ok' => false]);
$in = json_decode(file_get_contents('php://input', false, null, 0, 12000) ?: '', true);
if (!is_array($in)) out(400, ['ok' => false]);
$str = function ($v, int $max = 190): string { return is_scalar($v) ? mb_substr(trim((string)preg_replace('~[\x00-\x08\x0B\x0C\x0E-\x1F]~u', '', (string)$v)), 0, $max) : ''; };

$lang = $str($in['lang'] ?? '', 2); if (!isset(CHAT_LANGS[$lang])) $lang = 'az';
$page = trim((string)preg_replace('~\.html$~', '', $str($in['page'] ?? '')), '/');
if (!preg_match('~^[a-z0-9][a-z0-9/_-]*$~', $page) || !is_file(BK_ROOT . '/' . $page . '.html')) $page = 'index';
$src = is_array($in['src'] ?? null) ? $in['src'] : [];
$meta = ['page' => BK_SITE . '/' . ($page === 'index' ? '' : $page), 'referrer' => $str($src['referrer'] ?? '', 255), 'utm_source' => $str($src['utm_source'] ?? '', 120), 'utm_medium' => $str($src['utm_medium'] ?? '', 120), 'utm_campaign' => $str($src['utm_campaign'] ?? '')];
$ipH = substr(hash_hmac('sha256', client_ip(), (string)(bk_config()['secret'] ?? 'x')), 0, 16);

try {
    chat_schema();
    if (setting('chat_on', '1') !== '1') out(503, ['ok' => false]);
    $sid = $str($in['sid'] ?? '', 32);
    $sess = preg_match('~^[a-f0-9]{32}$~', $sid) ? q('SELECT * FROM chat_sessions WHERE sid=? AND last_at > (NOW() - INTERVAL 1 DAY)', [$sid])->fetch() : false;

    // Limit: bir ünvandan 10 dəqiqədə 20, gündə 80 mesaj
    $c10 = (int)q("SELECT COUNT(*) FROM chat_msgs WHERE ip_h=? AND role='user' AND created_at > (NOW() - INTERVAL 10 MINUTE)", [$ipH])->fetchColumn();
    $cd = (int)q("SELECT COUNT(*) FROM chat_msgs WHERE ip_h=? AND role='user' AND created_at > (NOW() - INTERVAL 1 DAY)", [$ipH])->fetchColumn();
    if ($c10 >= 20 || $cd >= 80) out(429, ['ok' => false, 'error' => 'limit']);

    if (!$sess) {
        $sid = bin2hex(random_bytes(16));
        q('INSERT INTO chat_sessions (sid,lang,page) VALUES (?,?,?)', [$sid, $lang, $page]);
        $sess = ['sid' => $sid, 'lead_id' => null, 'n' => 0];
        if (random_int(1, 40) === 1) {
            q('DELETE FROM chat_msgs WHERE created_at < (NOW() - INTERVAL 90 DAY)');
            q('DELETE FROM chat_sessions WHERE last_at < (NOW() - INTERVAL 90 DAY)');
        }
    }

    // 1) Ad və telefon formu
    if (is_array($in['lead'] ?? null)) {
        $l = $in['lead'];
        if ($str($l['website'] ?? '') !== '') out(200, ['ok' => true, 'sid' => $sid]);
        $phone = $str($l['phone'] ?? '', 60);
        if (strlen((string)preg_replace('~\D~', '', $phone)) < 7) out(422, ['ok' => false, 'error' => 'phone']);
        $n = (int)q('SELECT COUNT(*) FROM leads WHERE ip=? AND created_at > (NOW() - INTERVAL 1 HOUR)', [client_ip()])->fetchColumn();
        if ($n >= 15) out(429, ['ok' => false, 'error' => 'limit']);
        q("INSERT INTO chat_msgs (sid,role,text,mode,ip_h) VALUES (?,'user','[Ad və telefon formu dolduruldu]','form',?)", [$sid, $ipH]);
        chat_lead($sid, ['name' => $str($l['name'] ?? ''), 'phone' => $phone, 'email' => ''] + $meta);
        out(200, ['ok' => true, 'sid' => $sid, 'lead' => true]);
    }

    // 2) Sual
    $raw = $str($in['text'] ?? '', 800);
    if ($raw === '') out(422, ['ok' => false]);
    [$text, $phone, $email] = chat_redact($raw);
    $newLead = false;
    q("INSERT INTO chat_msgs (sid,role,text,ip_h) VALUES (?,'user',?,?)", [$sid, $text, $ipH]);
    if ($phone !== '' || $email !== '') { chat_lead($sid, ['name' => '', 'phone' => mb_substr($phone, 0, 60), 'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? mb_substr($email, 0, 190) : ''] + $meta); $newLead = true; $sess['lead_id'] = 1; }

    $cfg = ai_config(); $paid = !empty($cfg['paid']);
    $today = (int)q("SELECT COUNT(*) FROM chat_msgs WHERE mode='ai' AND created_at > (NOW() - INTERVAL 1 DAY)")->fetchColumn();
    // Google qaydası: pulsuz plan Aİ, Böyük Britaniya və İsveçrə ziyarətçiləri üçün işlədilə bilməz
    $useAi = !empty($cfg['key']) && ($paid || empty($in['eu'])) && $today < ($paid ? 3000 : 480);

    $reply = null; $form = false; $na = false; $mode = 'local';
    if ($useAi) {
        $hist = array_reverse(q("SELECT role,text FROM chat_msgs WHERE sid=? AND mode<>'form' ORDER BY id DESC LIMIT 12", [$sid])->fetchAll());
        $contents = []; $prevUser = '';
        foreach ($hist as $i => $m) {
            $r = $m['role'] === 'user' ? 'user' : 'model';
            if ($r === 'user' && $i < count($hist) - 1) $prevUser = $m['text'];
            $k = count($contents) - 1;
            if ($k >= 0 && $contents[$k]['role'] === $r) $contents[$k]['parts'][0]['text'] .= "\n" . $m['text'];
            elseif ($k >= 0 || $r === 'user') $contents[] = ['role' => $r, 'parts' => [['text' => $m['text']]]];
        }
        $q = mb_strlen($text) < 60 ? $text . ' ' . mb_substr($prevUser, 0, 200) : $text;
        $err = null;
        $reply = chat_ai(chat_system($lang, $page, chat_search($q, $lang, $page), (bool)$sess['lead_id']), $contents, $err);
        if ($reply !== null) {
            $mode = 'ai';
            $form = str_contains($reply, '[[FORM]]'); $na = str_contains($reply, '[[NA]]');
            $reply = trim((string)preg_replace('~\s*\[\[[A-Z]+\]\]\s*~', "\n", $reply));
            $reply = mb_substr(chat_links($reply), 0, 3000);
            if ($reply === '') $reply = null;
        }
        if ($reply === null) setting_set('chat_error', date('d.m.Y H:i') . ' · ' . $err);
    }
    if ($reply === null) { $mode = 'local'; [$reply, $form, $na] = chat_local($text, $lang, $page); }
    if ($sess['lead_id']) $form = false;

    q("INSERT INTO chat_msgs (sid,role,text,mode,na) VALUES (?,'bot',?,?,?)", [$sid, $reply, $mode, $na ? 1 : 0]);
    q('UPDATE chat_sessions SET n=n+1, last_at=NOW(), lang=? WHERE sid=?', [$lang, $sid]);
    out(200, ['ok' => true, 'sid' => $sid, 'text' => $reply, 'form' => $form, 'lead' => $newLead, 'mode' => $mode]);
} catch (Throwable $e) {
    error_log('chat: ' . $e->getMessage());
    out(500, ['ok' => false]);
}
