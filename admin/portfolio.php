<?php
declare(strict_types=1);
require dirname(__DIR__) . '/lib/admin_ui.php';
require dirname(__DIR__) . '/lib/cms.php';
require_login();
const PF_SECTIONS = ['main' => 'Birlikdə işlədiyim şirkətlər (böyük kartlar)', 'work' => 'Saytlar, kontent və təlimlər'];
$lang = isset(LANGS[$_GET['lang'] ?? '']) ? $_GET['lang'] : 'az';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $it = q('SELECT * FROM portfolio WHERE id=?', [$id])->fetch();
    if ($it) {
        if (isset($_POST['toggle'])) q('UPDATE portfolio SET visible=1-visible, updated_at=NOW() WHERE id=?', [$id]);
        if (isset($_POST['delete'])) q('DELETE FROM portfolio WHERE id=?', [$id]);
        if (isset($_POST['move'])) {
            $list = q('SELECT id FROM portfolio WHERE lang=? AND section=? ORDER BY sort, id', [$it['lang'], $it['section']])->fetchAll(PDO::FETCH_COLUMN);
            $i = array_search($id, array_map('intval', $list), true);
            $j = $_POST['move'] === 'up' ? $i - 1 : $i + 1;
            if ($i !== false && isset($list[$j])) { [$list[$i], $list[$j]] = [$list[$j], $list[$i]]; }
            foreach ($list as $k => $pid) q('UPDATE portfolio SET sort=? WHERE id=?', [$k + 1, $pid]);
        }
        flash('Yeniləndi.');
    }
    redirect('/admin/portfolio?lang=' . $lang);
}
$rows = q('SELECT * FROM portfolio WHERE lang=? ORDER BY section, sort, id', [$lang])->fetchAll();
$by = [];
foreach ($rows as $r) $by[$r['section']][] = $r;
admin_header('Portfolio', 'portfolio');
?>
<div class="top"><div><h1>Portfolio</h1><p class="sub" style="margin:0">Portfolio səhifəsindəki layihə kartları. Sıranı, görünməni və məzmunu buradan idarə edin.</p></div>
<a class="btn p" href="/admin/portfolio-item?lang=<?= $lang ?>">+ Yeni layihə</a></div>
<div class="tabs"><?php foreach (LANGS as $k => $l): ?><a href="?lang=<?= $k ?>"<?= $lang === $k ? ' class="on"' : '' ?>><?= $l ?></a><?php endforeach; ?><a href="/<?= $lang === 'az' ? '' : $lang . '/' ?>portfolio" target="_blank" rel="noopener" style="margin-left:auto">Səhifəyə bax ↗</a></div>
<?php foreach (PF_SECTIONS as $sec => $title): ?>
<h3><?= h($title) ?></h3>
<?php if (empty($by[$sec])): ?><div class="card empty" style="margin-bottom:20px">Bu bölmədə kart yoxdur — saytda orijinal statik kartlar göstərilir.</div><?php else: ?>
<div class="tbl" style="margin-bottom:24px"><table><thead><tr><th>Sıra</th><th></th><th>Layihə</th><th>Kateqoriya</th><th>Görünür</th><th></th></tr></thead><tbody>
<?php foreach ($by[$sec] as $k => $r): ?><tr<?= $r['visible'] ? '' : ' style="opacity:.5"' ?>>
<td><form method="post" class="acts"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn s" name="move" value="up"<?= $k === 0 ? ' disabled' : '' ?> title="Yuxarı">↑</button><button class="btn s" name="move" value="down"<?= $k === count($by[$sec]) - 1 ? ' disabled' : '' ?> title="Aşağı">↓</button></form></td>
<td><?php if ($r['image']): ?><img class="thumb" src="<?= h(asset_abs($r['image'])) ?>" alt="" loading="lazy"><?php endif; ?></td>
<td><a href="/admin/portfolio-item?id=<?= (int)$r['id'] ?>"><b><?= h($r['name']) ?></b></a><span class="m"><?= h(mb_strimwidth((string)$r['description'], 0, 90, '…')) ?></span></td>
<td><?= h($r['category']) ?></td>
<td><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn s" name="toggle" value="1"><?= $r['visible'] ? 'Bəli' : 'Gizli' ?></button></form></td>
<td class="acts"><a class="btn s" href="/admin/portfolio-item?id=<?= (int)$r['id'] ?>">Redaktə</a><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn s d" name="delete" value="1" data-confirm="Bu layihə silinsin?">Sil</button></form></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php endforeach; ?>
<p class="hint">Qeyd: "Şirkətlər üzrə rəqəmsal işlər" və "Google Xəritə" bölmələri hələlik statikdir; dəyişmək lazım olsa mənə yazın.</p>
<?php admin_footer();
