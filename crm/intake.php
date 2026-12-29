<?php
// Ontvangt aanvragen van het formulier op de website (via koppeling.js).
require __DIR__ . '/app/lib.php';
header('Content-Type: application/json');
header('X-Robots-Tag: noindex');
function out($code, $ok) { http_response_code($code); echo json_encode(['ok' => $ok]); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(405, false);
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$strip = function ($x) { return preg_replace('/^www\./', '', strtolower($x)); };
if ($origin !== '' && $strip(preg_replace('#^https?://#', '', $origin)) !== $strip($_SERVER['HTTP_HOST'] ?? '')) out(403, false);
if (post('website') !== '') out(200, true); // spambot
$name = post('naam', 120); $email = post('email', 160);
if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) out(422, false);
if (throttled('intake', 8, 3600)) out(429, false);
attempt('intake');
$date = isodate(post('datum', 10));
$known = val('SELECT b.id FROM bookings b JOIN clients c ON c.id=b.client_id WHERE lower(c.email)=lower(?) AND b.event_date IS ? AND b.created>?',
    [$email, $date, date('c', time() - 600)]);
if ($known) out(200, true); // dubbel verstuurd
$soort = post('soort', 80);
$cid = client_for(['type' => stripos($soort, 'bedrijf') !== false ? 'zakelijk' : 'particulier', 'name' => $name, 'company' => '', 'email' => $email, 'phone' => post('telefoon', 40)]);
q('INSERT INTO bookings (client_id,status,event_type,event_date,city,country,guests,source,wish,discount,followup,followup_note,created,updated) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
    [$cid, 'nieuw', $soort, $date, post('plaats', 160), 'Nederland', post('gasten', 40), 'Website',
     trim((post('act') !== '' ? 'Gewenste act: ' . post('act') . "\n" : '') . post('bericht', 4000)),
     val('SELECT discount FROM clients WHERE id=?', [$cid]) ?: 0, today(), 'Aanvraag beantwoorden', date('c'), date('c')]);
addlog(db()->lastInsertId(), 'Aanvraag binnengekomen via de website');
out(200, true);
