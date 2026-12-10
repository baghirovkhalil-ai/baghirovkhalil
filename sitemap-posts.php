<?php
declare(strict_types=1);
// Admin paneldə yaradılan yazıların sitemap-i (statik səhifələr əsas sitemap.xml-dədir).
require __DIR__ . '/lib/bootstrap.php';
header('Content-Type: application/xml; charset=UTF-8');
header('Cache-Control: public, max-age=3600');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
if (bk_installed()) {
    try {
        require __DIR__ . '/lib/cms.php';
        $rows = q("SELECT kind,lang,slug,published_at,updated_at FROM posts WHERE source='db' AND status='published' AND (published_at IS NULL OR published_at <= CURDATE()) ORDER BY published_at DESC");
        foreach ($rows as $r) {
            $mod = substr((string)($r['updated_at'] ?: $r['published_at']), 0, 10);
            echo '<url><loc>' . h(post_url($r)) . '</loc>' . ($mod ? '<lastmod>' . h($mod) . '</lastmod>' : '') . "</url>\n";
        }
    } catch (Throwable $e) { error_log('sitemap: ' . $e->getMessage()); }
}
echo '</urlset>';
