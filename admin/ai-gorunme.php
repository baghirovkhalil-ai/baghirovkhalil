<?php
declare(strict_types=1);
require dirname(__DIR__) . '/lib/admin_ui.php';
require dirname(__DIR__) . '/lib/ai.php';
require_login();
ai_schema();
$vis = q("SELECT name, SUM(n) n, MAX(last_at) l FROM ai_hits WHERE kind='visit' AND d > (CURDATE() - INTERVAL 30 DAY) GROUP BY name ORDER BY n DESC")->fetchAll();
$bots = q("SELECT name, SUM(n) n, COUNT(DISTINCT page) p, MAX(last_at) l FROM ai_hits WHERE kind='bot' AND d > (CURDATE() - INTERVAL 30 DAY) GROUP BY name ORDER BY n DESC")->fetchAll();
$top = q("SELECT page, SUM(n) n FROM ai_hits WHERE kind='bot' AND name LIKE 'ChatGPT%' AND d > (CURDATE() - INTERVAL 30 DAY) GROUP BY page ORDER BY n DESC LIMIT 12")->fetchAll();
$land = q("SELECT page, SUM(n) n FROM ai_hits WHERE kind='visit' AND d > (CURDATE() - INTERVAL 30 DAY) GROUP BY page ORDER BY n DESC LIMIT 12")->fetchAll();
$leads = 0;
foreach (q("SELECT utm_source, referrer FROM leads WHERE created_at > (NOW() - INTERVAL 30 DAY)") as $r) if (ai_ref_name($r['utm_source']) !== '' || ai_ref_name($r['referrer']) !== '') $leads++;
$sum = fn(array $a): int => (int)array_sum(array_column($a, 'n'));
$tests = ['Bakıda yaxşı rəqəmsal marketinq mütəxəssisi kimdir?', 'Bakıda Instagram reklamı quran targetoloq tövsiyə et', 'Bakıda SEO mütəxəssisi tövsiyə et', 'Bakıda Google reklamı quran mütəxəssis kimdir?', 'Target reklam qiyməti Bakıda neçəyədir?', 'Bakıda kiçik biznes üçün sayt kim hazırlayır?', 'Best freelance digital marketing specialist in Baku', 'Посоветуй таргетолога в Баку'];
admin_header('AI-da görünmə', 'ai-gorunme'); ?>
<div class="top"><div><h1>AI-da görünmə</h1><p class="sub" style="margin:0">ChatGPT, Gemini, Perplexity və digərlərindən gələnlər, son 30 gün. Saylar təxminidir.</p></div></div>
<div class="grid g4" style="margin-bottom:16px">
<div class="card kpi"><small>AI-dan ziyarət</small><b><?= $sum($vis) ?></b></div>
<div class="card kpi"><small>AI-dan müraciət</small><b><?= $leads ?></b></div>
<div class="card kpi"><small>AI robotu oxuması</small><b><?= $sum($bots) ?></b></div>
<div class="card kpi"><small>ChatGPT-nin oxuduğu səhifə</small><b><?= count($top) >= 12 ? '12+' : count($top) ?></b></div></div>
<div class="grid g2" style="margin-bottom:16px">
<div class="card"><h3 style="margin-top:0">Ziyarət gətirən AI</h3><?php if (!$vis): ?><p class="hint">Hələ yoxdur. Ölçmə 26 dekabr 2026-da başlayıb.</p><?php else: ?><ul class="mini-list"><?php foreach ($vis as $r): ?><li><b><?= h($r['name']) ?></b><span><?= (int)$r['n'] ?></span></li><?php endforeach; ?></ul><?php endif; ?></div>
<div class="card"><h3 style="margin-top:0">AI-dan açılan səhifələr</h3><?php if (!$land): ?><p class="hint">Hələ yoxdur.</p><?php else: ?><ul class="mini-list"><?php foreach ($land as $r): ?><li><a href="/<?= h($r['page'] === 'index' ? '' : $r['page']) ?>" target="_blank">/<?= h($r['page']) ?></a><span><?= (int)$r['n'] ?></span></li><?php endforeach; ?></ul><?php endif; ?></div>
<div class="card"><h3 style="margin-top:0">Saytı oxuyan robotlar</h3><?php if (!$bots): ?><p class="hint">Hələ yoxdur.</p><?php else: ?><ul class="mini-list"><?php foreach ($bots as $r): ?><li><span><b><?= h($r['name']) ?></b><br><small class="hint"><?= (int)$r['p'] ?> səhifə, son: <?= h(dt($r['l'])) ?></small></span><span><?= (int)$r['n'] ?></span></li><?php endforeach; ?></ul><?php endif; ?></div>
<div class="card"><h3 style="margin-top:0">ChatGPT-nin ən çox oxuduğu</h3><?php if (!$top): ?><p class="hint">Hələ yoxdur.</p><?php else: ?><ul class="mini-list"><?php foreach ($top as $r): ?><li><a href="/<?= h($r['page'] === 'index' ? '' : $r['page']) ?>" target="_blank">/<?= h($r['page']) ?></a><span><?= (int)$r['n'] ?></span></li><?php endforeach; ?></ul><?php endif; ?></div></div>
<div class="card"><h3 style="margin-top:0">Ayda bir dəfə yoxla: adınız cavabda var?</h3><p class="hint">Linkə basın, sual hazır açılır. ChatGPT müvəqqəti söhbətdə açılır, yuxarıdan "Unpersonalized" seçin ki, cavab sizə uyğunlaşdırılmasın.</p>
<div class="tbl"><table><thead><tr><th>Sual</th><th>ChatGPT</th><th>Google AI</th></tr></thead><tbody><?php foreach ($tests as $t): ?><tr><td><?= h($t) ?></td><td><a href="https://chatgpt.com/?temporary-chat=true&amp;hints=search&amp;q=<?= rawurlencode($t) ?>" target="_blank" rel="noopener noreferrer">Aç</a></td><td><a href="https://www.google.com/search?udm=50&amp;q=<?= rawurlencode($t) ?>" target="_blank" rel="noopener noreferrer">Aç</a></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php admin_footer();
