<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

const BK_POST_RE = '~^(?:(en|ru|tr|de)/)?(bloq|dersler)/([a-z0-9-]+)$~';
const BK_KIND_DIR = ['blog' => 'bloq', 'lesson' => 'dersler'];

/* ---------------- köməkçilər ---------------- */

/** preg_replace əvəzetmə mətnində \ və $ simvollarını zərərsizləşdirir. */
function rx(string $s): string { return str_replace(['\\', '$'], ['\\\\', '\\$'], $s); }

/** $start mövqeyindəki <div ...> elementinin bağlanan </div>-nin başlanğıc indeksini qaytarır. */
function div_close_pos(string $s, int $start): int {
    $depth = 0;
    if (!preg_match_all('~<div\b|</div>~', $s, $m, PREG_OFFSET_CAPTURE, $start)) return -1;
    foreach ($m[0] as [$tag, $pos]) {
        $depth += ($tag === '</div>') ? -1 : 1;
        if ($depth === 0) return $pos;
    }
    return -1;
}

/** Schema.org üçün tarix: saat qurşağı ilə (Bakı, UTC+4). */
function ld_date(?string $d): ?string { if (!$d) return null; $d = substr($d, 0, 10); return preg_match('~^\d{4}-\d{2}-\d{2}$~', $d) ? $d . 'T09:00:00+04:00' : null; }
function lang_of_path(string $p): string { return preg_match('~^(en|ru|tr|de)/~', $p, $m) ? $m[1] : 'az'; }
function post_path(array $p): string { return ($p['lang'] === 'az' ? '' : $p['lang'] . '/') . BK_KIND_DIR[$p['kind']] . '/' . $p['slug']; }
function post_url(array $p): string { return BK_SITE . '/' . post_path($p); }

function read_label(int $min, string $lang, string $kind = 'blog'): string {
    if ($kind === 'lesson') return $min . (['en' => ' min', 'ru' => ' мин', 'tr' => ' dk', 'de' => ' Min.'][$lang] ?? ' dəq');
    return $min . (['en' => ' min read', 'ru' => ' мин чтения', 'tr' => ' dk okuma', 'de' => ' Min. Lesezeit'][$lang] ?? ' dəq oxu');
}

const ICO_CLOCK = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>';

/* ---------------- sayt mətnləri ---------------- */

function text_overrides(): array {
    static $o = null;
    if ($o !== null) return $o;
    $o = [];
    foreach (q('SELECT ckey, value FROM content_blocks WHERE value IS NOT NULL') as $r) $o[$r['ckey']] = $r['value'];
    return $o;
}

function apply_text_overrides(string $html): string {
    $o = text_overrides();
    if (!$o) return $html;
    return preg_replace_callback('~<!--cms:([^>]+?)-->(.*?)<!--/cms:\1-->~s', function ($m) use ($o) {
        return array_key_exists($m[1], $o) ? '<!--cms:' . $m[1] . '-->' . $o[$m[1]] . '<!--/cms:' . $m[1] . '-->' : $m[0];
    }, $html);
}

/** Bütün HTML fayllarındakı redaktə olunan mətnləri bazaya yazır (dəyərlərə toxunmur). */
function scan_text_blocks(): int {
    $n = 0;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(BK_ROOT, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen(BK_ROOT) + 1));
        if (!str_ends_with($rel, '.html') || str_starts_with($rel, 'lib/') || str_starts_with($rel, 'admin/')) continue;
        $s = file_get_contents($f->getPathname());
        if (!preg_match_all('~<!--cms:([^>]+?)-->(.*?)<!--/cms:\1-->~s', $s, $m, PREG_SET_ORDER)) continue;
        foreach ($m as $x) {
            q('INSERT INTO content_blocks (ckey, page, default_value) VALUES (?,?,?) ON DUPLICATE KEY UPDATE page=VALUES(page), default_value=VALUES(default_value)', [$x[1], substr($rel, 0, -5), $x[2]]);
            $n++;
        }
    }
    return $n;
}

