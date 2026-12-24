<?php
declare(strict_types=1);
require dirname(__DIR__) . '/lib/admin_ui.php';
require dirname(__DIR__) . '/lib/chat.php';
require_login();
chat_schema();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = (string)($_POST['a'] ?? '');
    $c = ai_config();
    if ($a === 'key') {
        $k = trim((string)($_POST['key'] ?? ''));
        if ($k !== '' && !preg_match('~^[A-Za-z0-9_.-]{20,200}$~', $k)) flash('Açar düzgün görünmür. Boşluqsuz, tam kopyalayın.', 'err');
        else {
            if ($k !== '') $c['key'] = $k;
            $c['paid'] = !empty($_POST['paid']);
            flash(ai_config_save($c) ? 'Yadda saxlanıldı.' : 'Fayl yazılmadı.', 'ok');
        }
    } elseif ($a === 'del_key') { unset($c['key']); ai_config_save($c); flash('Açar silindi. Köməkçi hazır cavablarla işləyir.');
    } elseif ($a === 'test') {
        $err = null; $t0 = microtime(true);
        $r = chat_ai('Azərbaycan dilində bir qısa cümlə ilə cavab ver.', [['role' => 'user', 'parts' => [['text' => 'Salam! İşləyirsən?']]]], $err);
        if ($r !== null) { setting_set('chat_error', ''); flash('AI cavab verdi (' . round(microtime(true) - $t0, 1) . ' san): ' . mb_substr($r, 0, 160)); }
        else flash('AI cavab vermədi: ' . $err, 'err');
    } elseif ($a === 'toggle') { $on = setting('chat_on', '1') === '1'; setting_set('chat_on', $on ? '0' : '1'); flash($on ? 'Köməkçi söndürüldü.' : 'Köməkçi yandırıldı.');
    } elseif ($a === 'delete' && preg_match('~^[a-f0-9]{32}$~', (string)($_POST['sid'] ?? ''))) {
        q('DELETE FROM chat_msgs WHERE sid=?', [$_POST['sid']]); q('DELETE FROM chat_sessions WHERE sid=?', [$_POST['sid']]); flash('Söhbət silindi.');
    }
    redirect('/admin/chats');
}

$sid = (string)($_GET['sid'] ?? '');
if (preg_match('~^[a-f0-9]{32}$~', $sid) && ($s = q('SELECT * FROM chat_sessions WHERE sid=?', [$sid])->fetch())) {
    admin_header('Söhbət', 'chats'); ?>
<div class="top"><div><h1>Söhbət</h1><p class="sub" style="margin:0"><?= h(dt($s['created_at'])) ?> · <?= h(strtoupper($s['lang'])) ?> · /<?= h($s['page']) ?></p></div>
<div class="acts"><?php if ($s['lead_id']): ?><a class="btn p" href="/admin/lead?id=<?= (int)$s['lead_id'] ?>">Müraciətə bax</a><?php endif; ?><a class="btn" href="/admin/chats">Siyahıya qayıt</a>
<form method="post"><?= csrf_field() ?><input type="hidden" name="sid" value="<?= h($sid) ?>"><button class="btn d" name="a" value="delete" data-confirm="Söhbət silinsin?">Sil</button></form></div></div>
<div class="card" style="max-width:760px"><?php foreach (q('SELECT * FROM chat_msgs WHERE sid=? ORDER BY id', [$sid]) as $m): $u = $m['role'] === 'user'; ?>
<div style="margin:0 0 12px;display:flex;justify-content:<?= $u ? 'flex-end' : 'flex-start' ?>"><div style="max-width:82%;padding:10px 14px;border-radius:14px;white-space:pre-wrap;overflow-wrap:anywhere;background:<?= $u ? 'var(--pl)' : '#F1F5F9' ?>"><?= h($m['text']) ?><small style="display:block;color:var(--mut);margin-top:4px"><?= h(date('H:i', strtotime($m['created_at']))) ?><?= $u ? '' : ($m['mode'] === 'ai' ? ' · AI' : ' · hazır cavab') ?><?= $m['na'] ? ' · cavab tapılmadı' : '' ?></small></div></div>
<?php endforeach; ?></div>
<?php admin_footer(); exit; }

