<?php
declare(strict_types=1);
/**
 * Saytın bütün səhifələri bu fayldan keçir: statik HTML faylı oxunur, admin paneldəki
 * dəyişikliklər (mətnlər, portfolio, yazılar) tətbiq olunur. Baza işləməsə, fayl olduğu kimi göstərilir.
 */
require __DIR__ . '/lib/bootstrap.php';

$page = trim((string)($_GET['p'] ?? 'index'), '/');
if ($page === '') $page = 'index';
if (!preg_match('~^[a-z0-9][a-z0-9/_-]*$~', $page) || str_contains($page, '..') || preg_match('~^(lib|admin|api)(/|$)~', $page)) not_found();

$file = BK_ROOT . '/' . $page . '.html';
if (is_dir(BK_ROOT . '/' . $page) && !is_file($file)) $file = BK_ROOT . '/' . $page . '/index.html';
$hasFile = is_file($file);

$html = null;
if (bk_installed()) {
    try {
        require __DIR__ . '/lib/cms.php';
        $post = find_post($page);
        if ($post && $post['source'] === 'db') {
            if ($post['status'] !== 'published' && !preview_allowed()) not_found();
            if (!$hasFile) $html = render_db_post($post);
        } elseif ($post && $post['source'] === 'static' && $post['status'] !== 'published' && !preview_allowed()) {
            not_found();
        }
        if ($html === null) {
            if (!$hasFile) not_found();
            $html = file_get_contents($file);
            if ($post && $post['source'] === 'static' && $post['edited']) $html = render_edited_static($html, $post);
            $html = apply_text_overrides($html);
            $html = apply_post_lists($html, $page);
            $html = apply_portfolio($html, lang_of_path($page));
        }
    } catch (Throwable $e) {
        error_log('render: ' . $e->getMessage());
        $html = null;
    }
}
if ($html === null) {
    if (!$hasFile) not_found();
    $html = file_get_contents($file);
}

header('Content-Type: text/html; charset=UTF-8');
header(!empty($_GET['preview']) ? 'Cache-Control: no-store' : 'Cache-Control: public, max-age=120');
// Səhifənin altındakı il hər yanvar özü yenilənir (Bakı vaxtı)
$html = preg_replace('~© 20\d\d (?=Khalil|Xəlil|Халил)~u', '© ' . (new DateTime('now', new DateTimeZone('Asia/Baku')))->format('Y') . ' ', $html) ?? $html;
echo $html;
if (bk_installed() && empty($_GET['preview'])) { require_once __DIR__ . '/lib/ai.php'; ai_log($page); }

function preview_allowed(): bool {
    // Qaralamalara yalnız admin girişi olan brauzer baxa bilər (girişdə qoyulan bk_prev kukisi)
    if (empty($_GET['preview'])) return false;
    $sec = (string)(bk_config()['secret'] ?? '');
    $ok = $sec !== '' && !empty($_COOKIE['bk_prev']) && hash_equals(hash_hmac('sha256', 'preview', $sec), (string)$_COOKIE['bk_prev']);
    if ($ok) header('X-Robots-Tag: noindex');
    return $ok;
}

function not_found(): never {
    http_response_code(404);
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-cache');
    readfile(BK_ROOT . '/404.html');
    exit;
}