/* ---------------- portfolio ---------------- */

function portfolio_card(array $it): string {
    $tag = $it['url'] ? 'a' : 'div';
    $attrs = ($it['url'] ? ' href="' . h($it['url']) . '" target="_blank" rel="noopener"' : '') . (!empty($it['filter_cat']) ? ' data-cat="' . h($it['filter_cat']) . '"' : '');
    $cls = 'card case' . ($it['size'] === 'lg' ? ' case-lg' : '');
    $img = $it['image'] ? '<img src="' . h(asset_abs($it['image'])) . '" alt="' . h($it['shot_type'] ? '' : $it['image_alt']) . '" width="' . (int)($it['img_w'] ?? 1075) . '" height="' . (int)($it['img_h'] ?? 666) . '" loading="lazy">' : '';
    $shot = $it['shot_type']
        ? '<div class="shot shot-type" aria-hidden="true">' . $img . '<b>' . h($it['shot_label'] ?: $it['name']) . '</b></div>'
        : '<div class="shot">' . $img . '</div>';
    $tags = '';
    foreach (array_filter(array_map('trim', explode(',', (string)$it['tags']))) as $t) $tags .= '<span>' . h($t) . '</span>';
    return '<' . $tag . ' class="' . $cls . '"' . $attrs . '>' . $shot
        . '<div class="hd"><b>' . h($it['name']) . '</b>' . ($it['category'] !== '' ? '<span class="tag">' . h($it['category']) . '</span>' : '') . '</div>'
        . '<div class="bt">' . ($it['host'] !== '' ? '<p class="host">' . h($it['host']) . '</p>' : '') . '<h3>' . h((string)$it['description']) . '</h3>'
        . ($tags ? '<div class="tags">' . $tags . '</div>' : '') . '</div></' . $tag . '>';
}

function apply_portfolio(string $html, string $lang): string {
    if (!str_contains($html, '<!--cms-list:portfolio-')) return $html;
    return preg_replace_callback('~<!--cms-list:portfolio-(\w+)-->(.*?)<!--/cms-list:portfolio-\1-->~s', function ($m) use ($lang) {
        $rows = q('SELECT * FROM portfolio WHERE lang=? AND section=? ORDER BY sort, id', [$lang, $m[1]])->fetchAll();
        if (!$rows) return $m[0]; // baza boşdursa statik kartlar qalır
        $out = '';
        foreach ($rows as $r) if ($r['visible']) $out .= portfolio_card($r);
        return '<!--cms-list:portfolio-' . $m[1] . '-->' . $out . '<!--/cms-list:portfolio-' . $m[1] . '-->';
    }, $html);
}

/* ---------------- yazı kartları (siyahılar) ---------------- */

function post_card(array $p): string {
    $title = h($p['title']);
    $cover = $p['cover'] ? '<img src="' . h(asset_abs($p['cover'])) . '" alt="' . $title . '" width="1058" height="638" loading="lazy">' : '';
    return '<a class="card post" href="/' . h(post_path($p)) . '" data-cat="' . h($p['tag']) . '">' . $cover
        . "\n<div class=\"bd\"><span class=\"tag\">" . h($p['tag']) . '</span><h3>' . $title . '</h3><p>' . h($p['description']) . '</p>'
        . '<div class="meta"><span>' . ICO_CLOCK . h(read_label((int)$p['read_min'], $p['lang'])) . '</span><span>' . h(date_human($p['published_at'], $p['lang'])) . '</span></div></div></a>';
}

function lesson_row(array $p, int $n): string {
    return '<a class="card lesson-row" href="/' . h(post_path($p)) . '" data-cat="' . h($p['tag']) . '"><span class="n">' . sprintf('%02d', $n) . '</span><span><h3>' . h($p['title']) . '</h3>'
        . '<span class="meta"><span>' . ICO_CLOCK . h(read_label((int)$p['read_min'], $p['lang'], 'lesson')) . '</span></span></span><span class="go">'
        . (['en' => 'Read →', 'ru' => 'Читать →', 'tr' => 'Oku →', 'de' => 'Lesen →'][$p['lang']] ?? 'Oxu →') . '</span></a>';
}

