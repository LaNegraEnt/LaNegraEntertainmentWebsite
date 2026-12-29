<?php
date_default_timezone_set('Europe/Amsterdam');
$CFG = require __DIR__ . '/config.php';

const STATUS = [
    'nieuw' => 'Nieuw', 'offerte' => 'Offerte verstuurd', 'overleg' => 'In overleg',
    'bevestigd' => 'Bevestigd', 'gespeeld' => 'Gespeeld', 'afgerond' => 'Afgerond', 'vervallen' => 'Vervallen',
];
const VAST = ['bevestigd', 'gespeeld', 'afgerond'];
const TYPES = ['particulier' => 'Particulier', 'zakelijk' => 'Zakelijk', 'partner' => 'Partner'];
const EVENTS = ['Bruiloft', 'Verjaardag / jubileum', 'Bedrijfsfeest / teambuilding', 'Festival', 'Opening & launch', 'Themafeest', 'Carnaval', 'Horeca', 'Anders'];
const LANDEN = ['Nederland', 'België', 'Duitsland', 'Luxemburg', 'Frankrijk', 'Spanje', 'Ander land'];
const BRONNEN = ['Website', 'Telefoon', 'E-mail', 'WhatsApp', 'Instagram', 'ShowBird', 'Partner', 'Eigen acquisitie', 'Anders'];
const MAANDEN = ['', 'januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'];
const DAGEN = ['zo', 'ma', 'di', 'wo', 'do', 'vr', 'za'];

