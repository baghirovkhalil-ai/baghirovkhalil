<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

const LEAD_TYPES = ['brief' => 'Layihə müraciəti', 'test' => 'Marketinq testi', 'course' => 'Kurs qeydiyyatı', 'contact' => 'Əlaqə', 'chat' => 'AI köməkçi'];
const LEAD_STATUS = ['new' => 'Yeni', 'contacted' => 'Əlaqə saxlanılıb', 'qualified' => 'Danışıqda', 'won' => 'Müştəri oldu', 'lost' => 'Alınmadı'];
const LANGS = ['az' => 'AZ', 'en' => 'EN', 'ru' => 'RU', 'tr' => 'TR', 'de' => 'DE'];

function ico(string $n): string {
    $p = [
        'home' => '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
        'inbox' => '<path d="M4 4h16v10h-5l-1 3h-4l-1-3H4z"/><path d="M4 14v6h16v-6"/>',
        'eye' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'chat' => '<path d="M21 12a8 8 0 0 1-8 8H4l2-3a8 8 0 1 1 15-5z"/><path d="M9 11h.01M13 11h.01M17 11h.01"/>',
        'cap' => '<path d="m2 9 10-5 10 5-10 5z"/><path d="M6 11v5c3 2 9 2 12 0v-5"/>',
        'doc' => '<path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6M9 13h8M9 17h8"/>',
        'type' => '<path d="M4 7V4h16v3M9 20h6M12 4v16"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'cog' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'out' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'ext' => '<path d="M14 3h7v7M10 14 21 3M21 14v7H3V3h7"/>',
        'wa' => '<path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2z"/>',
    ][$n] ?? '';
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

function admin_header(string $title, string $active = ''): void {
    $u = current_user();
    $newLeads = 0;
    try { $newLeads = (int)q("SELECT COUNT(*) FROM leads WHERE status='new'")->fetchColumn(); } catch (Throwable $e) {}
    $nav = [
        ['index', 'home', 'Panel'],
        ['leads', 'inbox', 'Müraciətlər'],
        ['chats', 'chat', 'AI köməkçi'],
        ['ai-gorunme', 'eye', 'AI-da görünmə'],
        ['courses', 'cap', 'Kurs qeydiyyatları'],
        ['posts', 'doc', 'Bloq və dərslər'],
        ['texts', 'type', 'Sayt mətnləri'],
        ['portfolio', 'grid', 'Portfolio'],
        ['settings', 'cog', 'Ayarlar'],
    ];
    echo '<!doctype html><html lang="az"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex, nofollow"><meta name="csrf" content="' . h(csrf_token()) . '"><title>' . h($title) . ' · Admin</title>'
        . '<link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml"><link rel="stylesheet" href="/admin/assets/admin.css?v=1"></head><body>';
    echo '<div class="app"><aside class="side"><a class="logo" href="/admin/"><span class="mk">XB</span><span><b>Admin panel</b><small>baghirovkhalil.com</small></span></a><nav>';
    foreach ($nav as [$k, $i, $l]) {
        echo '<a href="/admin/' . ($k === 'index' ? '' : $k) . '"' . ($active === $k ? ' class="on"' : '') . '>' . ico($i) . '<span>' . h($l) . '</span>'
            . ($k === 'leads' && $newLeads ? '<em>' . $newLeads . '</em>' : '') . '</a>';
    }
    echo '</nav><div class="side-f"><a href="/" target="_blank" rel="noopener">' . ico('ext') . '<span>Sayta bax</span></a>'
        . '<form method="post" action="/admin/logout">' . csrf_field() . '<button type="submit">' . ico('out') . '<span>Çıxış</span></button></form>'
        . ($u ? '<small class="who">' . h($u['email']) . '</small>' : '') . '</div></aside><main class="main">';
    if ($f = flash()) echo '<div class="flash ' . h($f[0]) . '">' . h($f[1]) . '</div>';
}

function admin_footer(): void {
    echo '</main></div><script src="/admin/assets/admin.js?v=1"></script></body></html>';
}

function badge(string $status): string {
    return '<span class="badge st-' . h($status) . '">' . h(LEAD_STATUS[$status] ?? $status) . '</span>';
}

function wa_link(string $phone, string $text = ''): string {
    $d = preg_replace('~\D~', '', $phone);
    if ($d === '') return '';
    if (strlen($d) === 10 && $d[0] === '0') $d = '994' . substr($d, 1);
    elseif (strlen($d) === 9) $d = '994' . $d;
    return 'https://wa.me/' . $d . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

function dt(?string $s): string { return $s ? date('d.m.Y H:i', strtotime($s)) : ''; }

/** Şəkil yükləmə: yalnız jpg/png/webp/gif, maks. 8 MB; mümkünsə webp-ə çevrilir və 1600px-ə kiçildilir. */
function handle_upload(array $f): string {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('Fayl yüklənmədi.');
    if ($f['size'] > 8 * 1024 * 1024) throw new RuntimeException('Fayl 8 MB-dan böyükdür.');
    $info = @getimagesize($f['tmp_name']);
    $map = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
    if (!$info || !isset($map[$info[2]])) throw new RuntimeException('Yalnız JPG, PNG, WEBP və GIF şəkillər qəbul olunur.');
    if (!is_dir(BK_UPLOADS) && !mkdir(BK_UPLOADS, 0755, true)) throw new RuntimeException('Yükləmə qovluğu yaradılmadı.');
    $base = date('Ymd') . '-' . bin2hex(random_bytes(5));
    $ext = $map[$info[2]];
    if ($ext !== 'gif' && function_exists('imagewebp')) {
        $src = match ($ext) { 'jpg' => @imagecreatefromjpeg($f['tmp_name']), 'png' => @imagecreatefrompng($f['tmp_name']), 'webp' => @imagecreatefromwebp($f['tmp_name']) };
        if ($src) {
            $w = imagesx($src); $hgt = imagesy($src);
            if ($w > 1600) { $nh = (int)round($hgt * 1600 / $w); $dst = imagecreatetruecolor(1600, $nh); imagealphablending($dst, false); imagesavealpha($dst, true); imagecopyresampled($dst, $src, 0, 0, 0, 0, 1600, $nh, $w, $hgt); imagedestroy($src); $src = $dst; }
            else { imagepalettetotruecolor($src); imagealphablending($src, false); imagesavealpha($src, true); }
            $name = $base . '.webp';
            if (imagewebp($src, BK_UPLOADS . '/' . $name, 82)) { imagedestroy($src); return media_url($name); }
            imagedestroy($src);
        }
    }
    $name = $base . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], BK_UPLOADS . '/' . $name)) throw new RuntimeException('Fayl saxlanmadı.');
    return media_url($name);
}