/** bloq və dersler siyahılarına bazadakı yeni yazıları əlavə edir, redaktə/gizlədilmiş statik yazıları yeniləyir. */
function apply_post_lists(string $html, string $page): string {
    if (!preg_match('~^(?:(en|ru|tr|de)/)?(bloq|dersler)$~', $page, $m)) {
        return apply_static_card_edits($html);
    }
    $lang = $m[1] ?: 'az';
    $kind = $m[2] === 'bloq' ? 'blog' : 'lesson';
    $html = apply_static_card_edits($html);
    $rows = q("SELECT * FROM posts WHERE kind=? AND lang=? AND source='db' AND status='published' AND (published_at IS NULL OR published_at <= CURDATE()) ORDER BY published_at DESC, id DESC", [$kind, $lang])->fetchAll();
    if (!$rows) return $html;
    $listId = $kind === 'blog' ? 'post-list' : 'lesson-list';
    $pos = strpos($html, 'id="' . $listId . '"');
    if ($pos === false) return $html;
    $open = strpos($html, '>', $pos) + 1;
    $cards = '';
    foreach ($rows as $i => $r) $cards .= $kind === 'blog' ? post_card($r) : lesson_row($r, 0);
    if ($kind === 'lesson') {
        // nömrələri yenidən sırala
        $html = substr($html, 0, $open) . $cards . substr($html, $open);
        $k = 0;
        return preg_replace_callback('~(<a class="card lesson-row"[^>]*><span class="n">)\d+(</span>)~', function ($x) use (&$k) { $k++; return $x[1] . sprintf('%02d', $k) . $x[2]; }, $html);
    }
    return substr($html, 0, $open) . $cards . substr($html, $open);
}

/** Admin paneldə redaktə olunmuş və ya gizlədilmiş statik yazıların kartlarını bütün səhifələrdə yeniləyir. */
function apply_static_card_edits(string $html): string {
    static $rows = null;
    if ($rows === null) $rows = q("SELECT * FROM posts WHERE source='static' AND (edited=1 OR status<>'published')")->fetchAll();
    foreach ($rows as $r) {
        $path = preg_quote(post_path($r), '~');
        $re = '~<a class="card (post|lesson-row)[^"]*"[^>]*href="(?:\.\./|/)*' . $path . '"[^>]*>.*?</a>~s';
        $html = preg_replace_callback($re, function ($m) use ($r) {
            if ($r['status'] !== 'published') return '';
            $c = $m[0];
            $c = preg_replace('~<h3>.*?</h3>~s', '<h3>' . rx(h($r['title'])) . '</h3>', $c, 1);
            if ($m[1] === 'post') {
                $c = preg_replace('~(<h3>.*?</h3>)<p>.*?</p>~s', '$1<p>' . rx(h($r['description'])) . '</p>', $c, 1);
                if ($r['cover']) $c = preg_replace('~<img src="[^"]*"~', '<img src="' . rx(h(asset_abs($r['cover']))) . '"', $c, 1);
                $c = preg_replace('~<span class="tag">.*?</span>~s', '<span class="tag">' . rx(h($r['tag'])) . '</span>', $c, 1);
            }
            return $c;
        }, $html);
    }
    return $html;
}

/* ---------------- yazı səhifələri ---------------- */

function find_post(string $page): ?array {
    if (!preg_match(BK_POST_RE, $page, $m)) return null;
    $lang = $m[1] ?: 'az';
    $kind = $m[2] === 'bloq' ? 'blog' : 'lesson';
    return q('SELECT * FROM posts WHERE kind=? AND lang=? AND slug=?', [$kind, $lang, $m[3]])->fetch() ?: null;
}

