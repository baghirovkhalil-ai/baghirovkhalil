<?php
declare(strict_types=1);
require dirname(__DIR__) . '/lib/admin_ui.php';
require dirname(__DIR__) . '/lib/cms.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$p = $id ? q('SELECT * FROM posts WHERE id=?', [$id])->fetch() : null;
if ($id && !$p) { flash('Yazı tapılmadı.', 'err'); redirect('/admin/posts'); }
if (!$p) {
    $p = ['id' => 0, 'kind' => in_array($_GET['kind'] ?? '', ['blog', 'lesson'], true) ? $_GET['kind'] : 'blog', 'lang' => isset(LANGS[$_GET['lang'] ?? '']) ? $_GET['lang'] : 'az',
        'slug' => '', 'title' => '', 'seo_title' => '', 'description' => '', 'tag' => '', 'cover' => '', 'content' => '', 'read_min' => 5,
        'status' => 'draft', 'source' => 'db', 'edited' => 0, 'published_at' => date('Y-m-d'), 'updated_at' => null];
}
$isStatic = $p['source'] === 'static';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['delete']) && $p['id'] && !$isStatic) {
        q('DELETE FROM posts WHERE id=?', [$p['id']]); flash('Yazı silindi.'); redirect('/admin/posts?kind=' . $p['kind'] . '&lang=' . $p['lang']);
    }
    if (isset($_POST['revert']) && $p['id'] && $isStatic) {
        $file = BK_ROOT . '/' . post_path($p) . '.html';
        $orig = is_file($file) ? parse_static_post($file, $p['kind'], $p['lang'], $p['slug']) : null;
        if ($orig) q("UPDATE posts SET title=?, seo_title=?, description=?, tag=?, cover=?, content=?, read_min=?, published_at=?, edited=0, status='published', updated_at=NOW() WHERE id=?",
            [$orig['title'], $orig['seo_title'], $orig['description'], $orig['tag'], $orig['cover'], $orig['content'], $orig['read_min'], $orig['published_at'], $p['id']]);
        flash('Yazı orijinal versiyaya qaytarıldı.'); redirect('/admin/post?id=' . $p['id']);
    }
    $in = fn(string $k, int $max = 255) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
    $n = $p;
    $n['title'] = $in('title');
    $n['seo_title'] = $in('seo_title');
    $n['description'] = $in('description', 500);
    $n['tag'] = $in('tag', 80);
    $n['cover'] = $in('cover');
    $n['content'] = (string)($_POST['content'] ?? '');
    $n['read_min'] = max(1, min(120, (int)($_POST['read_min'] ?? 5)));
    $n['status'] = ($_POST['status'] ?? '') === 'published' ? 'published' : 'draft';
    $n['published_at'] = preg_match('~^\d{4}-\d{2}-\d{2}$~', (string)($_POST['published_at'] ?? '')) ? $_POST['published_at'] : date('Y-m-d');
    if (!$isStatic) {
        $n['kind'] = in_array($_POST['kind'] ?? '', ['blog', 'lesson'], true) ? $_POST['kind'] : 'blog';
        $n['lang'] = isset(LANGS[$_POST['lang'] ?? '']) ? $_POST['lang'] : 'az';
        $n['slug'] = slugify($in('slug') ?: $n['title']);
    }
    // Skript və hadisə atributlarını təmizlə (yazı mətni saytda HTML kimi göstərilir)
    $n['content'] = preg_replace(['~<script\b.*?</script>~is', '~\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)~i', '~javascript:~i'], ['', '', ''], $n['content']);

    if ($n['title'] === '') $err = 'Başlıq boş ola bilməz.';
    elseif (trim(strip_tags($n['content'])) === '') $err = 'Yazının mətni boşdur.';
    elseif (!$isStatic) {
        $dup = q('SELECT id FROM posts WHERE kind=? AND lang=? AND slug=? AND id<>?', [$n['kind'], $n['lang'], $n['slug'], $p['id']])->fetchColumn();
        if ($dup || is_file(BK_ROOT . '/' . post_path($n) . '.html')) $err = 'Bu ünvan (slug) artıq istifadə olunur. Başqa ünvan yazın.';
    }
    if ($err === '') {
        if ($p['id']) {
            q('UPDATE posts SET kind=?, lang=?, slug=?, title=?, seo_title=?, description=?, tag=?, cover=?, content=?, read_min=?, status=?, published_at=?, edited=?, updated_at=NOW() WHERE id=?',
                [$n['kind'], $n['lang'], $n['slug'], $n['title'], $n['seo_title'], $n['description'], $n['tag'], $n['cover'], $n['content'], $n['read_min'], $n['status'], $n['published_at'], $isStatic ? 1 : 0, $p['id']]);
            $newId = $p['id'];
        } else {
            q("INSERT INTO posts (kind,lang,slug,title,seo_title,description,tag,cover,content,read_min,status,source,published_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,'db',?,NOW())",
                [$n['kind'], $n['lang'], $n['slug'], $n['title'], $n['seo_title'], $n['description'], $n['tag'], $n['cover'], $n['content'], $n['read_min'], $n['status'], $n['published_at']]);
            $newId = (int)db()->lastInsertId();
        }
        if ($n['status'] === 'published') indexnow_ping([post_url($n), BK_SITE . '/' . ($n['lang'] === 'az' ? '' : $n['lang'] . '/') . BK_KIND_DIR[$n['kind']]]);
        flash($n['status'] === 'published' ? 'Yadda saxlanıldı və saytda yayımlandı.' : 'Qaralama kimi saxlanıldı (saytda görünmür).');
        redirect('/admin/post?id=' . $newId);
    }
    $p = $n;
}

