<?php
declare(strict_types=1);
/**
 * Arranque común: configuración, sesión, base de datos y utilidades.
 */
define('ROOT', dirname(__DIR__));
$cfg = require ROOT . '/config/config.php';
if (is_file(ROOT . '/config/config.local.php')) {
    $cfg = array_merge($cfg, require ROOT . '/config/config.local.php');
}
$GLOBALS['cfg'] = $cfg;

date_default_timezone_set($cfg['timezone']);
error_reporting(E_ALL);
ini_set('display_errors', $cfg['debug'] ? '1' : '0');

// Ruta base: permite instalar en la raíz (/) o en una subcarpeta (/bodeganube)
$docroot = rtrim(str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
$root    = str_replace('\\', '/', ROOT);
define('BASE', ($docroot !== '' && str_starts_with($root, $docroot)) ? substr($root, strlen($docroot)) : '');

session_name('bodeganube');
session_set_cookie_params([
    'lifetime' => 0, 'path' => '/', 'httponly' => true,
    'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']),
]);
session_start();

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

require ROOT . '/includes/helpers.php';
require ROOT . '/includes/auth.php';
require ROOT . '/includes/layout.php';