/** h2 başlıqlarına id əlavə edir və məzmun cədvəlini qaytarır. */
function build_toc(string &$content): string {
    $items = [];
    $used = [];
    $content = preg_replace_callback('~<h2([^>]*)>(.*?)</h2>~s', function ($m) use (&$items, &$used) {
        $attrs = $m[1];
        if (preg_match('~\bid="([^"]+)"~', $attrs, $x)) $id = $x[1];
        else { $id = slugify(strip_tags($m[2])); $base = $id; $i = 2; while (isset($used[$id])) $id = $base . '-' . $i++; $attrs .= ' id="' . $id . '"'; }
        $used[$id] = 1;
        $items[] = '<li><a href="#' . h($id) . '">' . h(trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES, 'UTF-8'))) . '</a></li>';
        return '<h2' . $attrs . '>' . $m[2] . '</h2>';
    }, $content);
    return '<ol>' . implode('', $items) . '</ol>';
}

function post_meta_line(array $p): string {
    $l = $p['lang'];
    $s = '<time datetime="' . h((string)$p['published_at']) . '">' . h(date_human($p['published_at'], $l)) . '</time> · ' . h(read_label((int)$p['read_min'], $l));
    if ($p['updated_at'] && $p['published_at'] && substr($p['updated_at'], 0, 10) > $p['published_at']) {
        $lbl = ['en' => 'Updated: ', 'ru' => 'Обновлено: ', 'tr' => 'Güncellendi: ', 'de' => 'Aktualisiert: '][$l] ?? 'Yenilənib: ';
        $s .= ' · <span class="upd">' . $lbl . h(date_human(substr($p['updated_at'], 0, 10), $l)) . '</span>';
    }
    return $s;
}

function post_jsonld(array $p): string {
    $url = post_url($p);
    $home = BK_SITE . '/' . ($p['lang'] === 'az' ? '' : $p['lang'] . '/');
    $list = BK_SITE . '/' . ($p['lang'] === 'az' ? '' : $p['lang'] . '/') . BK_KIND_DIR[$p['kind']];
    $img = $p['cover'] ? BK_SITE . asset_abs($p['cover']) : BK_SITE . '/assets/img/xelil-bagirov.webp';
    $listName = ['az' => ['blog' => 'Bloq', 'lesson' => 'Dərslər'], 'en' => ['blog' => 'Blog', 'lesson' => 'Lessons'], 'ru' => ['blog' => 'Блог', 'lesson' => 'Уроки'], 'tr' => ['blog' => 'Blog', 'lesson' => 'Dersler'], 'de' => ['blog' => 'Blog', 'lesson' => 'Lektionen']][$p['lang']][$p['kind']];
    $g = ['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'BlogPosting', 'headline' => $p['title'], 'description' => $p['description'], 'image' => $img, 'inLanguage' => $p['lang'],
         'datePublished' => ld_date($p['published_at']), 'dateModified' => ld_date($p['updated_at'] ?: $p['published_at']),
         'author' => ['@id' => BK_SITE . '/#xelil'], 'publisher' => ['@id' => BK_SITE . '/#biznes'],
         'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url], 'articleSection' => $p['tag'],
         'wordCount' => str_word_count(strip_tags((string)$p['content']))],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => ['en' => 'Home', 'ru' => 'Главная', 'tr' => 'Ana sayfa', 'de' => 'Startseite'][$p['lang']] ?? 'Ana səhifə', 'item' => $home],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $listName, 'item' => $list],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $p['title'], 'item' => $url]]],
    ]];
    return '<script type="application/ld+json">' . json_encode($g, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>';
}

function related_html(array $p): string {
    $rows = q("SELECT * FROM posts WHERE kind=? AND lang=? AND status='published' AND id<>? AND cover<>'' ORDER BY (tag=?) DESC, published_at DESC LIMIT 3", [$p['kind'], $p['lang'], $p['id'], $p['tag']])->fetchAll();
    if (!$rows) return '';
    $t = ['az' => ['Oxumağa davam', 'Əlaqəli yazılar'], 'en' => ['Keep reading', 'Related posts'], 'ru' => ['Читайте также', 'Похожие статьи'], 'tr' => ['Okumaya devam', 'İlgili yazılar'], 'de' => ['Weiterlesen', 'Ähnliche Artikel']][$p['lang']];
    $cards = '';
    foreach ($rows as $r) $cards .= post_card($r);
    return '<section class="sec"><div class="wrap"><div class="sec-head"><div><span class="eyebrow">' . $t[0] . '</span><h2>' . $t[1] . '</h2></div></div><div class="grid g3">' . $cards . '</div></div></section>';
}

