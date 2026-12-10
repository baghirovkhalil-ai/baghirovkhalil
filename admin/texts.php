<?php
declare(strict_types=1);
require dirname(__DIR__) . '/lib/admin_ui.php';
require dirname(__DIR__) . '/lib/cms.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['rescan'])) { $n = scan_text_blocks(); flash("$n mətn bloku yeniləndi."); redirect('/admin/texts'); }
    $key = (string)($_POST['key'] ?? '');
    if (isset($_POST['reset'])) q('UPDATE content_blocks SET value=NULL, updated_at=NOW() WHERE ckey=?', [$key]);
    else {
        $val = trim((string)($_POST['value'] ?? ''));
        $val = preg_replace(['~<script\b.*?</script>~is', '~\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)~i'], '', $val);
        $def = q('SELECT default_value FROM content_blocks WHERE ckey=?', [$key])->fetchColumn();
        q('UPDATE content_blocks SET value=?, updated_at=NOW() WHERE ckey=?', [$val === trim((string)$def) ? null : $val, $key]);
    }
    flash('Mətn yadda saxlanıldı.');
    redirect('/admin/texts?page=' . rawurlencode((string)($_POST['page'] ?? '')) . '#' . rawurlencode($key));
}

$lang = isset(LANGS[$_GET['lang'] ?? '']) ? $_GET['lang'] : 'az';
$cur = (string)($_GET['page'] ?? '');
$pages = [];
foreach (q('SELECT page, COUNT(*) n, SUM(value IS NOT NULL) ch FROM content_blocks GROUP BY page ORDER BY page') as $r) {
    if (lang_of_path($r['page']) === $lang) $pages[$r['page']] = $r;
}
if ($cur === '' || !isset($pages[$cur])) $cur = isset($pages[$lang === 'az' ? 'index' : $lang . '/index']) ? ($lang === 'az' ? 'index' : $lang . '/index') : (string)array_key_first($pages);
$blocks = $cur !== '' ? q('SELECT * FROM content_blocks WHERE page=? ORDER BY ckey', [$cur])->fetchAll() : [];
$labels = ['h1' => 'Əsas başlıq (H1)', 'lead' => 'Başlıq altı mətn', 'pill' => 'Kiçik nişan mətni', 'role' => 'Vəzifə'];
admin_header('Sayt mətnləri', 'texts');
?>
<div class="top"><div><h1>Sayt mətnləri</h1><p class="sub" style="margin:0">Səhifələrin əsas başlıq və təsvirlərini kod yazmadan dəyişin. Dəyişiklik 1–2 dəqiqəyə saytda görünür.</p></div>
<form method="post"><?= csrf_field() ?><button class="btn" name="rescan" value="1">Səhifələri yenidən skan et</button></form></div>
<div class="tabs"><?php foreach (LANGS as $k => $l): ?><a href="?lang=<?= $k ?>"<?= $lang === $k ? ' class="on"' : '' ?>><?= $l ?></a><?php endforeach; ?></div>
<?php if (!$pages): ?><div class="card empty">Mətn bloku tapılmadı. "Səhifələri yenidən skan et" düyməsini basın.</div><?php else: ?>
<div class="layout" style="grid-template-columns:240px 1fr">
<div class="card" style="padding:8px"><ul class="mini-list"><?php foreach ($pages as $pg => $r): ?><li><a href="?lang=<?= $lang ?>&page=<?= h(rawurlencode($pg)) ?>"<?= $pg === $cur ? ' style="font-weight:700"' : '' ?>>/<?= h($pg === 'index' ? '' : ($pg === $lang . '/index' ? $lang . '/' : $pg)) ?></a><?php if ($r['ch']): ?><span class="tagx"><?= (int)$r['ch'] ?> dəyişib</span><?php endif; ?></li><?php endforeach; ?></ul></div>
<div><p class="hint" style="margin-top:0">Səhifə: <a href="/<?= h($cur === 'index' ? '' : preg_replace('~/index$~', '/', $cur)) ?>" target="_blank" rel="noopener">/<?= h($cur) ?> ↗</a> · &lt;strong&gt;, &lt;br&gt; kimi sadə HTML işlədə bilərsiniz.</p>
<?php foreach ($blocks as $b): $suffix = substr($b['ckey'], strrpos($b['ckey'], ':') + 1); $val = $b['value'] ?? $b['default_value']; ?>
<form class="blk" method="post" id="<?= h($b['ckey']) ?>"><?= csrf_field() ?><input type="hidden" name="key" value="<?= h($b['ckey']) ?>"><input type="hidden" name="page" value="<?= h($cur) ?>">
<label><?= h($labels[$suffix] ?? $suffix) ?> <?= $b['value'] !== null ? '<span class="tagx">dəyişdirilib</span>' : '' ?> <span class="k"><?= h($b['ckey']) ?></span></label>
<textarea name="value" rows="<?= mb_strlen((string)$val) > 120 ? 4 : 2 ?>"><?= h($val) ?></textarea>
<?php if ($b['value'] !== null): ?><div class="hint">Orijinal: <?= h(strip_tags((string)$b['default_value'])) ?></div><?php endif; ?>
<div class="acts" style="margin-top:8px"><button class="btn p s" type="submit">Saxla</button><?php if ($b['value'] !== null): ?><button class="btn s" type="submit" name="reset" value="1">Orijinala qaytar</button><?php endif; ?></div></form>
<?php endforeach; ?></div></div>
<?php endif; ?>
<?php admin_footer();
