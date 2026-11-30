<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT id, title_en, description_en, location, event_date, event_time FROM events WHERE id = ? AND is_published = 1');
$stmt->execute([$id]);
$event = $stmt->fetch();
if (!$event) { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); echo 'Event not found.'; exit; }

$esc = static fn(string $v): string => str_replace(["\\", ";", ",", "\r\n", "\n", "\r"], ["\\\\", "\\;", "\\,", "\\n", "\\n", "\\n"], $v);
$fold = static function (string $line): string {
    $out = '';
    while (strlen($line) > 74) {
        $cut = 74;
        while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) $cut--;   // never split a UTF-8 character
        $out .= substr($line, 0, $cut) . "\r\n ";
        $line = substr($line, $cut);
    }
    return $out . $line;
};
$tz = new DateTimeZone('Africa/Tunis');
$time = trim((string)$event['event_time']) !== '' ? (string)$event['event_time'] : '00:00:00';
$start = new DateTimeImmutable($event['event_date'] . ' ' . $time, $tz);
$end = $start->modify('+2 hours');
$utc = new DateTimeZone('UTC');
$host = (string)parse_url(APP_URL, PHP_URL_HOST) ?: 'atacjl';
$description = trim(strip_tags((string)$event['description_en']));

$lines = [
    'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//ATACJL//Events//EN', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
    'BEGIN:VEVENT',
    'UID:event-' . (int)$event['id'] . '@' . $host,
    'DTSTAMP:' . gmdate('Ymd\THis\Z'),
    'DTSTART:' . $start->setTimezone($utc)->format('Ymd\THis\Z'),
    'DTEND:' . $end->setTimezone($utc)->format('Ymd\THis\Z'),
    'SUMMARY:' . $esc((string)$event['title_en']),
    'LOCATION:' . $esc((string)$event['location']),
    'DESCRIPTION:' . $esc(mb_strimwidth($description, 0, 500, '…', 'UTF-8') . ($description !== '' ? "\n\n" : '') . APP_URL . '/event?id=' . (int)$event['id']),
    'URL:' . APP_URL . '/event?id=' . (int)$event['id'],
    'END:VEVENT', 'END:VCALENDAR',
];
header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="atacjl-event-' . (int)$event['id'] . '.ics"');
echo implode("\r\n", array_map($fold, $lines)) . "\r\n";