/** Yalnız bazada olan (yeni) yazını şablonla göstərir. */
function render_db_post(array $p): string {
    $tpl = file_get_contents(__DIR__ . '/tpl/post-' . $p['lang'] . '.html');
    $content = (string)$p['content'];
    $toc = build_toc($content);
    $url = post_url($p);
    $hreflang = '<link rel="alternate" hreflang="' . $p['lang'] . '" href="' . h($url) . '">' . ($p['lang'] === 'az' ? '<link rel="alternate" hreflang="x-default" href="' . h($url) . '">' : '');
    $dir = BK_KIND_DIR[$p['kind']];
    $lng = ['az' => '/' . $dir, 'en' => '/en/' . ($p['kind'] === 'blog' ? 'bloq' : 'dersler'), 'ru' => '/ru/' . ($p['kind'] === 'blog' ? 'bloq' : 'dersler'), 'tr' => '/tr/' . $dir, 'de' => '/de/' . $dir];
    $lng[$p['lang']] = '/' . post_path($p);
    $img = $p['cover'] ? BK_SITE . asset_abs($p['cover']) : BK_SITE . '/assets/img/xelil-bagirov.webp';
    $map = [
        '{{SEO_TITLE}}' => h(($p['seo_title'] ?: $p['title']) . ' | ' . ($p['lang'] === 'az' ? 'Xəlil Bağırov' : 'Khalil Baghirov')),
        '{{HREFLANG}}' => $hreflang, '{{JSONLD}}' => post_jsonld($p), '{{URL}}' => h($url),
        '{{OG_IMAGE}}' => h($img), '{{COVER}}' => h($p['cover'] ? asset_abs($p['cover']) : '/assets/img/xelil-bagirov.webp'),
        '{{LNG_AZ}}' => $lng['az'], '{{LNG_EN}}' => $lng['en'], '{{LNG_RU}}' => $lng['ru'], '{{LNG_TR}}' => $lng['tr'], '{{LNG_DE}}' => $lng['de'],
        '{{DESC}}' => h($p['description']), '{{TITLE}}' => h($p['title']), '{{TAG}}' => h($p['tag']),
        '{{META}}' => post_meta_line($p), '{{TOC}}' => $toc, '{{RELATED}}' => related_html($p),
    ];
    $html = strtr($tpl, $map);
    return str_replace('{{CONTENT}}', $content, $html); // məzmun sonda, içində {{...}} olsa toxunulmasın
}

