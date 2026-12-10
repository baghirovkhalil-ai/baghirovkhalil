<?php
declare(strict_types=1);
require dirname(__DIR__) . '/lib/admin_ui.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$l = q('SELECT * FROM leads WHERE id=?', [$id])->fetch();
if (!$l) { flash('Müraciət tapılmadı.', 'err'); redirect('/admin/leads'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['delete'])) { q('DELETE FROM leads WHERE id=?', [$id]); flash('Müraciət silindi.'); redirect('/admin/leads'); }
    $st = (string)($_POST['status'] ?? $l['status']);
    if (!isset(LEAD_STATUS[$st])) $st = $l['status'];
    q('UPDATE leads SET status=?, notes=?, name=?, phone=?, email=?, business=?, updated_at=NOW() WHERE id=?', [
        $st, mb_substr(trim((string)($_POST['notes'] ?? '')), 0, 5000), mb_substr(trim((string)($_POST['name'] ?? '')), 0, 190),
        mb_substr(trim((string)($_POST['phone'] ?? '')), 0, 60), mb_substr(trim((string)($_POST['email'] ?? '')), 0, 190),
        mb_substr(trim((string)($_POST['business'] ?? '')), 0, 255), $id]);
    flash('Yadda saxlanıldı.');
    redirect('/admin/lead?id=' . $id);
}
// Açılanda "yeni" statusunu dəyişmirik ki, cavab verilmədiyi unudulmasın.
$wa = wa_link($l['phone'], 'Salam ' . $l['name'] . '! Xəlil Bağırovdur, saytdakı müraciətinizə görə yazıram.');
admin_header('Müraciət #' . $id, 'leads');
$f = ['service' => 'Xidmət', 'sector' => 'Sahə', 'goal' => 'Məqsəd', 'start_when' => 'Başlama vaxtı', 'course' => 'Kurs', 'score' => 'Test nəticəsi', 'message' => 'Qeyd (müştəridən)', 'lang' => 'Dil', 'page' => 'Səhifə', 'referrer' => 'Haradan gəlib', 'utm_source' => 'UTM source', 'utm_medium' => 'UTM medium', 'utm_campaign' => 'UTM campaign', 'ip' => 'IP'];
?>
<div class="top"><div><a href="/admin/leads">← Müraciətlər</a><h1><?= h($l['name'] ?: 'Adsız müraciət') ?></h1><p class="sub" style="margin:0"><span class="tagx"><?= h(LEAD_TYPES[$l['type']] ?? $l['type']) ?></span> · <?= h(dt($l['created_at'])) ?> · <?= badge($l['status']) ?></p></div>
<div class="acts"><?php if ($wa): ?><a class="btn p" href="<?= h($wa) ?>" target="_blank" rel="noopener">WhatsApp-da yaz</a><?php endif; ?><?php if ($l['phone']): ?><a class="btn" href="tel:<?= h(preg_replace('~[^\d+]~', '', $l['phone'])) ?>">Zəng et</a><?php endif; ?><?php if ($l['email']): ?><a class="btn" href="mailto:<?= h($l['email']) ?>">E-poçt</a><?php endif; ?></div></div>
<div class="layout">
<div class="card"><h3 style="margin-top:0">Müraciətin məzmunu</h3><dl class="dl">
<?php foreach ($f as $k => $lab): if ($l[$k] === '' || $l[$k] === null) continue; ?>
<dt><?= h($lab) ?></dt><dd><?= $k === 'score' ? (int)$l[$k] . '%' : ($k === 'page' || $k === 'referrer' ? '<a href="' . h($l[$k]) . '" target="_blank" rel="noopener">' . h($l[$k]) . '</a>' : nl2br(h((string)$l[$k]))) ?></dd>
<?php endforeach; ?></dl></div>
<form class="card" method="post"><?= csrf_field() ?>
<div class="fld"><label for="status">Status</label><select id="status" name="status"><?php foreach (LEAD_STATUS as $k => $lab): ?><option value="<?= $k ?>"<?= $l['status'] === $k ? ' selected' : '' ?>><?= h($lab) ?></option><?php endforeach; ?></select></div>
<div class="fld"><label for="notes">Daxili qeyd <small>(yalnız siz görürsünüz)</small></label><textarea id="notes" name="notes" rows="5" placeholder="Zəng etdim, büdcə 500 AZN, həftə sonu təklif göndərəcəm..."><?= h($l['notes']) ?></textarea></div>
<div class="fld"><label for="name">Ad</label><input id="name" name="name" type="text" value="<?= h($l['name']) ?>"></div>
<div class="fld"><label for="phone">Telefon</label><input id="phone" name="phone" type="text" value="<?= h($l['phone']) ?>"></div>
<div class="fld"><label for="email">E-poçt</label><input id="email" name="email" type="text" value="<?= h($l['email']) ?>"></div>
<div class="fld"><label for="business">Biznes</label><input id="business" name="business" type="text" value="<?= h($l['business']) ?>"></div>
<div class="acts"><button class="btn p" type="submit">Yadda saxla</button><button class="btn d" type="submit" name="delete" value="1" data-confirm="Bu müraciət silinsin?">Sil</button></div>
</form></div>
<?php admin_footer();