$tags = q("SELECT DISTINCT tag FROM posts WHERE tag<>'' AND lang=? ORDER BY tag", [$p['lang']])->fetchAll(PDO::FETCH_COLUMN);
admin_header($p['id'] ? 'Yazını redaktə et' : 'Yeni yazı', 'posts');
?>
<div class="top"><div><a href="/admin/posts?kind=<?= h($p['kind']) ?>&lang=<?= h($p['lang']) ?>">← Yazılar</a><h1><?= $p['id'] ? h($p['title']) : ($p['kind'] === 'lesson' ? 'Yeni dərs' : 'Yeni yazı') ?></h1>
<?php if ($p['id']): ?><p class="sub" style="margin:0"><a href="/<?= h(post_path($p)) ?><?= $p['status'] !== 'published' ? '?preview=1' : '' ?>" target="_blank" rel="noopener">/<?= h(post_path($p)) ?> ↗</a></p><?php endif; ?></div></div>
<?php if ($err): ?><div class="flash err"><?= h($err) ?></div><?php endif; ?>
<?php if ($isStatic): ?><div class="flash" style="background:#FEF3C7;color:#92400E">Bu yazı saytın statik fayllarındandır. Dəyişiklikləri saxlasanız saytda bu versiya göstəriləcək; istənilən vaxt "Orijinala qaytar" ilə geri qayıtmaq olar. SEO üçün ünvan dəyişmir.</div><?php endif; ?>

<form method="post" class="layout"><?= csrf_field() ?>
<div>
  <div class="fld"><label for="f-title">Başlıq (H1)</label><input id="f-title" name="title" type="text" value="<?= h($p['title']) ?>" required style="font-size:18px;font-weight:700" data-count="70"></div>
  <div class="fld"><label for="f-desc">Qısa təsvir <small>— Google nəticəsində və kartda görünür (150–160 simvol ideal)</small></label><textarea id="f-desc" name="description" rows="2" data-count="160"><?= h($p['description']) ?></textarea></div>
  <input type="hidden" id="f-content" name="content" value="<?= h($p['content']) ?>">
  <div class="ed-wrap"><div class="tb">
    <button type="button" data-a="p" title="Adi mətn">¶</button><button type="button" data-a="h2" title="Başlıq 2">H2</button><button type="button" data-a="h3" title="Başlıq 3">H3</button><span class="sep"></span>
    <button type="button" data-a="b" title="Qalın"><b>B</b></button><button type="button" data-a="i" title="Kursiv"><i>I</i></button><button type="button" data-a="link" title="Link">🔗</button><button type="button" data-a="unlink" title="Linki sil">⛓</button><span class="sep"></span>
    <button type="button" data-a="ul" title="Siyahı">• Siyahı</button><button type="button" data-a="ol" title="Nömrəli siyahı">1. Siyahı</button><button type="button" data-a="q" title="Sitat">❝</button><button type="button" data-a="tldr" title="Qısa cavab bloku">Qısa cavab</button><button type="button" data-a="img" title="Şəkil əlavə et">🖼 Şəkil</button><span class="sep"></span>
    <button type="button" data-a="clear" title="Formatı təmizlə">Tx</button><button type="button" data-a="html" style="margin-left:auto">HTML</button>
  </div><div class="ed" contenteditable="true"></div><textarea class="src" hidden spellcheck="false"></textarea></div>
  <p class="hint">H2 başlıqlar avtomatik "Məzmun" cədvəlinə düşür. Word/Google Docs-dan yapışdırılan mətn avtomatik təmizlənir.</p>
