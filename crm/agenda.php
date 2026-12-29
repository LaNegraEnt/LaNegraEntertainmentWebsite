<?php
// Agendafeed voor Google Agenda, Outlook of iPhone. Alleen bevestigde boekingen.
require __DIR__ . '/app/lib.php';
$key = $_GET['sleutel'] ?? '';
if (!is_string($key) || !hash_equals(setting('agenda_sleutel'), $key)) { http_response_code(404); exit; }
header('Content-Type: text/calendar; charset=utf-8');
header('X-Robots-Tag: noindex');
function ic($s) { return str_replace(["\\", ';', ',', "\r", "\n"], ["\\\\", '\;', '\,', '', '\n'], (string)$s); }
function line($s) { // max 75 bytes per regel
    $o = ''; $l = '';
    foreach (preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY) as $c) { if (strlen($l . $c) > 73) { $o .= $l . "\r\n "; $l = ''; } $l .= $c; }
    echo $o . $l . "\r\n";
}
line('BEGIN:VCALENDAR'); line('VERSION:2.0'); line('PRODID:-//La Negra Entertainment//CRM//NL'); line('X-WR-CALNAME:La Negra boekingen');
foreach (rows("SELECT b.*, c.name, c.company FROM bookings b JOIN clients c ON c.id=b.client_id WHERE b.status IN ('bevestigd','gespeeld','afgerond') AND b.event_date IS NOT NULL") as $b) {
    $acts = array_column(rows('SELECT descr FROM items WHERE booking_id=?', [$b['id']]), 'descr');
    line('BEGIN:VEVENT'); line('UID:boeking-' . $b['id'] . '@lanegra-entertainment.nl'); line('DTSTAMP:' . gmdate('Ymd\THis\Z', strtotime($b['updated'])));
    if ($b['start_time']) {
        $s = strtotime($b['event_date'] . ' ' . $b['start_time']);
        $e = $b['end_time'] ? strtotime($b['event_date'] . ' ' . $b['end_time']) : $s + 7200;
        if ($e <= $s) $e = strtotime('+1 day', $e);
        line('DTSTART:' . gmdate('Ymd\THis\Z', $s)); line('DTEND:' . gmdate('Ymd\THis\Z', $e));
    } else { line('DTSTART;VALUE=DATE:' . str_replace('-', '', $b['event_date'])); line('DTEND;VALUE=DATE:' . str_replace('-', '', plus($b['event_date'], 1))); }
    line('SUMMARY:' . ic(who($b) . ($acts ? ' – ' . implode(' + ', $acts) : '')));
    line('LOCATION:' . ic(trim($b['venue'] . ', ' . $b['city'], ', ')));
    line('END:VEVENT');
}
line('END:VCALENDAR');
