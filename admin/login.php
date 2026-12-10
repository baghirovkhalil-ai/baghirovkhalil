<?php
declare(strict_types=1);
require dirname(__DIR__) . '/lib/auth.php';
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
if (!bk_installed()) redirect('/admin/install');
if (current_user()) redirect('/admin/');
$err = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim((string)($_POST['email'] ?? ''));
    if (login_blocked(client_ip())) $err = 'Çox sayda uğursuz cəhd. 15 dəqiqə sonra yenidən yoxlayın.';
    elseif (attempt_login($email, (string)($_POST['password'] ?? ''))) redirect('/admin/');
    else $err = 'E-poçt və ya şifrə yanlışdır.';
}
?><!doctype html><html lang="az"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Giriş · Admin</title><link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml"><link rel="stylesheet" href="/admin/assets/admin.css?v=1"></head><body>
<div class="auth"><form class="card" method="post">
<h1>Admin panel</h1><p class="sub">baghirovkhalil.com</p>
<?php if ($err): ?><div class="flash err"><?= h($err) ?></div><?php endif; ?>
<?= csrf_field() ?>
<div class="fld"><label for="email">E-poçt</label><input id="email" name="email" type="email" value="<?= h($email) ?>" required autofocus autocomplete="username"></div>
<div class="fld"><label for="password">Şifrə</label><input id="password" name="password" type="password" required autocomplete="current-password"></div>
<button class="btn p" type="submit">Daxil ol</button>
</form></div></body></html>
