<?php
declare(strict_types=1);

// Saytın kökü (public_html) və veb-dən kənar məlumat qovluğu (config + yüklənən şəkillər).
define('BK_ROOT', dirname(__DIR__));
define('BK_DATA', dirname(BK_ROOT) . '/bk-data');
define('BK_CONFIG', BK_DATA . '/config.php');
define('BK_UPLOADS', BK_DATA . '/uploads');
define('BK_SITE', 'https://baghirovkhalil.com');

date_default_timezone_set('Asia/Baku');
mb_internal_encoding('UTF-8');

function bk_installed(): bool { return is_file(BK_CONFIG); }

function bk_config(): array {
    static $c = null;
    if ($c === null) $c = bk_installed() ? (require BK_CONFIG) : [];
    return $c;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = bk_config();
    if (!$c) throw new RuntimeException('not installed');
    $pdo = new PDO('mysql:host=' . $c['db_host'] . ';dbname=' . $c['db_name'] . ';charset=utf8mb4', $c['db_user'], $c['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '+04:00'");
    return $pdo;
}

function q(string $sql, array $p = []): PDOStatement { $st = db()->prepare($sql); $st->execute($p); return $st; }

function h(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function setting(string $k, string $default = ''): string {
    try { $v = q('SELECT v FROM settings WHERE k=?', [$k])->fetchColumn(); } catch (Throwable $e) { return $default; }
    return ($v === false || $v === null || $v === '') ? $default : (string)$v;
}
function setting_set(string $k, string $v): void {
    q('INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)', [$k, $v]);
}

/**
 * Ziyarətçinin real IP-si. Sayt Hostinger CDN arxasındadır: CDN real IP-ni X-Forwarded-For siyahısının SONUNA əlavə edir.
 * Siyahının əvvəlini istənilən adam özü yaza bilər, ona görə yalnız sağdan ilk ictimai IP götürülür
 * (əks halda hücumçu hər sorğuda saxta IP göndərib giriş limitini keçə bilərdi).
 */
function client_ip(): string {
    $remote = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $xff = (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '');
    if ($xff !== '') {
        $parts = array_reverse(array_map('trim', explode(',', $xff)));
        foreach ($parts as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return $ip;
        }
    }
    return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '';
}

/** Azərbaycan hərflərini latın slug-a çevirir. */
function slugify(string $s): string {
    $map = ['ə'=>'e','Ə'=>'e','ı'=>'i','İ'=>'i','ö'=>'o','Ö'=>'o','ü'=>'u','Ü'=>'u','ş'=>'s','Ş'=>'s','ç'=>'c','Ç'=>'c','ğ'=>'g','Ğ'=>'g',
        'а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'e','ж'=>'zh','з'=>'z','и'=>'i','й'=>'y','к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o','п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ф'=>'f','х'=>'h','ц'=>'ts','ч'=>'ch','ш'=>'sh','щ'=>'sch','ъ'=>'','ы'=>'y','ь'=>'','э'=>'e','ю'=>'yu','я'=>'ya'];
    $s = strtr(mb_strtolower(strtr($s, $map)), $map);
    $s = preg_replace('~[^a-z0-9]+~', '-', $s);
    return trim((string)$s, '-') ?: 'yazi';
}

const BK_MONTHS = [
    'az' => ['yanvar','fevral','mart','aprel','may','iyun','iyul','avqust','sentyabr','oktyabr','noyabr','dekabr'],
    'en' => ['January','February','March','April','May','June','July','August','September','October','November','December'],
    'ru' => ['января','февраля','марта','апреля','мая','июня','июля','августа','сентября','октября','ноября','декабря'],
    'tr' => ['Ocak','Şubat','Mart','Nisan','Mayıs','Haziran','Temmuz','Ağustos','Eylül','Ekim','Kasım','Aralık'],
    'de' => ['Januar','Februar','März','April','Mai','Juni','Juli','August','September','Oktober','November','Dezember'],
];
function date_human(?string $ymd, string $lang = 'az'): string {
    if (!$ymd) return '';
    $t = strtotime($ymd); if (!$t) return '';
    return (int)date('j', $t) . ($lang === 'de' ? '. ' : ' ') . BK_MONTHS[$lang][(int)date('n', $t) - 1] . ' ' . date('Y', $t);
}

/** Yüklənmiş media faylının ictimai ünvanı. */
function media_url(string $file): string { return '/m/' . rawurlencode($file); }

/** Şəkil yolunu səhifənin dərinliyindən asılı olmayan kök yoluna çevirir. */
function asset_abs(string $p): string {
    if ($p === '' || preg_match('~^(https?:)?//|^/~', $p)) return $p;
    return '/' . preg_replace('~^(\.\./)+~', '', $p);
}
