<?php
declare(strict_types=1);
require dirname(__DIR__) . '/lib/admin_ui.php';
require dirname(__DIR__) . '/lib/cms.php';
require_login();

$kind = in_array($_GET['kind'] ?? '', ['blog', 'lesson'], true) ? $_GET['kind'] : 'blog';
$lang = isset(LANGS[$_GET['lang'] ?? '']) ? $_GET['lang'] : 'az';
$qs = trim((string)($_GET['q'] ?? ''));

$p = [$kind, $lang]; $w = 'kind=? AND lang=?';
if ($qs !== '') { $w .= ' AND (title LIKE ? OR tag LIKE ?)'; $p[] = "%$qs%"; $p[] = "%$qs%"; }
$rows = q("SELECT id,kind,lang,slug,title,tag,cover,status,source,edited,published_at,updated_at FROM posts WHERE $w ORDER BY published_at DESC, id DESC", $p)->fetchAll();
$cnt = [];
foreach (q('SELECT kind, lang, COUNT(*) n FROM posts GROUP BY kind, lang') as $r) $cnt[$r['kind']][$r['lang']] = (int)$r['n'];

admin_header('Bloq və dərslər', 'posts');
?>
<div class="top"><div><h1>Bloq və dərslər</h1><p class="sub" style="margin:0">Yeni yazı əlavə edin, mövcud yazıları redaktə edin və ya gizlədin.</p></div>
<a class="btn p" href="/admin/post?kind=<?= $kind ?>&lang=<?= $lang ?>">+ Yeni <?= $kind === 'blog' ? 'yazı' : 'dərs' ?></a></div>
<div class="tabs"><?php foreach (['blog' => 'Bloq', 'lesson' => 'Dərslər'] as $k => $l): ?><a href="?kind=<?= $k ?>&lang=<?= $lang ?>"<?= $kind === $k ? ' class="on"' : '' ?>><?= $l ?> <small>(<?= array_sum($cnt[$k] ?? []) ?>)</small></a><?php endforeach; ?></div>
<form class="filters" method="get"><input type="hidden" name="kind" value="<?= $kind ?>">
<?php foreach (LANGS as $k => $l): ?><a class="btn s<?= $lang === $k ? ' p' : '' ?>" href="?kind=<?= $kind ?>&lang=<?= $k ?>"><?= $l ?> (<?= (int)($cnt[$kind][$k] ?? 0) ?>)</a><?php endforeach; ?>
<input type="hidden" name="lang" value="<?= $lang ?>"><input type="search" name="q" value="<?= h($qs) ?>" placeholder="Başlıq və ya mövzu" style="max-width:260px"><button class="btn s" type="submit">Axtar</button></form>
<?php if (!$rows): ?><div class="card empty">Bu bölmədə yazı yoxdur. <a href="/admin/post?kind=<?= $kind ?>&lang=<?= $lang ?>">İlk yazını əlavə edin</a>.</div><?php else: ?>
<div class="tbl"><table><thead><tr><th></th><th>Başlıq</th><th>Mövzu</th><th>Tarix</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
<td><?php if ($r['cover']): ?><img class="thumb" src="<?= h(asset_abs($r['cover'])) ?>" alt="" loading="lazy"><?php endif; ?></td>
<td><a href="/admin/post?id=<?= (int)$r['id'] ?>"><b><?= h($r['title']) ?></b></a><span class="m">/<?= h(post_path($r)) ?><?= $r['source'] === 'static' ? ' · ' . ($r['edited'] ? 'redaktə olunub' : 'orijinal') : ' · paneldə yaradılıb' ?></span></td>
<td><?= h($r['tag']) ?></td><td style="white-space:nowrap"><?= h(date_human($r['published_at'], 'az')) ?></td>
<td><span class="badge st-<?= h($r['status']) ?>"><?= $r['status'] === 'published' ? 'Yayımda' : 'Gizli / qaralama' ?></span></td>
<td class="acts"><a class="btn s" href="/admin/post?id=<?= (int)$r['id'] ?>">Redaktə</a><a class="btn s" href="/<?= h(post_path($r)) ?><?= $r['status'] !== 'published' ? '?preview=1' : '' ?>" target="_blank" rel="noopener">Bax</a></td>
</tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php admin_footer();
