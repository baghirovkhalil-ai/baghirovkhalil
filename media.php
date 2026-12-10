<?php
declare(strict_types=1);
// Admin paneldən yüklənən şəkilləri veb qovluğundan kənardan verir (deploy zamanı silinmir).
require __DIR__ . '/lib/bootstrap.php';
$f = basename((string)($_GET['f'] ?? ''));
$types = ['webp' => 'image/webp', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'svg' => 'image/svg+xml'];
$ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
$path = BK_UPLOADS . '/' . $f;
if ($f === '' || !isset($types[$ext]) || !preg_match('~^[A-Za-z0-9._-]+$~', $f) || !is_file($path)) { http_response_code(404); exit; }
header('Content-Type: ' . $types[$ext]);
header('Content-Length: ' . filesize($path));
header('Cache-Control: public, max-age=2592000, immutable');
header('X-Content-Type-Options: nosniff');
if ($ext === 'svg') header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'");
readfile($path);
