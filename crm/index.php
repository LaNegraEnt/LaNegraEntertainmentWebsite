<?php
require __DIR__ . '/app/lib.php';
$https = (($_SERVER['HTTPS'] ?? '') && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' || ($_SERVER['SERVER_PORT'] ?? '') === '443';
$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
if (!$https && !$local) { header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); exit; }
ini_set('session.use_strict_mode', '1');
// 30 dagen ingelogd blijven, met een eigen sessiemap zodat de hosting ze niet tussentijds opruimt
const DAGEN30 = 2592000;
$sess = __DIR__ . '/data/sessions';
if (!is_dir($sess)) @mkdir($sess, 0700);
if (is_writable($sess)) session_save_path($sess);
ini_set('session.gc_maxlifetime', (string)DAGEN30); ini_set('session.gc_probability', '1'); ini_set('session.gc_divisor', '100');
session_name('lncrm');
session_set_cookie_params(['lifetime' => DAGEN30, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
session_start();
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
header('X-Content-Type-Options: nosniff'); header('X-Robots-Tag: noindex, nofollow'); header('Referrer-Policy: same-origin'); header('Cache-Control: no-store');
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
$P = is_string($_GET['p'] ?? null) ? $_GET['p'] : 'vandaag';
$ID = (int)($_GET['id'] ?? 0);
$POST = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($POST && !hash_equals($_SESSION['csrf'], post('csrf'))) { http_response_code(400); exit('Je sessie is verlopen. Ga terug, ververs de pagina en probeer het opnieuw.'); }
require __DIR__ . '/app/pages.php';

$users = (int)val('SELECT COUNT(*) FROM users');
if (!$users || $CFG['wachtwoord_reset'] === true) { page_setup($users); exit; }
$me = empty($_SESSION['uid']) ? null : row('SELECT * FROM users WHERE id=?', [$_SESSION['uid']]);
if (!$me) { page_login(); exit; }

setcookie(session_name(), session_id(), ['expires' => time() + DAGEN30, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
$routes = ['vandaag', 'aanvragen', 'boeking', 'nieuw', 'agenda', 'klanten', 'klant', 'acts', 'instellingen', 'bereken', 'status', 'notitie', 'opvolging', 'betaald', 'wis', 'export', 'backup', 'uitloggen', 'importeer'];
if (!in_array($P, $routes, true)) go('vandaag');
if (in_array($P, ['bereken', 'status', 'notitie', 'opvolging', 'betaald', 'wis', 'backup', 'export', 'uitloggen', 'importeer'], true) && !$POST) go('vandaag');
('page_' . $P)();