function db() {
    static $db = null;
    global $CFG;
    if ($db) return $db;
    if (!extension_loaded('pdo_sqlite')) exit('Op deze hosting staat SQLite (pdo_sqlite) uit. Zet het aan bij de PHP-instellingen of vraag je hostingpartij.');
    $file = __DIR__ . '/../data/' . $CFG['database'];
    if (!is_writable(dirname($file))) exit('De map "data" is niet schrijfbaar. Geef deze map schrijfrechten (755 of 775) in je hostingpaneel.');
    $db = new PDO('sqlite:' . $file);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys=ON; PRAGMA busy_timeout=5000');
    if (!$db->query("SELECT 1 FROM sqlite_master WHERE name='settings'")->fetch()) schema($db);
    return $db;
}
function schema($db) {
    $db->beginTransaction();
    $db->exec("
    CREATE TABLE settings (k TEXT PRIMARY KEY, v TEXT);
    CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, email TEXT UNIQUE, pass TEXT);
    CREATE TABLE attempts (ip TEXT, kind TEXT, at INTEGER);
    CREATE TABLE clients (id INTEGER PRIMARY KEY AUTOINCREMENT, type TEXT, name TEXT, company TEXT, email TEXT, phone TEXT,
        address TEXT, city TEXT, discount REAL DEFAULT 0, notes TEXT, created TEXT);
    CREATE TABLE acts (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, price REAL, info TEXT, active INTEGER DEFAULT 1, sort INTEGER);
    CREATE TABLE bookings (id INTEGER PRIMARY KEY AUTOINCREMENT, client_id INTEGER NOT NULL REFERENCES clients(id) ON DELETE CASCADE,
        status TEXT, event_type TEXT, event_date TEXT, start_time TEXT, end_time TEXT, venue TEXT, city TEXT, country TEXT,
        guests TEXT, km REAL DEFAULT 0, vat REAL DEFAULT 9, discount REAL DEFAULT 0, source TEXT, wish TEXT, notes TEXT,
        followup TEXT, followup_note TEXT, confirmed_at TEXT, paid_deposit TEXT, paid_topup TEXT, paid_rest TEXT, created TEXT, updated TEXT);
    CREATE TABLE items (id INTEGER PRIMARY KEY AUTOINCREMENT, booking_id INTEGER NOT NULL REFERENCES bookings(id) ON DELETE CASCADE, descr TEXT, qty REAL, price REAL);
    CREATE TABLE log (id INTEGER PRIMARY KEY AUTOINCREMENT, booking_id INTEGER NOT NULL REFERENCES bookings(id) ON DELETE CASCADE, body TEXT, auto INTEGER, at TEXT);
    CREATE INDEX b_date ON bookings(event_date); CREATE INDEX b_client ON bookings(client_id);");
    $ins = $db->prepare('INSERT INTO acts (name,price,info,sort) VALUES (?,?,?,?)');
    foreach ([
        ['Salsa Brassband combo', 1700, '1 set Brassband (30 min) + 1 set Salsa Brassband (45 min)'],
        ['Brassband optie 1 (10 personen)', 1260, '7 spelers, 3 blazers, 1 à 2 sets van 20 à 30 min'],
        ['Brassband optie 2 (8 personen)', 1000, '6 spelers, 2 blazers, 1 à 2 sets van 20 à 30 min'],
        ['Brassband optie 3 (7 personen)', 880, '5 spelers, 2 blazers, 1 à 2 sets van 20 à 30 min'],
        ['Brassband optie 4 (6 personen)', 650, '6 percussionisten, geen blazers. Alleen binnen ca. 5 km van Rotterdam'],
        ['Brassband + 2 samba danseressen', 1400, 'Live muziek en samba in één show'],
        ['Samba danseres', 200, 'Per danseres, show van 30 min. Minimaal 2 danseressen'],
        ['Steelband', 550, '45 min live steelpan'],
        ['Latin Entertainment Band (9 muzikanten)', 2000, '2 sets van 45 min, zonder eigen geluid'],
        ['Latin Entertainment Band met geluid', 2500, '9 muzikanten, inclusief eigen geluid'],
        ['Limboshow & Vuurspuwers', 550, '3 danseressen, op muziek'],
        ['Vuurshow met brassband', 1100, 'Vuurshow gecombineerd met brassband'],
        ['Workshop brassband', 250, '2 uur'],
        ['Workshop salsa / bachata', 250, '1,5 uur, met danspartner'],
        ['DJ (middag)', 450, 'Andere tijden: op maat'],
        ['Photobooth Basic 2 uur', 195, ''], ['Photobooth Basic 4 uur', 250, ''],
        ['Photobooth Silver 2 uur', 250, ''], ['Photobooth Silver 4 uur', 300, ''],
        ['Photobooth Exclusive 2 uur', 550, 'Met geprinte foto\'s'], ['Photobooth Exclusive 4 uur', 750, 'Met geprinte foto\'s'],
    ] as $i => $a) $ins->execute([$a[0], $a[1], $a[2], $i]);
    $s = $db->prepare('INSERT INTO settings VALUES (?,?)');
    foreach (['km_tarief' => '0.23', 'toeslag_buitenland' => '5', 'opvolgdagen' => '3', 'reservering' => '50', 'agenda_sleutel' => bin2hex(random_bytes(20))] as $k => $v) $s->execute([$k, $v]);
    $db->commit();
}
function q($sql, $p = []) { $s = db()->prepare($sql); $s->execute($p); return $s; }
function rows($sql, $p = []) { return q($sql, $p)->fetchAll(); }
function row($sql, $p = []) { return q($sql, $p)->fetch(); }
function val($sql, $p = []) { return q($sql, $p)->fetchColumn(); }
function setting($k) { static $c = null; if ($c === null) $c = array_column(rows('SELECT * FROM settings'), 'v', 'k'); return $c[$k] ?? ''; }

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function post($k, $max = 300) { $v = $_POST[$k] ?? ''; return is_string($v) ? mb_substr(trim($v), 0, $max) : ''; }
function num($s) {
    $s = preg_replace('/[^\d,.\-]/u', '', (string)$s);
    if (strpos($s, ',') !== false) $s = str_replace(',', '.', str_replace('.', '', $s));
    elseif (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $s)) $s = str_replace('.', '', $s);
    return round((float)$s, 2);
}
function eur($n) { return '€ ' . number_format((float)$n, 2, ',', '.'); }
function plain($n) { return rtrim(rtrim(number_format((float)$n, 2, ',', ''), '0'), ','); }
function pick($v, $list, $def) { return in_array($v, $list, true) ? $v : $def; }
function isodate($s) { $d = DateTime::createFromFormat('!Y-m-d', (string)$s); return $d && $d->format('Y-m-d') === $s ? $s : null; }
function today($mod = '') { return date('Y-m-d', $mod ? strtotime($mod) : time()); }
function plus($date, $days) { return date('Y-m-d', strtotime("$date $days days")); }
function nl($d, $long = false) {
    if (!$d) return 'Datum onbekend';
    $t = strtotime($d);
    return DAGEN[date('w', $t)] . ' ' . date('j', $t) . ' ' . ($long ? MAANDEN[date('n', $t)] : mb_substr(MAANDEN[date('n', $t)], 0, 3)) . ' ' . date('Y', $t);
}
function who($r) { return $r['company'] !== '' && $r['company'] !== null ? $r['company'] : $r['name']; }
function url($p, $a = []) { return 'index.php?' . http_build_query(['p' => $p] + $a); }
function go($p, $a = [], $msg = '') { if ($msg) $_SESSION['msg'] = $msg; header('Location: ' . url($p, $a)); exit; }
function csrf() { return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">'; }

/** Eén plek voor alle bedragen: acts + toeslag - korting + reiskosten + btw. */
function totals($items, $b) {
    $acts = 0;
    foreach ($items as $i) $acts += round($i['qty'] * $i['price'], 2);
    $t = ['acts' => $acts];
    $t['toeslag'] = ($b['country'] && $b['country'] !== 'Nederland') ? round($acts * (float)setting('toeslag_buitenland') / 100, 2) : 0;
    $t['korting'] = round(($acts + $t['toeslag']) * (float)$b['discount'] / 100, 2);
    $t['reis'] = round((float)$b['km'] * 2 * (float)setting('km_tarief'), 2);
    $t['excl'] = round($acts + $t['toeslag'] - $t['korting'] + $t['reis'], 2);
    $t['btw'] = round($t['excl'] * (float)$b['vat'] / 100, 2);
    $t['incl'] = round($t['excl'] + $t['btw'], 2);
    return $t;
}
function btotal($b) { return totals(rows('SELECT * FROM items WHERE booking_id=?', [$b['id']]), $b); }
/** € 50 reservering, aanvulling tot 50% (niet bij particulieren), rest binnen 7 dagen na het optreden. */
function payplan($b, $type, $incl) {
    $dep = min((float)setting('reservering'), $incl);
    $base = $b['confirmed_at'] ?: today();
    $plan = [['paid_deposit', 'Reservering', $dep, $base]];
    $top = 0;
    if ($type !== 'particulier') {
        $top = max(0, round($incl / 2 - $dep, 2));
        $due = plus($base, 14);
        if ($b['event_date'] && $due > $b['event_date']) $due = $b['event_date'];
        if ($top > 0) $plan[] = ['paid_topup', 'Aanvulling tot 50%', $top, $due];
    }
    $rest = round($incl - $dep - $top, 2);
    if ($rest > 0) $plan[] = ['paid_rest', 'Restbedrag', $rest, $b['event_date'] ? plus($b['event_date'], 7) : null];
    return $plan;
}
function addlog($id, $body, $auto = 1) { q('INSERT INTO log (booking_id,body,auto,at) VALUES (?,?,?,?)', [$id, $body, $auto, date('Y-m-d H:i')]); }
function setstatus($id, $new) {
    $b = row('SELECT * FROM bookings WHERE id=?', [$id]);
    if (!$b || !isset(STATUS[$new]) || $b['status'] === $new) return;
    $f = null; $n = '';
    if ($new === 'nieuw') { $f = today(); $n = 'Aanvraag beantwoorden'; }
    if ($new === 'offerte') { $f = today('+' . (int)setting('opvolgdagen') . ' days'); $n = 'Offerte opvolgen'; }
    if ($new === 'overleg') { $f = today('+' . (int)setting('opvolgdagen') . ' days'); $n = 'Contact opnemen'; }
    if ($new === 'gespeeld') { $f = today('+1 day'); $n = 'Bedanken en review vragen'; }
    q('UPDATE bookings SET status=?, followup=?, followup_note=?, confirmed_at=?, updated=? WHERE id=?',
        [$new, $f, $n, in_array($new, VAST, true) ? ($b['confirmed_at'] ?: today()) : null, date('c'), $id]);
    addlog($id, 'Status: ' . STATUS[$b['status']] . ' → ' . STATUS[$new]);
}
function throttled($kind, $max, $sec) {
    q('DELETE FROM attempts WHERE at<?', [time() - 86400]);
    return val('SELECT COUNT(*) FROM attempts WHERE ip=? AND kind=? AND at>?', [$_SERVER['REMOTE_ADDR'] ?? '', $kind, time() - $sec]) >= $max;
}
function attempt($kind) { q('INSERT INTO attempts VALUES (?,?,?)', [$_SERVER['REMOTE_ADDR'] ?? '', $kind, time()]); }
/** Zoekt een klant op e-mail, of maakt er een aan. */
function client_for($d) {
    if ($d['email'] !== '' && ($id = val('SELECT id FROM clients WHERE lower(email)=lower(?)', [$d['email']]))) return (int)$id;
    q('INSERT INTO clients (type,name,company,email,phone,city,address,discount,notes,created) VALUES (?,?,?,?,?,?,?,0,?,?)',
        [$d['type'], $d['name'], $d['company'], $d['email'], $d['phone'], $d['city'] ?? '', '', '', date('c')]);
    return (int)db()->lastInsertId();
}