/** Statik yazını admin paneldəki redaktə ilə göstərir (orijinal fayl şablon kimi istifadə olunur). */
function render_edited_static(string $html, array $p): string {
    $title = h($p['title']);
    $seo = h(($p['seo_title'] ?: $p['title']) . ' | ' . ($p['lang'] === 'az' ? 'Xəlil Bağırov' : 'Khalil Baghirov'));
    $desc = h($p['description']);
    $html = preg_replace('~<title>.*?</title>~s', '<title>' . rx($seo) . '</title>', $html, 1);
    $html = preg_replace('~(<meta[^>]*name="description"[^>]*content=")[^"]*(")~', '${1}' . rx($desc) . '$2', $html, 1);
    $html = preg_replace('~(<meta content=")[^"]*("\s+name="description")~', '${1}' . rx($desc) . '$2', $html, 1);
    foreach (['og:title', 'twitter:title'] as $k) {
        $html = preg_replace('~(<meta[^>]*(?:property|name)="' . $k . '"[^>]*content=")[^"]*(")~', '${1}' . rx($title) . '$2', $html, 1);
        $html = preg_replace('~(<meta content=")[^"]*("\s+(?:property|name)="' . $k . '")~', '${1}' . rx($title) . '$2', $html, 1);
    }
    foreach (['og:description', 'twitter:description'] as $k) {
        $html = preg_replace('~(<meta[^>]*(?:property|name)="' . $k . '"[^>]*content=")[^"]*(")~', '${1}' . rx($desc) . '$2', $html, 1);
        $html = preg_replace('~(<meta content=")[^"]*("\s+(?:property|name)="' . $k . '")~', '${1}' . rx($desc) . '$2', $html, 1);
    }
    $html = preg_replace('~(<header class="wrap article-hero"><span class="tag">).*?(</span><h1>).*?(</h1>)~s', '${1}' . rx(h($p['tag'])) . '${2}' . rx($title) . '$3', $html, 1);
    $html = preg_replace('~(<p class="lead dek">).*?(</p>)~s', '${1}' . rx($desc) . '$2', $html, 1);
    if ($p['cover']) $html = preg_replace('~(<figure class="cover"[^>]*><img[^>]*?src=")[^"]*(")~', '${1}' . rx(h(asset_abs($p['cover']))) . '$2', $html, 1);
    $html = preg_replace('~(<div class="author-line">.*?<small>).*?(</small>)~s', '${1}' . rx(post_meta_line($p)) . '$2', $html, 1);
    $content = (string)$p['content'];
    $toc = build_toc($content);
    $html = preg_replace('~(<nav[^>]*class="card toc"[^>]*><h2>[^<]*</h2>)<ol>.*?</ol>~s', '${1}' . rx($toc), $html, 1);
    if (preg_match('~<div class="prose" data-article(?:="")?>~', $html, $m, PREG_OFFSET_CAPTURE)) {
        $start = $m[0][1];
        $close = div_close_pos($html, $start);
        if ($close > 0) $html = substr($html, 0, $start) . '<div class="prose" data-article>' . $content . substr($html, $close);
    }
    // JSON-LD başlıq/təsvir
    $html = preg_replace_callback('~<script type="application/ld\+json">(.*?)</script>~s', function ($m) use ($p) {
        $j = json_decode($m[1], true);
        if (!is_array($j) || empty($j['@graph'])) return $m[0];
        foreach ($j['@graph'] as &$n) {
            if (($n['@type'] ?? '') === 'BlogPosting') { $n['headline'] = $p['title']; $n['description'] = $p['description']; if ($p['updated_at']) $n['dateModified'] = ld_date($p['updated_at']); }
        }
        return '<script type="application/ld+json">' . json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>';
    }, $html, 1);
    return $html;
}

/* ---------------- statik yazıların idxalı ---------------- */

