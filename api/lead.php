<?php
declare(strict_types=1);
/**
 * Saytdakı formalardan (brief, marketinq testi, kurs qeydiyyatı, əlaqə) gələn müraciətləri qəbul edir.
 * POST JSON və ya form-data. Cavab: {"ok":true}
 */
require dirname(__DIR__) . '/lib/bootstrap.php';
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

function out(int $code, array $body): never { http_response_code($code); echo json_encode($body, JSON_UNESCAPED_UNICODE); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(405, ['ok' => false]);
// Yalnız öz saytımızdan
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && !preg_match('~^https://(www\.)?baghirovkhalil\.com$~', $origin)) out(403, ['ok' => false]);
if (!bk_installed()) out(503, ['ok' => false]);

$raw = file_get_contents('php://input', false, null, 0, 20000) ?: '';
$in = json_decode($raw, true);
if (!is_array($in)) $in = $_POST;

$str = function (string $k, int $max = 190) use ($in): string {
    $v = $in[$k] ?? '';
    if (is_array($v)) $v = implode(', ', array_map('strval', $v));
    $v = trim(preg_replace('~[\x00-\x08\x0B\x0C\x0E-\x1F]~u', '', (string)$v));
    return mb_substr($v, 0, $max);
};

// Bot tələsi: gizli sahə doldurulubsa, sakitcə qəbul edilmiş kimi cavab ver
if ($str('website') !== '') out(200, ['ok' => true]);

$type = $str('type', 20);
if (!in_array($type, ['brief', 'test', 'course', 'contact'], true)) out(422, ['ok' => false, 'error' => 'type']);

$ip = client_ip();
try {
    $recent = (int)q('SELECT COUNT(*) FROM leads WHERE ip=? AND created_at > (NOW() - INTERVAL 1 HOUR)', [$ip])->fetchColumn();
    if ($recent >= 15) out(429, ['ok' => false]);

    $lang = $str('lang', 2);
    if (!in_array($lang, ['az', 'en', 'ru', 'tr', 'de'], true)) $lang = 'az';
    $score = $in['score'] ?? null;
    $score = is_numeric($score) ? max(0, min(100, (int)$score)) : null;
    $row = [
        'type' => $type, 'name' => $str('name'), 'phone' => $str('phone', 60), 'email' => $str('email'),
        'business' => $str('business', 255), 'service' => $str('service', 255), 'sector' => $str('sector', 120),
        'goal' => $str('goal'), 'start_when' => $str('when', 120), 'course' => $str('course'), 'score' => $score,
        'message' => $str('message', 2000), 'lang' => $lang, 'page' => $str('page', 255),
        'referrer' => $str('referrer', 255), 'utm_source' => $str('utm_source', 120), 'utm_medium' => $str('utm_medium', 120),
        'utm_campaign' => $str('utm_campaign'), 'ip' => $ip, 'user_agent' => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
    ];
    if ($row['email'] !== '' && !filter_var($row['email'], FILTER_VALIDATE_EMAIL)) $row['email'] = '';
    $cols = array_keys($row);
    q('INSERT INTO leads (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($row));
    $id = (int)db()->lastInsertId();
} catch (Throwable $e) {
    error_log('lead: ' . $e->getMessage());
    out(500, ['ok' => false]);
}

// E-poçt bildirişi (yalnız əlaqə məlumatı olan müraciətlər üçün)
if ($row['name'] !== '' || $row['phone'] !== '' || $row['email'] !== '') {
    $to = setting('notify_email', 'info@baghirovkhalil.com');
    $labels = ['brief' => 'Layihə müraciəti', 'test' => 'Marketinq testi', 'course' => 'Kurs qeydiyyatı', 'contact' => 'Əlaqə formu'];
    $lines = [];
    foreach (['name' => 'Ad', 'phone' => 'Telefon', 'email' => 'E-poçt', 'business' => 'Biznes', 'service' => 'Xidmət', 'sector' => 'Sahə', 'goal' => 'Məqsəd', 'start_when' => 'Başlama', 'course' => 'Kurs', 'score' => 'Test nəticəsi', 'message' => 'Qeyd', 'page' => 'Səhifə', 'utm_source' => 'UTM source', 'utm_campaign' => 'UTM campaign'] as $k => $l) {
        if ($row[$k] !== '' && $row[$k] !== null) $lines[] = $l . ': ' . $row[$k];
    }
    $lines[] = '';
    $lines[] = 'Admin panel: ' . BK_SITE . '/admin/lead?id=' . $id;
    $subject = '=?UTF-8?B?' . base64_encode('Yeni müraciət: ' . $labels[$type] . ($row['name'] ? ' — ' . $row['name'] : '')) . '?=';
    $headers = "From: Sayt <info@baghirovkhalil.com>\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\nMIME-Version: 1.0";
    if ($row['email'] !== '') $headers .= "\r\nReply-To: " . $row['email'];
    @mail($to, $subject, implode("\n", $lines), $headers, '-finfo@baghirovkhalil.com');
}

out(200, ['ok' => true, 'id' => $id]);
