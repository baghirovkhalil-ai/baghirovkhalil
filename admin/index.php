<?php
declare(strict_types=1);
require dirname(__DIR__) . '/lib/admin_ui.php';
$u = require_login();

$new = (int)q("SELECT COUNT(*) FROM leads WHERE status='new'")->fetchColumn();
$week = (int)q('SELECT COUNT(*) FROM leads WHERE created_at >= (CURDATE() - INTERVAL 6 DAY)')->fetchColumn();
$month = (int)q("SELECT COUNT(*) FROM leads WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')")->fetchColumn();
$won = (int)q("SELECT COUNT(*) FROM leads WHERE status='won' AND created_at >= (CURDATE() - INTERVAL 89 DAY)")->fetchColumn();
$all90 = (int)q('SELECT COUNT(*) FROM leads WHERE created_at >= (CURDATE() - INTERVAL 89 DAY)')->fetchColumn();
$byType = q('SELECT type, COUNT(*) n FROM leads WHERE created_at >= (CURDATE() - INTERVAL 29 DAY) GROUP BY type ORDER BY n DESC')->fetchAll();
$bySrc = q("SELECT COALESCE(NULLIF(utm_source,''), 'birbaşa / naməlum') s, COUNT(*) n FROM leads WHERE created_at >= (CURDATE() - INTERVAL 29 DAY) GROUP BY s ORDER BY n DESC LIMIT 6")->fetchAll();
$recent = q('SELECT * FROM leads ORDER BY id DESC LIMIT 8')->fetchAll();
$posts = q("SELECT COUNT(*) n, SUM(status='published') pub, SUM(source='db') mine FROM posts")->fetch();
$max30 = max(1, ...array_map(fn($r) => (int)$r['n'], $byType ?: [['n' => 1]]));

admin_header('Panel', 'index');
?>
<div class="top"><div><h1>Salam, <?= h(explode(' ', $u['name'] ?: 'Xəlil')[0]) ?> 👋</h1><p class="sub" style="margin:0">Saytdan gələn müraciətlər və məzmun bir yerdə.</p></div>
<div class="acts"><a class="btn" href="/admin/leads">Bütün müraciətlər</a><a class="btn p" href="/admin/post">+ Yeni yazı</a></div></div>

<div class="grid g4" style="margin-bottom:16px">
  <a class="card kpi" href="/admin/leads?status=new" style="text-decoration:none;color:inherit"><small>Cavab gözləyən</small><b style="color:var(--p)"><?= $new ?></b><span>yeni müraciət</span></a>
  <div class="card kpi"><small>Son 7 gün</small><b><?= $week ?></b><span>müraciət</span></div>
  <div class="card kpi"><small>Bu ay</small><b><?= $month ?></b><span>müraciət</span></div>
  <div class="card kpi"><small>Müştəriyə çevrilmə (90 gün)</small><b><?= $all90 ? round($won / $all90 * 100) : 0 ?>%</b><span><?= $won ?> / <?= $all90 ?> müraciət</span></div>
</div>

<div class="grid g3" style="margin-bottom:16px">
  <div class="card"><h3 style="margin:0 0 12px">Növə görə (30 gün)</h3>
    <?php if (!$byType): ?><p class="hint">Hələ müraciət yoxdur.</p><?php endif; ?>
    <?php foreach ($byType as $r): ?><div style="margin-bottom:10px"><div style="display:flex;justify-content:space-between"><span><?= h(LEAD_TYPES[$r['type']] ?? $r['type']) ?></span><b><?= (int)$r['n'] ?></b></div><div class="bar"><i style="width:<?= round($r['n'] / $max30 * 100) ?>%"></i></div></div><?php endforeach; ?>
  </div>
  <div class="card"><h3 style="margin:0 0 12px">Mənbə (UTM, 30 gün)</h3>
    <ul class="mini-list"><?php foreach ($bySrc as $r): ?><li><span><?= h($r['s']) ?></span><b><?= (int)$r['n'] ?></b></li><?php endforeach; ?></ul>
    <?php if (!$bySrc): ?><p class="hint">Reklam linklərinə UTM əlavə etsəniz, burada hansı kampaniyanın müraciət gətirdiyi görünəcək.</p><?php endif; ?>
  </div>
  <div class="card"><h3 style="margin:0 0 12px">Məzmun</h3>
    <ul class="mini-list"><li><span>Bütün yazı və dərslər</span><b><?= (int)$posts['n'] ?></b></li><li><span>Yayımda</span><b><?= (int)$posts['pub'] ?></b></li><li><span>Paneldə yaradılan</span><b><?= (int)$posts['mine'] ?></b></li></ul>
    <div class="acts" style="margin-top:12px"><a class="btn s" href="/admin/posts">Yazılar</a><a class="btn s" href="/admin/texts">Mətnlər</a><a class="btn s" href="/admin/portfolio">Portfolio</a></div>
  </div>
</div>

<div class="card" style="padding:0"><div style="padding:16px 20px;display:flex;justify-content:space-between;align-items:center"><h3 style="margin:0">Son müraciətlər</h3><a href="/admin/leads">Hamısı →</a></div>
<?php if (!$recent): ?><p class="empty">Saytdan ilk müraciət gələndə burada görünəcək.</p><?php else: ?>
<div class="tbl" style="border:0;border-top:1px solid var(--line);border-radius:0"><table><thead><tr><th>Tarix</th><th>Kim</th><th>Nə istəyir</th><th>Növ</th><th>Status</th></tr></thead><tbody>
<?php foreach ($recent as $l): ?><tr onclick="location='/admin/lead?id=<?= (int)$l['id'] ?>'" style="cursor:pointer">
<td><?= h(dt($l['created_at'])) ?></td><td><b><?= h($l['name'] ?: '—') ?></b><span class="m"><?= h($l['phone'] ?: $l['business']) ?></span></td>
<td><?= h($l['service'] ?: $l['course'] ?: ($l['score'] !== null ? 'Test: ' . $l['score'] . '%' : '')) ?></td><td><span class="tagx"><?= h(LEAD_TYPES[$l['type']] ?? $l['type']) ?></span></td><td><?= badge($l['status']) ?></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php admin_footer();
