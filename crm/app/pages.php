<?php
function top($title, $nav = '') {
    global $me;
    $msg = $_SESSION['msg'] ?? ''; unset($_SESSION['msg']);
    $links = ['vandaag' => 'Vandaag', 'aanvragen' => 'Aanvragen', 'agenda' => 'Agenda', 'klanten' => 'Klanten', 'instellingen' => 'Meer'];
    $ic = ['vandaag' => 'M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z', 'aanvragen' => 'M4 5h16M4 12h16M4 19h10', 'agenda' => 'M4 6h16v14H4zM4 10h16M8 3v5M16 3v5',
        'klanten' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21c0-4 4-6 8-6s8 2 8 6', 'instellingen' => 'M5 12h.01M12 12h.01M19 12h.01'];
    echo '<!DOCTYPE html><html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex"><title>' . h($title) . ' | La Negra CRM</title><link rel="icon" href="assets/favicon.png"><link rel="apple-touch-icon" href="assets/app-180.png"><link rel="manifest" href="manifest.json"><meta name="theme-color" content="#ffffff"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="La Negra"><link rel="stylesheet" href="assets/crm.css?v=3"></head><body' . ($me ? '' : ' class="login"') . '>';
    if ($me) {
        echo '<header class="top"><a href="' . url('vandaag') . '"><img src="assets/logo.png" alt="La Negra Entertainment" width="120" height="56"></a><nav>';
        foreach ($links as $k => $l) echo '<a href="' . url($k) . '"' . ($nav === $k ? ' aria-current="page"' : '') . '><svg viewBox="0 0 24 24" aria-hidden="true"><path d="' . $ic[$k] . '"/></svg><span>' . $l . '</span></a>';
        echo '</nav><a class="btn yellow new" href="' . url('nieuw') . '">Nieuwe aanvraag</a></header>';
    }
    echo '<main>' . ($msg ? '<p class="flash" role="status">' . h($msg) . '</p>' : '');
}
function bottom() { echo '</main><script src="assets/crm.js?v=1"></script></body></html>'; }
function opts($list, $cur, $keys = false) {
    $o = ''; $seen = false;
    foreach ($list as $k => $v) { $val = $keys ? $k : $v; $s = (string)$val === (string)$cur; $seen = $seen || $s; $o .= '<option value="' . h($val) . '"' . ($s ? ' selected' : '') . '>' . h($v) . '</option>'; }
    if (!$seen && (string)$cur !== '') $o = '<option selected value="' . h($cur) . '">' . h($cur) . '</option>' . $o;
    elseif (!$seen) $o = '<option value="">Kies…</option>' . $o;
    return $o;
}
function field($label, $name, $value = '', $attr = 'type="text"', $cls = '') { return '<label class="f ' . $cls . '"><span>' . $label . '</span><input name="' . $name . '" value="' . h($value) . '" ' . $attr . '></label>'; }
function sel($label, $name, $options, $cls = '') { return '<label class="f ' . $cls . '"><span>' . $label . '</span><select name="' . $name . '">' . $options . '</select></label>'; }
function area($label, $name, $value, $cls = 'full') { return '<label class="f ' . $cls . '"><span>' . $label . '</span><textarea name="' . $name . '" rows="3">' . h($value) . '</textarea></label>'; }
function badge($s) { return '<span class="badge s-' . $s . '">' . STATUS[$s] . '</span>'; }
function brow($b, $extra = '') {
    return '<a class="row" href="' . url('boeking', ['id' => $b['id']]) . '"><span><b>' . h(who($b)) . '</b><small>' . h(implode(' · ', array_filter([nl($b['event_date']), $b['event_type'], $b['city']]))) . '</small></span><span class="r">' . ($extra ?: badge($b['status'])) . '</span></a>';
}
const BQ = 'SELECT b.*, c.name, c.company, c.email, c.phone, c.type FROM bookings b JOIN clients c ON c.id=b.client_id ';

function page_setup($exists) {
    global $CFG, $POST; $err = '';
    if ($POST) {
        if (throttled('setup', 10, 900)) $err = 'Te veel pogingen. Probeer het over een kwartier opnieuw.';
        elseif (!hash_equals($CFG['installatiecode'], post('code'))) { attempt('setup'); $err = 'De installatiecode klopt niet.'; }
        elseif (!filter_var(post('email'), FILTER_VALIDATE_EMAIL)) $err = 'Vul een geldig e-mailadres in.';
        elseif (mb_strlen($_POST['pass'] ?? '') < 10) $err = 'Kies een wachtwoord van minimaal 10 tekens.';
        else {
            q('DELETE FROM users'); q('DELETE FROM attempts');
            q('INSERT INTO users (name,email,pass) VALUES (?,?,?)', [post('name'), post('email'), password_hash($_POST['pass'], PASSWORD_DEFAULT)]);
            session_regenerate_id(true); $_SESSION['uid'] = (int)db()->lastInsertId();
            if ($exists) { top('Klaar'); echo '<section class="card narrow"><h1>Wachtwoord gewijzigd</h1><p>Zet nu <b>wachtwoord_reset</b> in app/config.php weer op <b>false</b>. Daarna kun je inloggen.</p></section>'; bottom(); return; }
            go('vandaag', [], 'Je account is klaar.');
        }
    }
    top('Installeren');
    echo '<section class="card narrow"><img src="assets/logo.png" alt="La Negra Entertainment" class="biglogo"><h1>' . ($exists ? 'Nieuw wachtwoord' : 'CRM in gebruik nemen') . '</h1>' . ($err ? '<p class="err" role="alert">' . h($err) . '</p>' : '') . '<form method="post">' . csrf()
        . field('Installatiecode (staat in LEESMIJ.txt bij de download)', 'code', post('code'), 'required autocomplete="off"') . field('Je naam', 'name', post('name'), 'required autocomplete="name"') . field('E-mail', 'email', post('email'), 'type="email" required autocomplete="username"')
        . field('Wachtwoord (minimaal 10 tekens)', 'pass', '', 'type="password" required minlength="10" autocomplete="new-password"') . '<button class="btn dark">Opslaan</button></form></section>';
    bottom();
}
function page_login() {
    global $POST; $err = '';
    if ($POST) {
        $u = row('SELECT * FROM users WHERE lower(email)=lower(?)', [post('email')]);
        if (throttled('login', 8, 900)) $err = 'Te veel pogingen. Probeer het over een kwartier opnieuw.';
        elseif (password_verify((string)($_POST['pass'] ?? ''), $u ? $u['pass'] : '$2y$10$usesomesillystringforsaltO6P0yW1vCqzOqkX0GkJ8b1m3e8m9b6e') && $u) {
            session_regenerate_id(true); $_SESSION['uid'] = (int)$u['id']; go('vandaag');
        } else { attempt('login'); $err = 'E-mail of wachtwoord klopt niet.'; }
    }
    top('Inloggen');
    echo '<section class="card narrow"><img src="assets/logo.png" alt="La Negra Entertainment" class="biglogo"><h1>Inloggen</h1>' . ($err ? '<p class="err" role="alert">' . h($err) . '</p>' : '') . '<form method="post" action="index.php">' . csrf()
        . field('E-mail', 'email', post('email'), 'type="email" required autocomplete="username"') . field('Wachtwoord', 'pass', '', 'type="password" required autocomplete="current-password"') . '<button class="btn dark">Inloggen</button></form></section>';
    bottom();
}
function page_uitloggen() { $_SESSION = []; session_destroy(); setcookie(session_name(), '', ['expires' => 1, 'path' => '/']); header('Location: index.php'); exit; }

function open_payments() {
    $o = [];
    foreach (rows(BQ . "WHERE b.status IN ('bevestigd','gespeeld') ORDER BY b.event_date") as $b) {
        foreach (payplan($b, $b['type'], btotal($b)['incl']) as $p) if (!$b[$p[0]] && $p[2] > 0 && $p[3] && $p[3] <= today('+7 days')) $o[] = [$b, $p];
    }
    usort($o, function ($a, $b) { return strcmp($a[1][3], $b[1][3]); });
    return $o;
}
function page_vandaag() {
    global $me;
    $t = today(); $y = (string)(date('Y') + (date('n') === '12' ? 1 : 0)); // in december vooruitkijken naar het nieuwe jaar
    $rev = 0; foreach (rows("SELECT * FROM bookings WHERE status IN ('bevestigd','gespeeld','afgerond') AND substr(event_date,1,4)=?", [$y]) as $b) $rev += btotal($b)['excl'];
    top('Vandaag', 'vandaag');
    echo '<div class="head"><h1>Dag ' . h(explode(' ', $me['name'])[0]) . '</h1><p>' . nl($t, true) . '</p></div>';
    $open = (int)val("SELECT COUNT(*) FROM bookings WHERE status IN ('nieuw','offerte','overleg')");
    $gigs = (int)val("SELECT COUNT(*) FROM bookings WHERE status='bevestigd' AND event_date>=?", [$t]);
    echo '<div class="stats"><a href="' . url('aanvragen') . '"><b>' . $open . '</b>open aanvragen</a><a href="' . url('agenda') . '"><b>' . $gigs . '</b>optredens gepland</a><div><b>€ ' . number_format($rev, 0, ',', '.') . '</b>vastgelegd in ' . $y . ', excl. btw</div></div>';
    $f = rows(BQ . 'WHERE b.followup IS NOT NULL AND b.followup<=? ORDER BY b.followup', [$t]);
    $past = rows(BQ . "WHERE b.status='bevestigd' AND b.event_date<? ORDER BY b.event_date", [$t]);
    echo '<div class="cols"><section class="card"><h2>Te doen</h2>';
    foreach ($f as $b) { $late = $b['followup'] < $t; echo brow($b, '<em class="' . ($late ? 'late' : '') . '">' . h($b['followup_note'] ?: 'Opvolgen') . '</em>' . ($late ? '<small>sinds ' . nl($b['followup']) . '</small>' : '')); }
    foreach ($past as $b) echo brow($b, '<em>Is dit optreden gespeeld?</em>');
    if (!$f && !$past) echo '<p class="empty">Alles is bijgewerkt. Nieuwe aanvragen en opvolgingen verschijnen hier.</p>';
    echo '</section><section class="card"><h2>Komende optredens</h2>';
    $up = rows(BQ . "WHERE b.status='bevestigd' AND b.event_date>=? ORDER BY b.event_date, b.start_time LIMIT 6", [$t]);
    foreach ($up as $b) echo brow($b, '<em>' . h($b['start_time'] ?: 'Tijd volgt') . '</em>');
    if (!$up) echo '<p class="empty">Nog geen bevestigde optredens.</p>';
    echo '</section><section class="card"><h2>Betalingen</h2>';
    $pay = open_payments();
    foreach ($pay as $x) echo brow($x[0], '<em class="' . ($x[1][3] < $t ? 'late' : '') . '">' . eur($x[1][2]) . '</em><small>' . $x[1][1] . ', ' . ($x[1][3] < $t ? 'verlopen op ' : 'uiterlijk ') . nl($x[1][3]) . '</small>');
    if (!$pay) echo '<p class="empty">Geen betalingen die binnen een week binnen moeten zijn.</p>';
    echo '</section></div>';
    bottom();
}
function page_aanvragen() {
    $s = is_string($_GET['s'] ?? null) ? trim($_GET['s']) : ''; $st = isset(STATUS[$_GET['st'] ?? '']) ? $_GET['st'] : '';
    top('Aanvragen', 'aanvragen');
    echo '<div class="head"><h1>Aanvragen en boekingen</h1></div><form class="search" method="get"><input type="hidden" name="p" value="aanvragen"><input type="search" name="s" value="' . h($s) . '" placeholder="Zoek op naam, plaats of soort feest" aria-label="Zoeken"><button class="btn dark">Zoek</button></form>';
    $n = array_column(rows('SELECT status, COUNT(*) n FROM bookings GROUP BY status'), 'n', 'status');
    echo '<div class="tabs"><a href="' . url('aanvragen') . '"' . (!$st && $s === '' ? ' aria-current="page"' : '') . '>Pijplijn</a>';
    foreach (STATUS as $k => $l) echo '<a href="' . url('aanvragen', ['st' => $k]) . '"' . ($st === $k ? ' aria-current="page"' : '') . '>' . $l . ' <i>' . ($n[$k] ?? 0) . '</i></a>';
    echo '</div>';
    if ($s !== '' || $st) {
        $w = []; $p = [];
        if ($st) { $w[] = 'b.status=?'; $p[] = $st; }
        if ($s !== '') { $w[] = "(c.name||' '||COALESCE(c.company,'')||' '||COALESCE(c.email,'')||' '||COALESCE(b.city,'')||' '||COALESCE(b.venue,'')||' '||COALESCE(b.event_type,'')) LIKE ?"; $p[] = '%' . $s . '%'; }
        $r = rows(BQ . 'WHERE ' . implode(' AND ', $w) . ' ORDER BY b.event_date DESC LIMIT 300', $p);
        echo '<section class="card">'; foreach ($r as $b) echo brow($b); if (!$r) echo '<p class="empty">Niets gevonden.</p>'; echo '</section>';
    } else {
        echo '<div class="board">';
        foreach (['nieuw', 'offerte', 'overleg', 'bevestigd'] as $k) {
            $r = rows(BQ . 'WHERE b.status=? ORDER BY b.event_date IS NULL, b.event_date', [$k]); $sum = 0; $c = '';
            foreach ($r as $b) {
                $x = btotal($b)['excl']; $sum += $x; $late = $b['followup'] && $b['followup'] <= today();
                $c .= '<a class="lead" href="' . url('boeking', ['id' => $b['id']]) . '"><b>' . h(who($b)) . '</b><small>' . nl($b['event_date']) . '</small><small>' . h(implode(' · ', array_filter([$b['event_type'], $b['city']]))) . '</small><span>' . ($x > 0 ? '<strong>' . eur($x) . '</strong>' : '<span></span>') . ($late ? '<em class="late">Opvolgen</em>' : '') . '</span></a>';
            }
            echo '<section><h2>' . badge($k) . '<small>' . count($r) . ($sum ? ' · ' . eur($sum) : '') . '</small></h2>' . ($c ?: '<p class="empty">Leeg</p>') . '</section>';
        }
        echo '</div>';
    }
    bottom();
}
function bfields($b) {
    return '<div class="grid">' . field('Datum', 'event_date', $b['event_date'] ?? '', 'type="date"') . sel('Soort evenement', 'event_type', opts(EVENTS, $b['event_type'] ?? ''))
        . field('Begintijd', 'start_time', $b['start_time'] ?? '', 'type="time"') . field('Eindtijd', 'end_time', $b['end_time'] ?? '', 'type="time"')
        . field('Locatie of zaal', 'venue', $b['venue'] ?? '') . field('Plaats', 'city', $b['city'] ?? '') . sel('Land', 'country', opts(LANDEN, $b['country'] ?? 'Nederland')) . field('Aantal gasten', 'guests', $b['guests'] ?? '')
        . sel('Binnengekomen via', 'source', opts(BRONNEN, $b['source'] ?? '')) . area('Wensen van de klant', 'wish', $b['wish'] ?? '') . area('Eigen notities', 'notes', $b['notes'] ?? '') . '</div>';
}
function bdata() {
    $time = function ($k) { return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', post($k)) ? post($k) : ''; };
    return ['event_date' => isodate(post('event_date')), 'event_type' => post('event_type', 80), 'start_time' => $time('start_time'), 'end_time' => $time('end_time'), 'venue' => post('venue'), 'city' => post('city'),
        'country' => pick(post('country'), LANDEN, 'Nederland'), 'guests' => post('guests', 40), 'source' => post('source', 40), 'wish' => post('wish', 5000), 'notes' => post('notes', 5000)];
}
function pitems() {
    $o = [];
    foreach ((array)($_POST['descr'] ?? []) as $i => $d) {
        $d = is_string($d) ? mb_substr(trim($d), 0, 200) : ''; if ($d === '') continue;
        $o[] = ['descr' => $d, 'qty' => max(0, num($_POST['qty'][$i] ?? 1)), 'price' => num($_POST['price'][$i] ?? 0)];
    }
    return $o;
}
function pmoney() { return ['km' => max(0, num(post('km'))), 'discount' => min(100, max(0, num(post('discount')))), 'vat' => (float)pick(post('vat'), ['0', '9', '21'], '9')]; }
function cfields($c) {
    return '<div class="grid">' . field('Naam contactpersoon', 'name', $c['name'] ?? '', 'required') . field('Bedrijf of organisatie', 'company', $c['company'] ?? '') . field('E-mail', 'email', $c['email'] ?? '', 'type="email"') . field('Telefoon', 'phone', $c['phone'] ?? '', 'type="tel"')
        . sel('Soort klant', 'type', opts(TYPES, $c['type'] ?? 'particulier', true)) . '</div>';
}
function page_nieuw() {
    global $POST;
    $cid = (int)($_GET['klant'] ?? 0); $c = $cid ? row('SELECT * FROM clients WHERE id=?', [$cid]) : null;
    if ($POST) {
        if (!$c && post('name') === '') go('nieuw', [], 'Vul een naam in.');
        if (!$c) { $cid = client_for(['type' => pick(post('type'), array_keys(TYPES), 'particulier'), 'name' => post('name'), 'company' => post('company'), 'email' => post('email'), 'phone' => post('phone', 40)]); $c = row('SELECT * FROM clients WHERE id=?', [$cid]); }
        $d = bdata() + ['client_id' => $cid, 'status' => 'nieuw', 'discount' => $c['discount'], 'vat' => 9, 'followup' => today(), 'followup_note' => 'Aanvraag beantwoorden', 'created' => date('c'), 'updated' => date('c')];
        q('INSERT INTO bookings (' . implode(',', array_keys($d)) . ') VALUES (' . rtrim(str_repeat('?,', count($d)), ',') . ')', array_values($d));
        $id = (int)db()->lastInsertId(); addlog($id, 'Aanvraag toegevoegd'); go('boeking', ['id' => $id], 'Aanvraag opgeslagen. Kies nu de acts.');
    }
    top('Nieuwe aanvraag', 'aanvragen');
    echo '<div class="head"><h1>Nieuwe aanvraag</h1></div><form method="post" class="stack">' . csrf() . '<section class="card"><h2>Klant</h2>' . ($c ? '<p><b>' . h(who($c)) . '</b><br>' . h($c['email']) . '</p>' : '<p class="hint">Staat het e-mailadres al in je klanten, dan wordt de aanvraag daaraan gekoppeld.</p>' . cfields([])) . '</section><section class="card"><h2>Evenement</h2>' . bfields(['event_date' => isodate($_GET['datum'] ?? '')]) . '</section><button class="btn dark">Aanvraag opslaan</button></form>';
    bottom();
}
function totalbox($t) {
    $l = '<div><span>Acts</span><b>' . eur($t['acts']) . '</b></div>';
    if ($t['toeslag'] > 0) $l .= '<div><span>Toeslag buitenland</span><b>' . eur($t['toeslag']) . '</b></div>';
    if ($t['korting'] > 0) $l .= '<div><span>Korting</span><b>- ' . eur($t['korting']) . '</b></div>';
    if ($t['reis'] > 0) $l .= '<div><span>Reiskosten</span><b>' . eur($t['reis']) . '</b></div>';
    return $l . '<div class="line"><span>Totaal excl. btw</span><b>' . eur($t['excl']) . '</b></div><div><span>Btw</span><b>' . eur($t['btw']) . '</b></div><div class="sum"><span>Totaal incl. btw</span><b>' . eur($t['incl']) . '</b></div>';
}
function page_bereken() { echo totalbox(totals(pitems(), pmoney() + ['country' => post('country')])); }
function mailto($b) {
    $n = explode(' ', trim($b['name']))[0]; $d = $b['event_date'] ? ' op ' . nl($b['event_date'], true) : '';
    $m = ['nieuw' => ['Je aanvraag bij La Negra Entertainment', "bedankt voor je aanvraag$d. Leuk dat je aan ons denkt! We bekijken wat het best bij je feest past en sturen je snel een voorstel.\n\nZijn er nog wensen of tijden waar we rekening mee kunnen houden?"],
        'offerte' => ['Je offerte van La Negra Entertainment', "onlangs stuurde ik je een offerte voor je evenement$d. Heb je alles kunnen bekijken?\n\nIk denk graag met je mee als je iets wilt aanpassen of vragen hebt."],
        'overleg' => ['Je evenement' . $d, "ik kom graag nog even terug op je evenement$d. Kunnen we samen de laatste punten doornemen?"],
        'bevestigd' => ['Je optreden' . $d, "we hebben er zin in$d! Kloppen de tijden en de locatie nog, en is er iets veranderd in het programma?"],
        'gespeeld' => ['Bedankt voor het mooie feest', "bedankt dat we erbij mochten zijn$d. We hopen dat jullie net zo genoten hebben als wij.\n\nWil je ons helpen met een korte review? Dat kan hier:\nhttps://g.page/r/Cfjy-bHzQkQyEBM/review"]];
    $x = $m[$b['status']] ?? ['La Negra Entertainment', ''];
    return 'mailto:' . rawurlencode($b['email']) . '?subject=' . rawurlencode($x[0]) . '&body=' . rawurlencode("Beste $n,\n\n" . $x[1] . "\n\nMet vriendelijke groet,\n\nElgin Felipa\nManager\nLa Negra Entertainment\nlanegra-entertainment.nl");
}
function wa($p) { $d = preg_replace('/\D/', '', $p); if (strpos($p, '+') === false) { if (strpos($d, '00') === 0) $d = substr($d, 2); elseif (strpos($d, '0') === 0) $d = '31' . substr($d, 1); } return 'https://wa.me/' . $d; }
function getb() { global $ID; $b = row(BQ . 'WHERE b.id=?', [$ID]); if (!$b) go('aanvragen', [], 'Deze boeking bestaat niet meer.'); return $b; }
function page_boeking() {
    global $POST, $ID; $b = getb();
    if ($POST) {
        $d = bdata() + pmoney() + ['updated' => date('c')];
        db()->beginTransaction();
        q('UPDATE bookings SET ' . implode('=?,', array_keys($d)) . '=? WHERE id=?', array_merge(array_values($d), [$ID]));
        q('DELETE FROM items WHERE booking_id=?', [$ID]);
        foreach (pitems() as $i) q('INSERT INTO items (booking_id,descr,qty,price) VALUES (?,?,?,?)', [$ID, $i['descr'], $i['qty'], $i['price']]);
        db()->commit(); go('boeking', ['id' => $ID], 'Opgeslagen.');
    }
    $items = rows('SELECT * FROM items WHERE booking_id=? ORDER BY id', [$ID]); $t = totals($items, $b);
    top(who($b), 'aanvragen');
    echo '<div class="head"><div><a class="back" href="' . url('aanvragen') . '">Terug naar aanvragen</a><h1>' . h(who($b)) . '</h1><p>' . h(implode(' · ', array_filter([nl($b['event_date'], true), $b['event_type'], $b['city']]))) . '</p></div>' . badge($b['status']) . '</div>';
    if ($b['event_date'] && !in_array($b['status'], ['afgerond', 'vervallen'], true)) {
        foreach (rows(BQ . "WHERE b.event_date=? AND b.id<>? AND b.status<>'vervallen'", [$b['event_date'], $ID]) as $x) {
            $vast = in_array($x['status'], VAST, true);
            echo '<p class="warn' . ($vast ? ' hard' : '') . '">' . ($vast ? 'Let op, op deze datum staat al een vaste boeking: ' : 'Op deze datum loopt nog een aanvraag: ') . '<a href="' . url('boeking', ['id' => $x['id']]) . '">' . h(who($x)) . '</a>' . ($x['start_time'] ? ' om ' . h($x['start_time']) : '') . '.</p>';
        }
    }
    echo '<div class="split"><form method="post" class="stack" id="bform" data-calc="' . url('bereken') . '">' . csrf() . '<section class="card"><h2>Acts en prijs</h2><div class="items" id="items"><div class="ihead"><span>Omschrijving</span><span>Aantal</span><span>Prijs p/st</span><span></span></div>';
    $tpl = function ($i) { return '<div class="item"><input name="descr[]" aria-label="Omschrijving" value="' . h($i['descr']) . '"><input name="qty[]" aria-label="Aantal" inputmode="decimal" value="' . plain($i['qty']) . '"><input name="price[]" aria-label="Prijs per stuk" inputmode="decimal" value="' . plain($i['price']) . '"><button type="button" class="x" aria-label="Regel verwijderen">×</button></div>'; };
    foreach ($items as $i) echo $tpl($i);
    echo '</div><template id="itpl">' . $tpl(['descr' => '', 'qty' => 1, 'price' => 0]) . '</template><label class="f"><span>Act toevoegen</span><select id="addact"><option value="">Kies een act…</option>';
    foreach (rows('SELECT * FROM acts WHERE active=1 ORDER BY sort,id') as $a) echo '<option data-n="' . h($a['name']) . '" data-p="' . plain($a['price']) . '" data-i="' . h($a['info']) . '" value="' . $a['id'] . '">' . h($a['name']) . ' · ' . eur($a['price']) . '</option>';
    echo '<option value="eigen" data-n="" data-p="0">Eigen regel</option></select></label><p class="hint" id="actinfo" role="status"></p><div class="grid three">' . field('Afstand enkele reis (km)', 'km', plain($b['km']), 'inputmode="decimal"') . field('Korting (%)', 'discount', plain($b['discount']), 'inputmode="decimal"')
        . sel('Btw', 'vat', opts(['9' => '9%', '21' => '21%', '0' => '0% (verlegd)'], (string)(int)$b['vat'], true)) . '</div><div class="totals" id="totals" aria-live="polite">' . totalbox($t) . '</div></section><section class="card"><h2>Evenement</h2>' . bfields($b) . '</section><button class="btn dark save">Wijzigingen opslaan</button></form><div class="stack">';

    echo '<section class="card"><h2>Status</h2><form method="post" action="' . url('status', ['id' => $ID]) . '" class="inline">' . csrf() . '<select name="status" aria-label="Status">' . opts(STATUS, $b['status'], true) . '</select><button class="btn dark">Wijzig</button></form>';
    echo '<h3>Volgende actie</h3><form method="post" action="' . url('opvolging', ['id' => $ID]) . '">' . csrf() . field('Wat', 'note', $b['followup_note'] ?? '') . field('Wanneer', 'date', $b['followup'] ?? '', 'type="date"') . '<div class="btns"><button class="btn dark">Plan</button>' . ($b['followup'] ? '<button class="btn ghost" name="done" value="1">Gedaan</button>' : '') . '</div></form></section>';
    echo '<section class="card"><h2>Klant</h2><p><a href="' . url('klant', ['id' => $b['client_id']]) . '"><b>' . h($b['name']) . '</b></a><br>' . h($b['company'] ? $b['company'] . ' · ' : '') . TYPES[$b['type']] . '</p><div class="btns">' . ($b['email'] ? '<a class="btn yellow" href="' . h(mailto($b)) . '">Mail</a>' : '') . ($b['phone'] ? '<a class="btn ghost" href="tel:' . h(preg_replace('/[^\d+]/', '', $b['phone'])) . '">Bel</a><a class="btn ghost" target="_blank" rel="noopener" href="' . h(wa($b['phone'])) . '">WhatsApp</a>' : '') . '</div></section>';
    if (in_array($b['status'], VAST, true) && $t['incl'] > 0) {
        echo '<section class="card"><h2>Betalingen</h2>';
        foreach (payplan($b, $b['type'], $t['incl']) as $p) echo '<form method="post" action="' . url('betaald', ['id' => $ID]) . '" class="pay">' . csrf() . '<input type="hidden" name="k" value="' . $p[0] . '"><span><b>' . eur($p[2]) . '</b><small>' . $p[1] . ($b[$p[0]] ? ', betaald ' . nl($b[$p[0]]) : ($p[3] ? ', uiterlijk ' . nl($p[3]) : '')) . '</small></span><button class="btn ' . ($b[$p[0]] ? 'ghost">Ongedaan' : 'dark">Betaald') . '</button></form>';
        echo '</section>';
    }
    echo '<section class="card"><h2>Logboek</h2><form method="post" action="' . url('notitie', ['id' => $ID]) . '">' . csrf() . area('Notitie', 'body', '') . '<button class="btn dark">Toevoegen</button></form><ul class="log">';
    foreach (rows('SELECT * FROM log WHERE booking_id=? ORDER BY id DESC', [$ID]) as $l) echo '<li' . ($l['auto'] ? ' class="auto"' : '') . '><small>' . nl(substr($l['at'], 0, 10)) . ' ' . substr($l['at'], 11, 5) . '</small>' . nl2br(h($l['body'])) . '</li>';
    echo '</ul></section><form method="post" action="' . url('wis', ['id' => $ID]) . '" data-confirm="Deze boeking definitief verwijderen? Dit kan niet ongedaan worden gemaakt.">' . csrf() . '<input type="hidden" name="wat" value="boeking"><button class="linkbtn">Boeking verwijderen</button></form></div></div>';
    bottom();
}
function page_status() { global $ID; getb(); setstatus($ID, post('status')); go('boeking', ['id' => $ID], 'Status gewijzigd.'); }
function page_notitie() { global $ID; getb(); if (post('body', 5000) !== '') addlog($ID, post('body', 5000), 0); go('boeking', ['id' => $ID]); }
function page_opvolging() {
    global $ID; $b = getb();
    if (post('done')) { q('UPDATE bookings SET followup=NULL, followup_note=? WHERE id=?', ['', $ID]); addlog($ID, 'Gedaan: ' . ($b['followup_note'] ?: 'opvolging')); go('boeking', ['id' => $ID], 'Afgevinkt.'); }
    q('UPDATE bookings SET followup=?, followup_note=? WHERE id=?', [isodate(post('date')), post('note'), $ID]); go('boeking', ['id' => $ID], 'Actie gepland.');
}
function page_betaald() {
    global $ID; $b = getb(); $k = pick(post('k'), ['paid_deposit', 'paid_topup', 'paid_rest'], ''); if (!$k) go('boeking', ['id' => $ID]);
    q("UPDATE bookings SET $k=? WHERE id=?", [$b[$k] ? null : today(), $ID]);
    $n = ['paid_deposit' => 'Reservering', 'paid_topup' => 'Aanvulling', 'paid_rest' => 'Restbedrag'][$k];
    addlog($ID, $n . ($b[$k] ? ' weer op open gezet' : ' betaald')); go('boeking', ['id' => $ID], 'Betaling bijgewerkt.');
}
function page_wis() {
    global $ID; $w = pick(post('wat'), ['boeking', 'klant'], ''); if (!$w) go('vandaag');
    q('DELETE FROM ' . ($w === 'klant' ? 'clients' : 'bookings') . ' WHERE id=?', [$ID]);
    go($w === 'klant' ? 'klanten' : 'aanvragen', [], ucfirst($w) . ' verwijderd.');
}
/** Haalt optredens uit de Google Agenda "La Negra optredens" (dezelfde koppeling als de website) op als bevestigde boekingen. */
function page_importeer() {
    $g = __DIR__ . '/../../agenda/_google.php';
    if (!is_file($g)) go('agenda', [], 'De Google Agenda-koppeling van de website is niet gevonden.');
    require_once $g;
    if (LNA_CALENDAR_ID === '') go('agenda', [], 'Google Agenda is nog niet gekoppeld op de website.');
    if (!in_array('gcal_id', array_column(rows('PRAGMA table_info(bookings)'), 'name'), true)) {
        db()->exec('ALTER TABLE bookings ADD COLUMN gcal_id TEXT'); db()->exec('CREATE UNIQUE INDEX b_gcal ON bookings(gcal_id)');
    }
    $tz = new DateTimeZone('Europe/Amsterdam');
    try { $evs = lna_events(new DateTimeImmutable('first day of this month 00:00', $tz), new DateTimeImmutable('+24 months', $tz)); }
    catch (Throwable $t) { go('agenda', [], 'Ophalen uit Google Agenda mislukt: ' . $t->getMessage()); }
    $new = 0; $had = 0; $skip = 0; $first = null;
    db()->beginTransaction();
    foreach ($evs as $e) {
        $gid = (string)($e['id'] ?? ''); $title = trim((string)($e['summary'] ?? ''));
        if ($gid === '' || stripos($title, 'OPTIE') === 0 || empty($e['start']['dateTime'])) { $skip++; continue; }
        if (val('SELECT 1 FROM bookings WHERE gcal_id=?', [$gid])) { $had++; continue; }
        $s = (new DateTimeImmutable($e['start']['dateTime']))->setTimezone($tz);
        $en = empty($e['end']['dateTime']) ? null : (new DateTimeImmutable($e['end']['dateTime']))->setTimezone($tz);
        $desc = trim(html_entity_decode(strip_tags(preg_replace('#<br\s*/?>|</p>|</div>#i', "\n", (string)($e['description'] ?? ''))), ENT_QUOTES, 'UTF-8'));
        $f = function ($k) use ($desc) { return preg_match('/^' . $k . ':[ \t]*(.*)$/mi', $desc, $m) ? trim($m[1]) : ''; };
        $naam = $f('Naam'); $email = $f('E-mail'); $plaats = $f('Plaats'); $act = $f('Act');
        if ($naam === '') $naam = trim(preg_replace('/^(GEBOEKT|BEVESTIGD)\s*[–-]\s*/iu', '', $title)) ?: 'Onbekend (Google Agenda)';
        $cid = client_for(['type' => 'particulier', 'name' => mb_substr($naam, 0, 120), 'company' => '', 'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '',
            'phone' => mb_substr($f('Telefoon'), 0, 40), 'city' => mb_substr($plaats, 0, 160)]);
        q('INSERT INTO bookings (client_id,status,event_type,event_date,start_time,end_time,venue,city,country,source,wish,notes,confirmed_at,created,updated,gcal_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [$cid, 'bevestigd', '', $s->format('Y-m-d'), $s->format('H:i'), $en ? $en->format('H:i') : null, mb_substr((string)($e['location'] ?? ''), 0, 160), mb_substr($plaats, 0, 160), 'Nederland',
             'Google Agenda', $act !== '' ? 'Gewenste act: ' . $act : '', mb_substr(trim('Uit Google Agenda: ' . $title . "\n\n" . $desc), 0, 4000), today(), date('c'), date('c'), $gid]);
        addlog(db()->lastInsertId(), 'Overgenomen uit Google Agenda');
        $new++; $first = $first ?: $s->format('Y-m');
    }
    db()->commit();
    go('agenda', $first ? ['m' => $first] : [], $new . ' ' . ($new === 1 ? 'optreden' : 'optredens') . ' overgenomen uit Google Agenda.'
        . ($had ? " $had stond(en) er al in." : '') . ($skip ? " $skip overgeslagen (opties of hele dagen)." : '') . ($new ? ' Vul bedragen en contactgegevens per boeking aan.' : ''));
}
function page_agenda() {
    $m = preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $_GET['m'] ?? '') ? $_GET['m'] : date('Y-m');
    $first = "$m-01"; $n = (int)date('t', strtotime($first)); $off = ((int)date('N', strtotime($first))) - 1;
    $by = []; foreach (rows(BQ . "WHERE substr(b.event_date,1,7)=? AND b.status<>'vervallen' ORDER BY b.start_time", [$m]) as $b) $by[$b['event_date']][] = $b;
    top('Agenda', 'agenda');
    echo '<div class="head"><h1>' . ucfirst(MAANDEN[(int)substr($m, 5)]) . ' ' . substr($m, 0, 4) . '</h1><div class="btns"><a class="btn ghost" href="' . url('agenda', ['m' => date('Y-m', strtotime("$first -1 month"))]) . '">Vorige</a><a class="btn ghost" href="' . url('agenda') . '">Nu</a><a class="btn ghost" href="' . url('agenda', ['m' => date('Y-m', strtotime("$first +1 month"))]) . '">Volgende</a>' . '<form method="post" action="' . url('importeer') . '">' . csrf() . '<button class="btn ghost">Ophalen uit Google Agenda</button></form>' . '</div></div>';
    echo '<div class="cal"><div class="dn">ma</div><div class="dn">di</div><div class="dn">wo</div><div class="dn">do</div><div class="dn">vr</div><div class="dn">za</div><div class="dn">zo</div>' . str_repeat('<div class="off"></div>', $off);
    for ($i = 1; $i <= $n; $i++) {
        $d = sprintf('%s-%02d', $m, $i); $has = isset($by[$d]);
        echo '<div class="day' . ($d === today() ? ' now' : '') . ($has ? ' has' : '') . '"><a class="nr" href="' . url('nieuw', ['datum' => $d]) . '" aria-label="Nieuwe aanvraag op ' . nl($d) . '">' . $i . '</a><span class="wd">' . DAGEN[date('w', strtotime($d))] . '</span>';
        foreach ($by[$d] ?? [] as $b) echo '<a class="ev s-' . $b['status'] . '" href="' . url('boeking', ['id' => $b['id']]) . '">' . ($b['start_time'] ? h($b['start_time']) . ' ' : '') . h(who($b)) . '</a>';
        if ($has) echo '<a class="jump" href="#d-' . $d . '" aria-label="Optredens op ' . nl($d) . '"></a>';
        echo '</div>';
    }
    echo '</div>';
    // Telefoon: onder de kalender de optredens per dag
    if ($by) { ksort($by); echo '<div class="mlist">'; foreach ($by as $d => $list) { echo '<div class="mday" id="d-' . $d . '"><b>' . nl($d, true) . '</b>'; foreach ($list as $b) echo '<a class="ev s-' . $b['status'] . '" href="' . url('boeking', ['id' => $b['id']]) . '">' . ($b['start_time'] ? h($b['start_time']) . ' ' : '') . h(who($b)) . '</a>'; echo '</div>'; } echo '</div>'; }
    echo ($by ? '' : '<p class="empty mob">Geen aanvragen of optredens in deze maand.</p>') . '<p class="legend">' . badge('bevestigd') . badge('gespeeld') . badge('nieuw') . badge('offerte') . badge('overleg') . '</p>';
    bottom();
}
function page_klanten() {
    $s = is_string($_GET['s'] ?? null) ? trim($_GET['s']) : ''; $like = '%' . $s . '%';
    top('Klanten', 'klanten');
    echo '<div class="head"><h1>Klanten</h1></div><form class="search" method="get"><input type="hidden" name="p" value="klanten"><input type="search" name="s" value="' . h($s) . '" placeholder="Zoek op naam, bedrijf of e-mail" aria-label="Zoeken"><button class="btn dark">Zoek</button></form><section class="card">';
    $r = rows("SELECT c.*, (SELECT COUNT(*) FROM bookings b WHERE b.client_id=c.id) n FROM clients c WHERE c.name LIKE ? OR c.company LIKE ? OR c.email LIKE ? ORDER BY lower(CASE WHEN c.company<>'' THEN c.company ELSE c.name END) LIMIT 500", [$like, $like, $like]);
    foreach ($r as $c) echo '<a class="row" href="' . url('klant', ['id' => $c['id']]) . '"><span><b>' . h(who($c)) . '</b><small>' . h(implode(' · ', array_filter([$c['company'] ? $c['name'] : '', $c['email'], $c['phone']]))) . '</small></span><span class="r"><em>' . TYPES[$c['type']] . '</em><small>' . $c['n'] . ' ' . ($c['n'] == 1 ? 'aanvraag' : 'aanvragen') . '</small></span></a>';
    if (!$r) echo '<p class="empty">' . ($s !== '' ? 'Niets gevonden.' : 'Klanten verschijnen hier zodra je een aanvraag toevoegt.') . '</p>';
    echo '</section>'; bottom();
}
function page_klant() {
    global $POST, $ID; $c = row('SELECT * FROM clients WHERE id=?', [$ID]); if (!$c) go('klanten');
    if ($POST) {
        q('UPDATE clients SET name=?,company=?,email=?,phone=?,type=?,address=?,city=?,discount=?,notes=? WHERE id=?', [post('name') ?: $c['name'], post('company'), post('email'), post('phone', 40), pick(post('type'), array_keys(TYPES), 'particulier'), post('address'), post('city'), min(100, max(0, num(post('discount')))), post('notes', 5000), $ID]);
        go('klant', ['id' => $ID], 'Klant opgeslagen.');
    }
    top(who($c), 'klanten');
    echo '<div class="head"><div><a class="back" href="' . url('klanten') . '">Terug naar klanten</a><h1>' . h(who($c)) . '</h1></div><a class="btn yellow" href="' . url('nieuw', ['klant' => $ID]) . '">Nieuwe aanvraag</a></div><div class="split"><form method="post" class="card">' . csrf() . '<h2>Gegevens</h2>' . cfields($c) . '<div class="grid">' . field('Adres', 'address', $c['address']) . field('Plaats', 'city', $c['city']) . field('Vaste korting (%), voor partners', 'discount', plain($c['discount']), 'inputmode="decimal"') . area('Notities', 'notes', $c['notes']) . '</div><button class="btn dark">Opslaan</button></form><div class="stack"><section class="card"><h2>Aanvragen en boekingen</h2>';
    $r = rows(BQ . 'WHERE c.id=? ORDER BY b.event_date DESC', [$ID]); foreach ($r as $b) echo brow($b); if (!$r) echo '<p class="empty">Nog geen aanvragen.</p>';
    echo '</section><form method="post" action="' . url('wis', ['id' => $ID]) . '" data-confirm="Deze klant en alle ' . count($r) . ' aanvragen en boekingen definitief verwijderen? Dit kan niet ongedaan worden gemaakt.">' . csrf() . '<input type="hidden" name="wat" value="klant"><button class="linkbtn">Klant en alle gegevens verwijderen</button></form></div></div>';
    bottom();
}
function page_acts() {
    global $POST;
    if ($POST) {
        foreach ((array)($_POST['a'] ?? []) as $id => $a) if (is_array($a) && trim((string)($a['name'] ?? '')) !== '') q('UPDATE acts SET name=?,price=?,info=?,active=? WHERE id=?', [mb_substr(trim($a['name']), 0, 120), num($a['price'] ?? 0), mb_substr(trim((string)($a['info'] ?? '')), 0, 300), empty($a['active']) ? 0 : 1, (int)$id]);
        if (post('new_name') !== '') q('INSERT INTO acts (name,price,info,sort) VALUES (?,?,?,?)', [post('new_name', 120), num(post('new_price')), post('new_info'), 1 + (int)val('SELECT MAX(sort) FROM acts')]);
        go('acts', [], 'Acts opgeslagen.');
    }
    top('Acts en prijzen', 'instellingen');
    echo '<div class="head"><div><a class="back" href="' . url('instellingen') . '">Terug</a><h1>Acts en prijzen</h1><p>Excl. btw en reiskosten. Een nieuwe prijs verandert bestaande boekingen niet.</p></div></div><form method="post" class="card">' . csrf() . '<div class="acts">';
    foreach (rows('SELECT * FROM acts ORDER BY sort,id') as $a) echo '<div class="act"><input name="a[' . $a['id'] . '][name]" aria-label="Naam" value="' . h($a['name']) . '"><input name="a[' . $a['id'] . '][price]" aria-label="Prijs" inputmode="decimal" value="' . plain($a['price']) . '"><input class="info" name="a[' . $a['id'] . '][info]" aria-label="Toelichting" placeholder="Toelichting" value="' . h($a['info']) . '"><label class="chk"><input type="checkbox" name="a[' . $a['id'] . '][active]" value="1"' . ($a['active'] ? ' checked' : '') . '> Actief</label></div>';
    echo '</div><h3>Act toevoegen</h3><div class="act"><input name="new_name" placeholder="Naam" aria-label="Naam nieuwe act"><input name="new_price" placeholder="Prijs" aria-label="Prijs nieuwe act" inputmode="decimal"><input class="info" name="new_info" placeholder="Toelichting" aria-label="Toelichting nieuwe act"></div><button class="btn dark">Opslaan</button></form>';
    bottom();
}
function page_instellingen() {
    global $POST, $me;
    if ($POST && post('form') === 'reken') {
        foreach (['km_tarief', 'toeslag_buitenland', 'opvolgdagen', 'reservering'] as $k) q('UPDATE settings SET v=? WHERE k=?', [(string)max(0, num(post($k))), $k]);
        go('instellingen', [], 'Instellingen opgeslagen.');
    }
    if ($POST && post('form') === 'sleutel') { q("UPDATE settings SET v=? WHERE k='agenda_sleutel'", [bin2hex(random_bytes(20))]); go('instellingen', [], 'Nieuwe agendalink gemaakt. De oude werkt niet meer.'); }
    if ($POST && post('form') === 'ww') {
        if (!password_verify((string)($_POST['old'] ?? ''), $me['pass'])) go('instellingen', [], 'Je huidige wachtwoord klopt niet.');
        if (mb_strlen((string)($_POST['new'] ?? '')) < 10) go('instellingen', [], 'Kies een wachtwoord van minimaal 10 tekens.');
        q('UPDATE users SET pass=? WHERE id=?', [password_hash($_POST['new'], PASSWORD_DEFAULT), $me['id']]); go('instellingen', [], 'Wachtwoord gewijzigd.');
    }
    $base = 'https://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
    top('Meer', 'instellingen');
    echo '<div class="head"><h1>Meer</h1></div><div class="split"><div class="stack"><section class="card"><h2>Acts en prijzen</h2><p>Pas je acts, prijzen en toelichting aan.</p><a class="btn dark" href="' . url('acts') . '">Acts beheren</a></section><form method="post" class="card">' . csrf() . '<input type="hidden" name="form" value="reken"><h2>Rekenregels</h2><div class="grid">'
        . field('Reiskosten per km (€)', 'km_tarief', plain(setting('km_tarief')), 'inputmode="decimal"') . field('Toeslag buitenland (%)', 'toeslag_buitenland', plain(setting('toeslag_buitenland')), 'inputmode="decimal"') . field('Reservering (€)', 'reservering', plain(setting('reservering')), 'inputmode="decimal"') . field('Offerte opvolgen na (dagen)', 'opvolgdagen', plain(setting('opvolgdagen')), 'inputmode="numeric"') . '</div><button class="btn dark">Opslaan</button></form>';
    echo '<section class="card"><h2>Agenda koppelen</h2><p>Voeg deze link toe in Google Agenda (via URL), Outlook of je iPhone. Bevestigde boekingen verschijnen dan vanzelf. Houd de link privé.</p><input class="copy" readonly aria-label="Agendalink" value="' . h($base . '/agenda.php?sleutel=' . setting('agenda_sleutel')) . '"><form method="post">' . csrf() . '<input type="hidden" name="form" value="sleutel"><button class="linkbtn">Nieuwe link maken</button></form></section></div>';
    echo '<section class="card"><h2>Google Agenda</h2><p>Haal de optredens uit je agenda "La Negra optredens" op als bevestigde boekingen. Al opgehaalde afspraken worden overgeslagen, net als opties ("OPTIE") en hele-dag-afspraken.</p>' . '<form method="post" action="' . url('importeer') . '">' . csrf() . '<button class="btn ghost">Ophalen uit Google Agenda</button></form>' . '</section>';
    echo '<div class="stack"><section class="card"><h2>Website koppelen</h2><p>Zet deze regel onderaan elke pagina met het aanvraagformulier, vlak voor &lt;/body&gt;. Aanvragen komen dan ook hier binnen. Je huidige mail blijft werken.</p><input class="copy" readonly aria-label="Code voor de website" value="' . h('<script src="' . $base . '/koppeling.js"></script>') . '"></section>';
    echo '<section class="card"><h2>Back-up en export</h2><p>Download elke week een back-up en bewaar die veilig, want er staan klantgegevens in.</p><div class="btns"><form method="post" action="' . url('backup') . '">' . csrf() . '<button class="btn dark">Back-up</button></form><form method="post" action="' . url('export') . '">' . csrf() . '<button class="btn ghost">Excel-lijst (csv)</button></form></div></section>';
    echo '<form method="post" class="card">' . csrf() . '<input type="hidden" name="form" value="ww"><h2>Wachtwoord</h2>' . field('Huidig wachtwoord', 'old', '', 'type="password" required autocomplete="current-password"') . field('Nieuw wachtwoord', 'new', '', 'type="password" required minlength="10" autocomplete="new-password"') . '<button class="btn dark">Wijzig wachtwoord</button></form><form method="post" action="' . url('uitloggen') . '">' . csrf() . '<button class="btn ghost">Uitloggen</button></form></div></div>';
    bottom();
}
function page_backup() {
    $tmp = __DIR__ . '/../data/backup-' . bin2hex(random_bytes(12)) . '.tmp';
    db()->exec('VACUUM INTO ' . db()->quote($tmp));
    header('Content-Type: application/octet-stream'); header('Content-Disposition: attachment; filename="lanegra-crm-' . today() . '.sqlite"'); header('Content-Length: ' . filesize($tmp));
    readfile($tmp); unlink($tmp); exit;
}
function page_export() {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="lanegra-boekingen-' . today() . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    $safe = function ($v) { $v = (string)$v; return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v; };
    fputcsv($o, ['Nr', 'Status', 'Datum', 'Begin', 'Eind', 'Klant', 'Contactpersoon', 'Soort klant', 'E-mail', 'Telefoon', 'Evenement', 'Locatie', 'Plaats', 'Land', 'Acts', 'Excl. btw', 'Btw', 'Incl. btw', 'Via'], ';', '"', '');
    foreach (rows(BQ . 'ORDER BY b.event_date') as $b) {
        $t = btotal($b); $a = implode(', ', array_map(function ($i) { return plain($i['qty']) . 'x ' . $i['descr']; }, rows('SELECT * FROM items WHERE booking_id=?', [$b['id']])));
        fputcsv($o, array_map($safe, [$b['id'], STATUS[$b['status']], $b['event_date'], $b['start_time'], $b['end_time'], who($b), $b['name'], TYPES[$b['type']], $b['email'], $b['phone'], $b['event_type'], $b['venue'], $b['city'], $b['country'], $a, plain($t['excl']), plain($t['btw']), plain($t['incl']), $b['source']]), ';', '"', '');
    }
    exit;
}
