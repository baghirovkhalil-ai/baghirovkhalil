<?php
declare(strict_types=1);
/**
 * Birdəfəlik quraşdırma: MySQL bağlantısı, cədvəllər, admin istifadəçi, statik yazıların və portfolionun idxalı.
 * Quraşdırma bitəndən sonra bu səhifə bağlanır.
 */
require dirname(__DIR__) . '/lib/auth.php';
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
if (bk_installed()) redirect('/admin/login');

$err = '';
$v = ['db_name' => '', 'db_user' => '', 'email' => '', 'name' => 'Xəlil Bağırov'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($v as $k => $_) $v[$k] = trim((string)($_POST[$k] ?? ''));
    $dbPass = (string)($_POST['db_pass'] ?? '');
    $pass = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['password2'] ?? '');
    try {
        if ($v['db_name'] === '' || $v['db_user'] === '') throw new RuntimeException('Baza adı və istifadəçisi boş ola bilməz.');
        if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Düzgün e-poçt yazın.');
        if (mb_strlen($pass) < 10) throw new RuntimeException('Admin şifrəsi ən azı 10 simvol olmalıdır.');
        if ($pass !== $pass2) throw new RuntimeException('Şifrələr eyni deyil.');
        // Yalnız hostinqin öz MySQL serveri (başqası kənar baza ilə paneli ələ keçirə bilməsin)
        $cfg = ['db_host' => 'localhost', 'db_name' => $v['db_name'], 'db_user' => $v['db_user'], 'db_pass' => $dbPass, 'secret' => bin2hex(random_bytes(32))];
        try {
            $pdo = new PDO('mysql:host=localhost;dbname=' . $cfg['db_name'] . ';charset=utf8mb4', $cfg['db_user'], $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        } catch (PDOException $e) {
            throw new RuntimeException('Bazaya qoşulmaq alınmadı. Baza adı, istifadəçi və şifrəni yoxlayın.');
        }
        foreach (array_filter(array_map('trim', explode(';', (string)file_get_contents(dirname(__DIR__) . '/lib/schema.sql')))) as $sql) $pdo->exec($sql);
        if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) throw new RuntimeException('Bu bazada artıq admin var. Boş baza istifadə edin.');

        if (!is_dir(BK_DATA) && !mkdir(BK_DATA, 0700, true)) throw new RuntimeException('Məlumat qovluğu yaradılmadı: ' . BK_DATA);
        if (!is_dir(BK_UPLOADS)) mkdir(BK_UPLOADS, 0755, true);
        $php = "<?php\n// Avtomatik yaradılıb. Bu faylı paylaşmayın.\nreturn " . var_export($cfg, true) . ";\n";
        if (file_put_contents(BK_CONFIG, $php, LOCK_EX) === false) throw new RuntimeException('Konfiqurasiya faylı yazılmadı.');
        @chmod(BK_CONFIG, 0600);

        try {
            q('INSERT INTO users (email, name, pass_hash) VALUES (?,?,?)', [mb_strtolower($v['email']), $v['name'], password_hash($pass, PASSWORD_DEFAULT)]);
        } catch (Throwable $e) { @unlink(BK_CONFIG); throw $e; }
        $msg = 'Quraşdırma tamamlandı.';
        try {
            setting_set('notify_email', 'info@baghirovkhalil.com');
            require dirname(__DIR__) . '/lib/cms.php';
            [$added] = import_static_posts();
            $pf = import_portfolio_seed();
            $tx = scan_text_blocks();
            $msg .= " $added yazı, $pf portfolio işi, $tx mətn bloku idxal olundu.";
        } catch (Throwable $e) {
            error_log('install import: ' . $e->getMessage());
            $msg .= ' İdxal zamanı xəta oldu, Ayarlar bölməsindən yenidən idxal edin.';
        }
        attempt_login($v['email'], $pass);
        flash($msg);
        redirect('/admin/');
    } catch (Throwable $e) {
        $err = $e instanceof RuntimeException ? $e->getMessage() : 'Gözlənilməz xəta: ' . $e->getMessage();
    }
}
?><!doctype html><html lang="az"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Quraşdırma · Admin</title><link rel="stylesheet" href="/admin/assets/admin.css?v=1"></head><body>
<div class="auth"><form class="card" method="post" style="max-width:520px" autocomplete="off">
<h1>Admin paneli quraşdır</h1><p class="sub">Bir dəfəlik addımdır. Hostinger-də yaratdığınız MySQL bazasının məlumatlarını və admin girişi üçün e-poçt və şifrə yazın.</p>
<?php if ($err): ?><div class="flash err"><?= h($err) ?></div><?php endif; ?>
<?= csrf_field() ?>
<h3 style="margin:6px 0 10px">1. MySQL baza</h3>
<div class="fld"><label for="db_name">Baza adı</label><input id="db_name" name="db_name" type="text" value="<?= h($v['db_name']) ?>" placeholder="u123456789_bk" required></div>
<div class="fld"><label for="db_user">Baza istifadəçisi</label><input id="db_user" name="db_user" type="text" value="<?= h($v['db_user']) ?>" placeholder="u123456789_admin" required></div>
<div class="fld"><label for="db_pass">Baza şifrəsi</label><input id="db_pass" name="db_pass" type="password" required></div>
<h3 style="margin:18px 0 10px">2. Admin girişi</h3>
<div class="fld"><label for="name">Ad</label><input id="name" name="name" type="text" value="<?= h($v['name']) ?>"></div>
<div class="fld"><label for="email">E-poçt (giriş üçün)</label><input id="email" name="email" type="email" value="<?= h($v['email']) ?>" required></div>
<div class="fld"><label for="password">Şifrə <small>(ən azı 10 simvol)</small></label><input id="password" name="password" type="password" minlength="10" required autocomplete="new-password"></div>
<div class="fld"><label for="password2">Şifrəni təkrarla</label><input id="password2" name="password2" type="password" minlength="10" required autocomplete="new-password"></div>
<button class="btn p" type="submit">Quraşdır</button>
</form></div></body></html>
