<?php
declare(strict_types=1);
require dirname(__DIR__) . '/lib/admin_ui.php';
header('Content-Type: application/json; charset=UTF-8');
if (!bk_installed() || !current_user()) { http_response_code(401); echo '{"ok":false,"error":"Giriş tələb olunur"}'; exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
csrf_check();
try {
    echo json_encode(['ok' => true, 'url' => handle_upload($_FILES['image'] ?? [])]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
