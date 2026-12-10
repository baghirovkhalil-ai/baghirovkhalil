<?php
declare(strict_types=1);
require dirname(__DIR__) . '/lib/admin_ui.php';
require_login();
$course = (string)($_GET['course'] ?? '');
$groups = q("SELECT course, COUNT(*) n, SUM(status='new') nw, SUM(status='won') won, MAX(created_at) last FROM leads WHERE type='course' GROUP BY course ORDER BY last DESC")->fetchAll();
$p = []; $w = "type='course'";
if ($course !== '') { $w .= ' AND course=?'; $p[] = $course; }
$rows = q("SELECT * FROM leads WHERE $w ORDER BY id DESC LIMIT 300", $p)->fetchAll();
admin_header('Kurs qeydiyyatları', 'courses');
?>
<div class="top"><div><h1>Kurs qeydiyyatları</h1><p class="sub" style="margin:0">Kurs səhifələrindəki "Ön qeydiyyat" formundan gələnlər.</p></div>
<a class="btn" href="/admin/leads?type=course&export=1">CSV / Excel yüklə</a></div>
<?php if (!$groups): ?><div class="card empty">Hələ kurs qeydiyyatı yoxdur. Kurs səhifəsində "Ön qeydiyyat" düyməsinə basan hər kəs burada görünəcək.</div><?php else: ?>
<div class="grid g4" style="margin-bottom:16px">
<?php foreach ($groups as $g): ?><a class="card kpi" href="/admin/courses?course=<?= h(rawurlencode((string)$g['course'])) ?>" style="text-decoration:none;color:inherit<?= $course === $g['course'] ? ';outline:2px solid var(--p)' : '' ?>"><small><?= h($g['course'] ?: 'Kurs göstərilməyib') ?></small><b><?= (int)$g['n'] ?></b><span><?= (int)$g['nw'] ?> yeni · <?= (int)$g['won'] ?> qeydiyyatdan keçib</span></a><?php endforeach; ?>
</div>
<?php if ($course !== ''): ?><p><a href="/admin/courses">← Bütün kurslar</a></p><?php endif; ?>
<div class="tbl"><table><thead><tr><th>Tarix</th><th>Ad</th><th>Telefon</th><th>Kurs</th><th>Qeyd</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $l): $wa = wa_link($l['phone'], 'Salam ' . $l['name'] . '! ' . $l['course'] . ' üzrə ön qeydiyyatınıza görə yazıram.'); ?>
<tr><td><?= h(dt($l['created_at'])) ?></td><td><a href="/admin/lead?id=<?= (int)$l['id'] ?>"><b><?= h($l['name'] ?: 'Adsız') ?></b></a></td><td><?= h($l['phone']) ?></td><td><?= h($l['course']) ?></td><td><span class="m"><?= h(mb_strimwidth((string)$l['message'], 0, 80, '…')) ?></span></td><td><?= badge($l['status']) ?></td>
<td><?php if ($wa): ?><a class="btn s" href="<?= h($wa) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<p class="hint">Status "Müştəri oldu" = kursa yazılıb. Statusu müraciətin içindən dəyişin.</p>
<?php endif; ?>
<?php admin_footer();