$c = ai_config(); $has = !empty($c['key']); $on = setting('chat_on', '1') === '1'; $err = setting('chat_error');
$st = q("SELECT COUNT(*) s, SUM(lead_id IS NOT NULL) l FROM chat_sessions WHERE n>0 AND created_at > (NOW() - INTERVAL 30 DAY)")->fetch();
$ai = (int)q("SELECT COUNT(*) FROM chat_msgs WHERE mode='ai' AND created_at > (NOW() - INTERVAL 1 DAY)")->fetchColumn();
$na = q("SELECT b.sid, b.created_at, (SELECT u.text FROM chat_msgs u WHERE u.sid=b.sid AND u.role='user' AND u.id<b.id ORDER BY u.id DESC LIMIT 1) t FROM chat_msgs b WHERE b.na=1 ORDER BY b.id DESC LIMIT 12")->fetchAll();
$rows = q("SELECT s.*, (SELECT m.text FROM chat_msgs m WHERE m.sid=s.sid AND m.role='user' ORDER BY m.id LIMIT 1) q1 FROM chat_sessions s WHERE s.n>0 OR s.lead_id IS NOT NULL ORDER BY s.last_at DESC LIMIT 100")->fetchAll();
admin_header('AI köməkçi', 'chats');
?>
<div class="top"><div><h1>AI köməkçi</h1><p class="sub" style="margin:0">Saytdakı söhbətlər. 90 gündən köhnələr avtomatik silinir.</p></div>
<form method="post"><?= csrf_field() ?><button class="btn" name="a" value="toggle"><?= $on ? 'Köməkçini söndür' : 'Köməkçini yandır' ?></button></form></div>
<div class="grid g4" style="margin-bottom:16px">
<div class="card kpi"><small>Söhbət (30 gün)</small><b><?= (int)$st['s'] ?></b></div>
<div class="card kpi"><small>Müraciətə çevrilən</small><b><?= (int)$st['l'] ?></b></div>
<div class="card kpi"><small>AI cavabı (24 saat)</small><b><?= $ai ?></b><span>limit <?= empty($c['paid']) ? 480 : 3000 ?></span></div>
<div class="card kpi"><small>Vəziyyət</small><b style="font-size:20px"><?= !$on ? 'Sönülü' : ($has ? 'AI işləyir' : 'Hazır cavablar') ?></b></div></div>
<div class="grid g2" style="margin-bottom:16px">
<form class="card" method="post" autocomplete="off"><?= csrf_field() ?>
<h3 style="margin-top:0">Gemini API açarı</h3><p class="hint"><a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener">aistudio.google.com/apikey</a> səhifəsindən pulsuz alınır. Yalnız serverdə saxlanılır, saytda görünmür.</p>
<div class="fld"><label for="k">Açar</label><input id="k" name="key" type="password" autocomplete="off" placeholder="<?= $has ? '•••••••• saxlanılıb' : 'Buraya yapışdırın' ?>"></div>
<p><label><input type="checkbox" name="paid" value="1"<?= empty($c['paid']) ? '' : ' checked' ?>> Google hesabımda ödəniş aktivdir</label><br><small class="hint">Pulsuz planda Avropa ziyarətçilərinə hazır cavablar verilir (Google qaydası).</small></p>
<div class="acts"><button class="btn p" name="a" value="key">Saxla</button><?php if ($has): ?><button class="btn" name="a" value="test">Yoxla</button><button class="btn d" name="a" value="del_key" data-confirm="Açar silinsin?">Açarı sil</button><?php endif; ?></div>
<?php if ($err !== ''): ?><p class="hint">Son xəta: <?= h($err) ?></p><?php endif; ?></form>
<div class="card"><h3 style="margin-top:0">Cavabı tapılmayan suallar</h3><p class="hint">Bunlar bloq mövzusu və ya sual-cavab üçün hazır ideyadır.</p>
<?php if (!$na): ?><p class="hint">Hələ yoxdur.</p><?php else: ?><ul class="mini-list"><?php foreach ($na as $x): ?><li><a href="/admin/chats?sid=<?= h($x['sid']) ?>"><?= h(mb_strimwidth((string)$x['t'], 0, 90, '…')) ?></a><span><?= h(date('d.m', strtotime($x['created_at']))) ?></span></li><?php endforeach; ?></ul><?php endif; ?></div></div>
<?php if (!$rows): ?><div class="card empty">Hələ söhbət yoxdur.</div><?php else: ?>
<div class="tbl"><table><thead><tr><th>Tarix</th><th>İlk sual</th><th>Mesaj</th><th>Dil</th><th>Səhifə</th><th>Müraciət</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td style="white-space:nowrap"><?= h(dt($r['last_at'])) ?></td><td><a href="/admin/chats?sid=<?= h($r['sid']) ?>"><b><?= h(mb_strimwidth((string)$r['q1'], 0, 110, '…')) ?></b></a></td><td><?= (int)$r['n'] ?></td><td><?= h(strtoupper($r['lang'])) ?></td><td><span class="m">/<?= h($r['page']) ?></span></td><td><?php if ($r['lead_id']): ?><a href="/admin/lead?id=<?= (int)$r['lead_id'] ?>">Var</a><?php else: ?>—<?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php admin_footer();
