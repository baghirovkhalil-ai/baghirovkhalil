<?php
declare(strict_types=1);
require dirname(__DIR__) . '/lib/admin_ui.php';
require dirname(__DIR__) . '/lib/cms.php';
$u = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = (string)($_POST['a'] ?? '');
    if ($a === 'notify') {
        $e = trim((string)($_POST['notify_email'] ?? ''));
        if ($e !== '' && !filter_var($e, FILTER_VALIDATE_EMAIL)) flash('E-poçt düzgün deyil.', 'err');
        else { setting_set('notify_email', $e); flash('Bildiriş ünvanı yadda saxlanıldı.'); }
    } elseif ($a === 'test_mail') {
        $to = setting('notify_email', 'info@baghirovkhalil.com');
        $ok = @mail($to, '=?UTF-8?B?' . base64_encode('Test: admin panel bildirişi') . '?=', "Bu test məktubudur. Saytdan müraciət gələndə belə məktub alacaqsınız.\n\n" . BK_SITE . '/admin/', "From: Sayt <info@baghirovkhalil.com>\r\nContent-Type: text/plain; charset=UTF-8\r\nMIME-Version: 1.0", '-finfo@baghirovkhalil.com');
        flash($ok ? "Test məktubu göndərildi: $to" : 'Məktub göndərilmədi (server mail funksiyası xəta verdi).', $ok ? 'ok' : 'err');
    } elseif ($a === 'password') {
        $row = q('SELECT pass_hash FROM users WHERE id=?', [$u['id']])->fetch();
        $new = (string)($_POST['new'] ?? '');
        if (!password_verify((string)($_POST['current'] ?? ''), $row['pass_hash'])) flash('Hazırkı şifrə yanlışdır.', 'err');
        elseif (mb_strlen($new) < 10) flash('Yeni şifrə ən azı 10 simvol olmalıdır.', 'err');
        elseif ($new !== (string)($_POST['new2'] ?? '')) flash('Yeni şifrələr eyni deyil.', 'err');
        else { q('UPDATE users SET pass_hash=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]); flash('Şifrə dəyişdirildi.'); }
    } elseif ($a === 'import') {
        [$added, $skipped] = import_static_posts();
        flash("$added yeni statik yazı idxal olundu ($skipped artıq var idi).");
    } elseif ($a === 'scan') {
        flash(scan_text_blocks() . ' mətn bloku yeniləndi.');
    }
    redirect('/admin/settings');
}
admin_header('Ayarlar', 'settings');
?>
<h1>Ayarlar</h1><p class="sub">Bildirişlər, şifrə və texniki əməliyyatlar.</p>
<div class="grid g2">
<form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="a" value="notify">
<h3 style="margin-top:0">Yeni müraciət bildirişi</h3><p class="hint">Saytdan ad və ya telefon yazılmış müraciət gələndə bu ünvana məktub gedir.</p>
<div class="fld"><label for="ne">E-poçt</label><input id="ne" name="notify_email" type="email" value="<?= h(setting('notify_email', 'info@baghirovkhalil.com')) ?>"></div>
<div class="acts"><button class="btn p" type="submit">Saxla</button><button class="btn" type="submit" name="a" value="test_mail">Test məktubu göndər</button></div></form>

<form class="card" method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="a" value="password">
<h3 style="margin-top:0">Şifrəni dəyiş</h3><p class="hint">Giriş: <?= h($u['email']) ?></p>
<div class="fld"><label for="cur">Hazırkı şifrə</label><input id="cur" name="current" type="password" required autocomplete="current-password"></div>
<div class="row r2"><div class="fld"><label for="n1">Yeni şifrə</label><input id="n1" name="new" type="password" minlength="10" required autocomplete="new-password"></div>
<div class="fld"><label for="n2">Təkrar</label><input id="n2" name="new2" type="password" minlength="10" required autocomplete="new-password"></div></div>
<button class="btn p" type="submit">Şifrəni dəyiş</button></form>

<div class="card"><h3 style="margin-top:0">Məzmunun sinxronlaşdırılması</h3>
<p class="hint">Sayta kod ilə yeni statik yazı və ya səhifə əlavə olunanda bu düymələrlə panelə gətirin. Mövcud redaktələrə toxunulmur.</p>
<div class="acts"><form method="post"><?= csrf_field() ?><button class="btn" name="a" value="import">Yeni statik yazıları idxal et</button></form>
<form method="post"><?= csrf_field() ?><button class="btn" name="a" value="scan">Mətnləri yenidən skan et</button></form></div></div>

<div class="card"><h3 style="margin-top:0">Faydalı linklər</h3><ul class="mini-list">
<li><span>Yeni yazıların sitemap-i</span><a href="/sitemap-posts.xml" target="_blank" rel="noopener">/sitemap-posts.xml</a></li>
<li><span>Google Search Console</span><a href="https://search.google.com/search-console?resource_id=sc-domain%3Abaghirovkhalil.com" target="_blank" rel="noopener">Aç ↗</a></li>
<li><span>Google Analytics</span><a href="https://analytics.google.com/" target="_blank" rel="noopener">Aç ↗</a></li>
<li><span>info@ poçtu (Webmail)</span><a href="https://mail.hostinger.com/" target="_blank" rel="noopener">Aç ↗</a></li></ul></div>
</div>
<?php admin_footer();
