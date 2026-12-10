<?php
declare(strict_types=1);
require dirname(__DIR__) . '/lib/admin_ui.php';
require_login();

$type = (string)($_GET['type'] ?? '');
$status = (string)($_GET['status'] ?? '');
$qs = trim((string)($_GET['q'] ?? ''));
$from = (string)($_GET['from'] ?? '');
$to = (string)($_GET['to'] ?? '');

$where = []; $p = [];
if (isset(LEAD_TYPES[$type])) { $where[] = 'type=?'; $p[] = $type; }
if (isset(LEAD_STATUS[$status])) { $where[] = 'status=?'; $p[] = $status; }
if ($qs !== '') { $where[] = '(name LIKE ? OR phone LIKE ? OR email LIKE ? OR business LIKE ? OR message LIKE ? OR notes LIKE ?)'; array_push($p, ...array_fill(0, 6, '%' . $qs . '%')); }
if (preg_match('~^\d{4}-\d{2}-\d{2}$~', $from)) { $where[] = 'created_at >= ?'; $p[] = $from . ' 00:00:00'; }
if (preg_match('~^\d{4}-\d{2}-\d{2}$~', $to)) { $where[] = 'created_at <= ?'; $p[] = $to . ' 23:59:59'; }
$w = $where ? ' WHERE ' . implode(' AND ', $where) : '';

if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="muracietler-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // Excel üçün UTF-8 BOM
    $cols = ['id', 'created_at', 'type', 'status', 'name', 'phone', 'email', 'business', 'service', 'sector', 'goal', 'start_when', 'course', 'score', 'message', 'notes', 'lang', 'page', 'utm_source', 'utm_medium', 'utm_campaign'];
    fputcsv($out, $cols, ';');
    foreach (q('SELECT ' . implode(',', $cols) . ' FROM leads' . $w . ' ORDER BY id DESC', $p) as $r) fputcsv($out, array_map(fn($x) => preg_match('~^[=@]|^[+\-](?!\d)~', (string)$x) ? "'" . $x : $x, $r), ';');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ids = array_map('intval', (array)($_POST['ids'] ?? []));
    $act = (string)($_POST['bulk'] ?? '');
    if ($ids && isset(LEAD_STATUS[$act])) {
        q('UPDATE leads SET status=?, updated_at=NOW() WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', [$act, ...$ids]);
        flash(count($ids) . ' müraciətin statusu dəyişdi.');
    } elseif ($ids && $act === 'delete') {
        q('DELETE FROM leads WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids);
        flash(count($ids) . ' müraciət silindi.');
    }
    redirect('/admin/leads?' . http_build_query(array_filter(compact('type', 'status', 'from', 'to') + ['q' => $qs])));
}

$page = max(1, (int)($_GET['page'] ?? 1));
$per = 50;
$total = (int)q('SELECT COUNT(*) FROM leads' . $w, $p)->fetchColumn();
$rows = q('SELECT * FROM leads' . $w . ' ORDER BY id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), $p)->fetchAll();
$qsBase = array_filter(compact('type', 'status', 'from', 'to') + ['q' => $qs]);

admin_header('Müraciətlər', 'leads');
?>
<div class="top"><div><h1>Müraciətlər</h1><p class="sub" style="margin:0">Saytdakı brief, test, kurs və əlaqə formalarından gələnlər. Cəmi: <?= $total ?></p></div>
<a class="btn" href="/admin/leads?<?= h(http_build_query($qsBase + ['export' => 1])) ?>">CSV / Excel yüklə</a></div>

<form class="filters" method="get">
<input type="search" name="q" value="<?= h($qs) ?>" placeholder="Ad, telefon, biznes, qeyd..." style="min-width:240px">
<select name="type"><option value="">Bütün növlər</option><?php foreach (LEAD_TYPES as $k => $l): ?><option value="<?= $k ?>"<?= $type === $k ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select>
<select name="status"><option value="">Bütün statuslar</option><?php foreach (LEAD_STATUS as $k => $l): ?><option value="<?= $k ?>"<?= $status === $k ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select>
<input type="date" name="from" value="<?= h($from) ?>" title="Bu tarixdən"><input type="date" name="to" value="<?= h($to) ?>" title="Bu tarixədək">
<button class="btn" type="submit">Filtrlə</button><?php if ($qsBase): ?><a href="/admin/leads">Təmizlə</a><?php endif; ?>
</form>

<?php if (!$rows): ?><div class="card empty">Müraciət tapılmadı.</div><?php else: ?>
<form method="post"><?= csrf_field() ?>
<div class="filters"><select name="bulk"><option value="">Seçilənlər üçün...</option><?php foreach (LEAD_STATUS as $k => $l): ?><option value="<?= $k ?>">Status: <?= h($l) ?></option><?php endforeach; ?><option value="delete">Sil</option></select>
<button class="btn s" type="submit" data-confirm="Seçilən müraciətlərə tətbiq edilsin?">Tətbiq et</button></div>
<div class="tbl"><table><thead><tr><th><input type="checkbox" onclick="document.querySelectorAll('.ck').forEach(c=>c.checked=this.checked)"></th><th>Tarix</th><th>Kim</th><th>Nə istəyir</th><th>Növ</th><th>Mənbə</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $l): $wa = wa_link($l['phone'], 'Salam ' . $l['name'] . '! Xəlil Bağırovdur, saytdakı müraciətinizə görə yazıram.'); ?>
<tr><td><input class="ck" type="checkbox" name="ids[]" value="<?= (int)$l['id'] ?>"></td>
<td style="white-space:nowrap"><?= h(dt($l['created_at'])) ?></td>
<td><a href="/admin/lead?id=<?= (int)$l['id'] ?>"><b><?= h($l['name'] ?: 'Adsız') ?></b></a><span class="m"><?= h(trim($l['phone'] . ' ' . $l['business'])) ?></span></td>
<td><?= h($l['service'] ?: $l['course']) ?><?php if ($l['score'] !== null): ?> <span class="m">Test: <?= (int)$l['score'] ?>%</span><?php endif; ?><?php if ($l['goal']): ?><span class="m"><?= h($l['goal'] . ($l['start_when'] ? ' · ' . $l['start_when'] : '')) ?></span><?php endif; ?></td>
<td><span class="tagx"><?= h(LEAD_TYPES[$l['type']] ?? $l['type']) ?></span></td>
<td><span class="m"><?= h($l['utm_source'] ? $l['utm_source'] . ($l['utm_campaign'] ? ' / ' . $l['utm_campaign'] : '') : ($l['referrer'] ? parse_url($l['referrer'], PHP_URL_HOST) : '—')) ?></span></td>
<td><?= badge($l['status']) ?></td>
<td><?php if ($wa): ?><a class="btn s" href="<?= h($wa) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div></form>
<?php if ($total > $per): ?><div class="filters" style="margin-top:14px"><?php for ($i = 1; $i <= (int)ceil($total / $per); $i++): ?><a class="btn s<?= $i === $page ? ' p' : '' ?>" href="/admin/leads?<?= h(http_build_query($qsBase + ['page' => $i])) ?>"><?= $i ?></a><?php endfor; ?></div><?php endif; ?>
<?php endif; ?>
<?php admin_footer();
