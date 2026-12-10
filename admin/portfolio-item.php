<?php
declare(strict_types=1);
require dirname(__DIR__) . '/lib/admin_ui.php';
require dirname(__DIR__) . '/lib/cms.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$it = $id ? q('SELECT * FROM portfolio WHERE id=?', [$id])->fetch() : null;
if ($id && !$it) redirect('/admin/portfolio');
$it = $it ?: ['id' => 0, 'lang' => isset(LANGS[$_GET['lang'] ?? '']) ? $_GET['lang'] : 'az', 'section' => 'work', 'size' => 'md', 'name' => '', 'category' => '', 'url' => '', 'host' => '', 'description' => '', 'tags' => '', 'image' => '', 'image_alt' => '', 'shot_type' => 0, 'shot_label' => '', 'filter_cat' => '', 'visible' => 1];
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = fn(string $k, int $m = 255) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $m);
    foreach (['name', 'category', 'host', 'image', 'image_alt', 'shot_label', 'filter_cat'] as $k) $it[$k] = $in($k);
    $it['url'] = $in('url');
    if ($it['url'] !== '' && !preg_match('~^https?://~i', $it['url'])) $it['url'] = 'https://' . $it['url'];
    $it['description'] = $in('description', 1000);
    $it['tags'] = $in('tags', 500);
    $it['lang'] = isset(LANGS[$_POST['lang'] ?? '']) ? $_POST['lang'] : 'az';
    $it['section'] = in_array($_POST['section'] ?? '', ['main', 'work'], true) ? $_POST['section'] : 'work';
    $it['size'] = $it['section'] === 'main' ? 'lg' : (($_POST['size'] ?? '') === 'lg' ? 'lg' : 'md');
    $it['shot_type'] = !empty($_POST['shot_type']) ? 1 : 0;
    $it['visible'] = !empty($_POST['visible']) ? 1 : 0;
    if ($it['name'] === '') $err = 'Layihə adı boş ola bilməz.';
    else {
        if ($it['host'] === '' && $it['url'] !== '') {
            $hp = preg_replace('~^www\.~', '', (string)parse_url($it['url'], PHP_URL_HOST)) . rtrim((string)parse_url($it['url'], PHP_URL_PATH), '/');
            $it['host'] = mb_strimwidth($hp, 0, 45, '…') . ' ↗';
        }
        $vals = [$it['lang'], $it['section'], $it['size'], $it['name'], $it['category'], $it['url'], $it['host'], $it['description'], $it['tags'], $it['image'], $it['image_alt'] ?: $it['name'] . ' — layihənin görüntüsü', $it['shot_type'], $it['shot_label'], $it['filter_cat'], $it['visible']];
        if ($it['id']) q('UPDATE portfolio SET lang=?,section=?,size=?,name=?,category=?,url=?,host=?,description=?,tags=?,image=?,image_alt=?,shot_type=?,shot_label=?,filter_cat=?,visible=?,updated_at=NOW() WHERE id=?', [...$vals, $it['id']]);
        else {
            // Yeni layihə bölmənin əvvəlinə
            q('UPDATE portfolio SET sort=sort+1 WHERE lang=? AND section=?', [$it['lang'], $it['section']]);
            q('INSERT INTO portfolio (lang,section,size,name,category,url,host,description,tags,image,image_alt,shot_type,shot_label,filter_cat,visible,sort,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,NOW())', $vals);
        }
        flash('Layihə yadda saxlanıldı.');
        redirect('/admin/portfolio?lang=' . $it['lang']);
    }
}
admin_header($it['id'] ? 'Layihəni redaktə et' : 'Yeni layihə', 'portfolio');
?>
<div class="top"><div><a href="/admin/portfolio?lang=<?= h($it['lang']) ?>">← Portfolio</a><h1><?= $it['id'] ? h($it['name']) : 'Yeni layihə' ?></h1></div></div>
<?php if ($err): ?><div class="flash err"><?= h($err) ?></div><?php endif; ?>
<form method="post" class="layout"><?= csrf_field() ?>
<div class="card">
<div class="row r2"><div class="fld"><label for="name">Layihə / şirkət adı</label><input id="name" name="name" type="text" value="<?= h($it['name']) ?>" required></div>
<div class="fld"><label for="category">Kateqoriya</label><input id="category" name="category" type="text" value="<?= h($it['category']) ?>" placeholder="Gözəllik salonu, Bakı"></div></div>
<div class="fld"><label for="description">Nə etmisiniz <small>(1–2 cümlə, nəticə ilə)</small></label><textarea id="description" name="description" rows="3"><?= h($it['description']) ?></textarea></div>
<div class="row r2"><div class="fld"><label for="url">Link <small>(sayt və ya Instagram)</small></label><input id="url" name="url" type="text" value="<?= h($it['url']) ?>" placeholder="https://..."></div>
<div class="fld"><label for="host">Görünən link mətni <small>(boş qalsa avtomatik)</small></label><input id="host" name="host" type="text" value="<?= h($it['host']) ?>"></div></div>
<div class="fld"><label for="filter_cat">Filtr kateqoriyası <small>(portfolio səhifəsindəki filtr düymələri üçün)</small></label><input id="filter_cat" name="filter_cat" type="text" value="<?= h($it['filter_cat']) ?>" list="fcats"><datalist id="fcats"><?php foreach (q("SELECT DISTINCT filter_cat FROM portfolio WHERE filter_cat<>'' AND lang=?", [$it['lang']])->fetchAll(PDO::FETCH_COLUMN) as $fc): ?><option value="<?= h($fc) ?>"><?php endforeach; ?></datalist></div>
<div class="fld"><label for="tags">Etiketlər <small>(vergüllə)</small></label><input id="tags" name="tags" type="text" value="<?= h($it['tags']) ?>" placeholder="Veb sayt, Meta reklamı, Kontent"></div>
</div>
<aside>
<div class="card" style="margin-bottom:14px">
<div class="row r2"><div class="fld"><label for="lang">Dil</label><select id="lang" name="lang"><?php foreach (LANGS as $k => $l): ?><option value="<?= $k ?>"<?= $it['lang'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
<div class="fld"><label for="section">Bölmə</label><select id="section" name="section"><option value="main"<?= $it['section'] === 'main' ? ' selected' : '' ?>>Əsas şirkətlər</option><option value="work"<?= $it['section'] === 'work' ? ' selected' : '' ?>>Saytlar, kontent</option></select></div></div>
<label style="font-weight:400"><input type="checkbox" name="size" value="lg"<?= $it['size'] === 'lg' ? ' checked' : '' ?>> Böyük kart</label>
<label style="font-weight:400"><input type="checkbox" name="visible" value="1"<?= $it['visible'] ? ' checked' : '' ?>> Saytda göstər</label>
<div class="acts" style="margin-top:12px"><button class="btn p" type="submit">Yadda saxla</button></div></div>
<div class="card"><label>Şəkil <small>(saytın ekran görüntüsü, 1075×666)</small></label>
<div data-img-field><img class="cover-prev" alt=""><input type="text" name="image" value="<?= h($it['image']) ?>" placeholder="/m/sekil.webp"><input type="file" accept="image/*" style="margin-top:8px"></div>
<div class="fld" style="margin-top:10px"><label for="image_alt">Şəklin təsviri (alt)</label><input id="image_alt" name="image_alt" type="text" value="<?= h($it['image_alt']) ?>"></div>
<label style="font-weight:400"><input type="checkbox" name="shot_type" value="1"<?= $it['shot_type'] ? ' checked' : '' ?>> Ekran görüntüsü yoxdur — şəklin üstünə ad yaz</label>
<div class="fld"><label for="shot_label">Şəkil üstündəki yazı</label><input id="shot_label" name="shot_label" type="text" value="<?= h($it['shot_label']) ?>"></div>
</div></aside></form>
<?php admin_footer();
