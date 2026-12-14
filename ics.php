<?php
require_once __DIR__ . '/includes/bootstrap.php';
$me = require_login();
$d = q("SELECT * FROM date_proposals WHERE id=? AND status='accepted' AND (from_id=? OR to_id=?)", [(int)($_GET['id'] ?? 0), $me['id'], $me['id']])->fetch();
if (!$d) { http_response_code(404); exit('Not found'); }
$f = fn($t) => gmdate('Ymd\THis\Z', strtotime($t));
$esc = fn($s) => str_replace([',', ';', "\n"], ['\,', '\;', '\n'], $s);
header('Content-Type: text/calendar; charset=utf-8'); header('Content-Disposition: attachment; filename="date.ics"');
echo "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Amour & Soul//EN\r\nBEGIN:VEVENT\r\nUID:date-{$d['id']}@amoursoul\r\nDTSTAMP:" . $f('now') . "\r\nDTSTART:" . $f($d['starts_at']) . "\r\nDTEND:" . $f($d['starts_at'] . ' +2 hours') . "\r\nSUMMARY:" . $esc($d['title']) . "\r\nLOCATION:" . $esc($d['place']) . "\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
