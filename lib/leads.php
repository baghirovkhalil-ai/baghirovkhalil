<?php
declare(strict_types=1);
/** Yeni müraciət haqqında e-poçt bildirişi (formalar və AI köməkçi üçün ortaq). */
function notify_lead(int $id, array $row): void {
    if (($row['name'] ?? '') === '' && ($row['phone'] ?? '') === '' && ($row['email'] ?? '') === '') return;
    $to = setting('notify_email', 'info@baghirovkhalil.com');
    $labels = ['brief' => 'Layihə müraciəti', 'test' => 'Marketinq testi', 'course' => 'Kurs qeydiyyatı', 'contact' => 'Əlaqə formu', 'chat' => 'AI köməkçi söhbəti'];
    $lines = [];
    foreach (['name' => 'Ad', 'phone' => 'Telefon', 'email' => 'E-poçt', 'business' => 'Biznes', 'service' => 'Xidmət', 'sector' => 'Sahə', 'goal' => 'Məqsəd', 'start_when' => 'Başlama', 'course' => 'Kurs', 'score' => 'Test nəticəsi', 'message' => 'Qeyd', 'page' => 'Səhifə', 'utm_source' => 'UTM source', 'utm_campaign' => 'UTM campaign'] as $k => $l) {
        if (($row[$k] ?? '') !== '' && ($row[$k] ?? null) !== null) $lines[] = $l . ': ' . $row[$k];
    }
    $lines[] = '';
    $lines[] = 'Admin panel: ' . BK_SITE . '/admin/lead?id=' . $id;
    $name = preg_replace('~[\r\n]+~', ' ', (string)($row['name'] ?? ''));
    $subject = '=?UTF-8?B?' . base64_encode('Yeni müraciət: ' . ($labels[$row['type']] ?? $row['type']) . ($name !== '' ? ' — ' . $name : '')) . '?=';
    $headers = "From: Sayt <info@baghirovkhalil.com>\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\nMIME-Version: 1.0";
    if (($row['email'] ?? '') !== '') $headers .= "\r\nReply-To: " . $row['email'];
    @mail($to, $subject, implode("\n", $lines), $headers, '-finfo@baghirovkhalil.com');
}