function parse_static_post(string $file, string $kind, string $lang, string $slug): ?array {
    $s = file_get_contents($file);
    if (!preg_match('~<h1>(.*?)</h1>~s', $s, $h1)) return null;
    $get = function (string $re) use ($s) { return preg_match($re, $s, $m) ? html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : ''; };
    $title = trim(html_entity_decode(strip_tags($h1[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $seo = $get('~<title>(.*?)</title>~s');
    $seo = preg_replace('~\s*\|\s*(Xəlil Bağırov|Khalil Baghirov|Халил Багиров)\s*$~u', '', $seo);
    $desc = $get('~<meta[^>]*name="description"[^>]*content="([^"]*)"~') ?: $get('~<meta content="([^"]*)"\s+name="description"~');
    $tag = $get('~<header class="wrap article-hero"><span class="tag">(.*?)</span>~s');
    $cover = $get('~<figure class="cover"[^>]*>.*?<img[^>]*?src="([^"]+)"~s');
    $date = $get('~<time datetime="([\d-]+)"~');
    $read = preg_match('~</time>\s*·\s*(\d+)~u', $s, $r) ? (int)$r[1] : 5;
    $content = '';
    if (preg_match('~<div class="prose" data-article(?:="")?>~', $s, $m, PREG_OFFSET_CAPTURE)) {
        $start = $m[0][1] + strlen($m[0][0]);
        $close = div_close_pos($s, $m[0][1]);
        if ($close > 0) $content = substr($s, $start, $close - $start);
    }
    return ['kind' => $kind, 'lang' => $lang, 'slug' => $slug, 'title' => $title, 'seo_title' => $seo, 'description' => $desc, 'tag' => $tag,
        'cover' => asset_abs($cover), 'content' => $content, 'read_min' => $read, 'published_at' => $date ?: null];
}

/** Statik yazıları bazaya əlavə edir. Artıq olanlara toxunmur. */
function import_static_posts(): array {
    $added = 0; $skipped = 0;
    foreach (['az' => '', 'en' => 'en/', 'ru' => 'ru/', 'tr' => 'tr/', 'de' => 'de/'] as $lang => $pre) {
        foreach (BK_KIND_DIR as $kind => $dir) {
            foreach (glob(BK_ROOT . '/' . $pre . $dir . '/*.html') ?: [] as $f) {
                $slug = basename($f, '.html');
                $exists = q('SELECT id FROM posts WHERE kind=? AND lang=? AND slug=?', [$kind, $lang, $slug])->fetchColumn();
                if ($exists) { $skipped++; continue; }
                $p = parse_static_post($f, $kind, $lang, $slug);
                if (!$p) continue;
                q("INSERT INTO posts (kind,lang,slug,title,seo_title,description,tag,cover,content,read_min,status,source,edited,published_at) VALUES (?,?,?,?,?,?,?,?,?,?, 'published','static',0,?)",
                    [$p['kind'], $p['lang'], $p['slug'], $p['title'], $p['seo_title'], $p['description'], $p['tag'], $p['cover'], $p['content'], $p['read_min'], $p['published_at']]);
                $added++;
            }
        }
    }
    return [$added, $skipped];
}

function import_portfolio_seed(): int {
    if ((int)q('SELECT COUNT(*) FROM portfolio')->fetchColumn() > 0) return 0;
    $seed = json_decode((string)file_get_contents(__DIR__ . '/seed-portfolio.json'), true) ?: [];
    foreach ($seed as $it) {
        q('INSERT INTO portfolio (lang,section,sort,size,name,category,url,host,description,tags,image,image_alt,shot_type,shot_label,filter_cat,img_w,img_h,visible) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1)',
            [$it['lang'], $it['section'], $it['sort'], $it['size'], $it['name'], $it['category'], $it['url'] ?? '', $it['host'], $it['description'], implode(', ', $it['tags']), $it['image'], $it['image_alt'], $it['shot_type'] ? 1 : 0, $it['shot_label'], $it['filter_cat'] ?? '', $it['img_w'] ?? 1075, $it['img_h'] ?? 666]);
    }
    return count($seed);
}

/**
 * IndexNow: yeni və ya dəyişmiş səhifəni Bing, Yandex və digərlərinə dərhal bildirir.
 * ChatGPT axtarışı və Copilot Bing indeksindən istifadə edir, ona görə yeni yazı AI cavablarına daha tez düşür.
 * Açar faylı saytın kökündədir: /86df929e77ce663e93817170e5df3276.txt
 */
const BK_INDEXNOW_KEY = '86df929e77ce663e93817170e5df3276';
function indexnow_ping(array $urls): void {
    $urls = array_values(array_unique(array_filter($urls)));
    if (!$urls || !function_exists('curl_init')) return;
    $body = json_encode(['host' => parse_url(BK_SITE, PHP_URL_HOST), 'key' => BK_INDEXNOW_KEY,
        'keyLocation' => BK_SITE . '/' . BK_INDEXNOW_KEY . '.txt', 'urlList' => $urls], JSON_UNESCAPED_SLASHES);
    try {
        $ch = curl_init('https://api.indexnow.org/indexnow');
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 4, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8']]);
        curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code >= 400) error_log('indexnow: HTTP ' . $code);
    } catch (Throwable $e) { error_log('indexnow: ' . $e->getMessage()); }
}
