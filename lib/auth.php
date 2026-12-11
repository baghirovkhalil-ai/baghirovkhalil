<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

function admin_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('bk_admin');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/admin', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']);
    session_start();
    // 8 saat aktivlik olmasa sessiya bitir
    if (isset($_SESSION['seen']) && time() - $_SESSION['seen'] > 8 * 3600) { $_SESSION = []; session_regenerate_id(true); }
    $_SESSION['seen'] = time();
}

function csrf_token(): string {
    admin_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . h(csrf_token()) . '">'; }
function csrf_check(): void {
    admin_session();
    $t = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '';
    if (!is_string($t) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $t)) {
        http_response_code(403); exit('Təhlükəsizlik yoxlaması alınmadı. Səhifəni yeniləyib yenidən cəhd edin.');
    }
}

function current_user(): ?array {
    admin_session();
    if (empty($_SESSION['uid'])) return null;
    static $u = null;
    if ($u === null) $u = q('SELECT id,email,name FROM users WHERE id=?', [$_SESSION['uid']])->fetch() ?: null;
    return $u;
}

function require_login(): array {
    if (!bk_installed()) { header('Location: /admin/install'); exit; }
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');
    header('X-Frame-Options: DENY');
    $u = current_user();
    if (!$u) { header('Location: /admin/login'); exit; }
    return $u;
}

function login_blocked(string $ip): bool {
    // 1) Bir IP-dən 15 dəqiqədə 5 uğursuz cəhd
    $n = (int)q('SELECT COUNT(*) FROM login_attempts WHERE ip=? AND ok=0 AND created_at > (NOW() - INTERVAL 15 MINUTE)', [$ip])->fetchColumn();
    if ($n >= 5) return true;
    // 2) Bütün IP-lərdən cəmi 15 dəqiqədə 30 uğursuz cəhd (çox IP-dən paylanmış şifrə sınamasına qarşı)
    $all = (int)q('SELECT COUNT(*) FROM login_attempts WHERE ok=0 AND created_at > (NOW() - INTERVAL 15 MINUTE)')->fetchColumn();
    return $all >= 30;
}

function attempt_login(string $email, string $pass): bool {
    $ip = client_ip();
    if (login_blocked($ip)) return false;
    $u = q('SELECT * FROM users WHERE email=?', [mb_strtolower(trim($email))])->fetch();
    $ok = $u && password_verify($pass, $u['pass_hash']);
    q('INSERT INTO login_attempts (ip, ok) VALUES (?,?)', [$ip, $ok ? 1 : 0]);
    if (random_int(1, 50) === 1) q('DELETE FROM login_attempts WHERE created_at < (NOW() - INTERVAL 30 DAY)');
    if (!$ok) { usleep(400000); return false; }
    if (password_needs_rehash($u['pass_hash'], PASSWORD_DEFAULT)) q('UPDATE users SET pass_hash=? WHERE id=?', [password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
    admin_session();
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    q('UPDATE users SET last_login=NOW() WHERE id=?', [$u['id']]);
    setcookie('bk_prev', hash_hmac('sha256', 'preview', (string)(bk_config()['secret'] ?? '')), ['expires' => 0, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    return true;
}

function logout(): void {
    admin_session();
    $_SESSION = [];
    session_destroy();
    setcookie('bk_prev', '', ['expires' => 1, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
}

function flash(?string $msg = null, string $type = 'ok'): ?array {
    admin_session();
    if ($msg !== null) { $_SESSION['flash'] = [$type, $msg]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}

function redirect(string $to): never { header('Location: ' . $to); exit; }
