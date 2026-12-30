<?php
declare(strict_types=1);
/** AI cavabından (ChatGPT, Claude və s.) gələn ziyarətçinin WhatsApp və ya zəng kliki. Yalnız gündəlik say yazılır, IP və şəxsi məlumat yox. */
require dirname(__DIR__) . '/lib/bootstrap.php';
require dirname(__DIR__) . '/lib/ai.php';
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
if (!preg_match('~^https://(www\.)?baghirovkhalil\.com$~', (string)($_SERVER['HTTP_ORIGIN'] ?? ''))) { http_response_code(403); exit; }
if (!bk_installed()) { http_response_code(503); exit; }
$in = json_decode(file_get_contents('php://input', false, null, 0, 2000) ?: '', true);
$s = fn(string $k): string => is_array($in) && is_string($in[$k] ?? null) ? $in[$k] : '';
$name = ai_ref_name($s('src'));
$page = trim($s('page'), '/');
if ($page === '') $page = 'index';
if ($name === '' || !in_array($s('act'), ['wa', 'call'], true) || strlen($page) > 120 || !preg_match('~^[a-z0-9/-]+$~', $page)
    || !(is_file(dirname(__DIR__) . "/$page.html") || is_file(dirname(__DIR__) . "/$page/index.html") || preg_match('~^((en|ru|tr|de)/)?(bloq|dersler)/[a-z0-9-]+$~', $page))) { http_response_code(422); exit; }
ai_count($s('act'), $name, $page);
http_response_code(204);