</div>
<aside>
  <div class="card" style="margin-bottom:14px">
    <div class="fld"><label for="f-status">Status</label><select id="f-status" name="status"><option value="published"<?= $p['status'] === 'published' ? ' selected' : '' ?>>Yayımda (saytda görünür)</option><option value="draft"<?= $p['status'] !== 'published' ? ' selected' : '' ?>><?= $isStatic ? 'Gizli (saytdan götür)' : 'Qaralama' ?></option></select></div>
    <div class="fld"><label for="f-date">Tarix</label><input id="f-date" name="published_at" type="date" value="<?= h((string)$p['published_at']) ?>"></div>
    <div class="acts"><button class="btn p" type="submit">Yadda saxla</button>
    <?php if ($p['id']): ?><a class="btn" href="/<?= h(post_path($p)) ?>?preview=1" target="_blank" rel="noopener">Önizləmə</a><?php endif; ?></div>
  </div>
  <div class="card" style="margin-bottom:14px">
    <?php if (!$isStatic): ?>
    <div class="row r2"><div class="fld"><label for="f-kind">Bölmə</label><select id="f-kind" name="kind"><option value="blog"<?= $p['kind'] === 'blog' ? ' selected' : '' ?>>Bloq</option><option value="lesson"<?= $p['kind'] === 'lesson' ? ' selected' : '' ?>>Dərs</option></select></div>
    <div class="fld"><label for="f-lang">Dil</label><select id="f-lang" name="lang"><?php foreach (LANGS as $k => $l): ?><option value="<?= $k ?>"<?= $p['lang'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div></div>
    <div class="fld"><label for="f-slug">Ünvan (slug)</label><input id="f-slug" name="slug" type="text" value="<?= h($p['slug']) ?>" placeholder="meta-reklam-budcesi" pattern="[a-z0-9-]*"><div class="hint">Yayımdan sonra dəyişməyin — Google-dakı link qırılar.</div></div>
    <?php endif; ?>
    <div class="fld"><label for="f-tag">Mövzu</label><input id="f-tag" name="tag" type="text" value="<?= h($p['tag']) ?>" list="tags" placeholder="Meta Ads"><datalist id="tags"><?php foreach ($tags as $t): ?><option value="<?= h($t) ?>"><?php endforeach; ?></datalist></div>
    <div class="fld"><label for="f-read">Oxuma vaxtı (dəq) <a href="#" id="calc-read" onclick="return false" style="font-weight:400">hesabla</a></label><input id="f-read" name="read_min" type="number" min="1" max="120" value="<?= (int)$p['read_min'] ?>"></div>
  </div>
  <div class="card" style="margin-bottom:14px"><label>Örtük şəkli <small>(1200×720 tövsiyə)</small></label>
    <div data-img-field><img class="cover-prev" alt=""><input type="text" name="cover" value="<?= h($p['cover']) ?>" placeholder="/m/sekil.webp"><input type="file" accept="image/*" style="margin-top:8px"></div></div>
  <div class="card" style="margin-bottom:14px"><div class="fld" style="margin:0"><label for="f-seo">SEO başlıq <small>(boş qalsa H1 istifadə olunur)</small></label><input id="f-seo" name="seo_title" type="text" value="<?= h($p['seo_title']) ?>" data-count="60"></div></div>
  <?php if ($p['id']): ?><div class="acts">
    <?php if ($isStatic): ?><button class="btn" type="submit" name="revert" value="1" formnovalidate data-confirm="Paneldəki dəyişikliklər silinib orijinal fayl versiyası bərpa olunsun?">Orijinala qaytar</button>
    <?php else: ?><button class="btn d" type="submit" name="delete" value="1" formnovalidate data-confirm="Yazı birdəfəlik silinsin? Bu geri qaytarılmır.">Yazını sil</button><?php endif; ?>
  </div><?php endif; ?>
</aside>
</form>
<?php admin_footer();
