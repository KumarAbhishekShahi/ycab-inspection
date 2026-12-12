<?php
declare(strict_types=1);

// Include this first in every page and script:  require __DIR__ . '/../app/bootstrap.php';

define('APP_ROOT', dirname(__DIR__));

$configFile = getenv('YCAB_CONFIG') ?: APP_ROOT . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Missing config.php — copy config.sample.php to config.php and edit it.');
}
$GLOBALS['__config'] = require $configFile;

/** Read a config value with dot notation, e.g. config('db.host'). */
function config(string $key, mixed $default = null): mixed
{
    $value = $GLOBALS['__config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

date_default_timezone_set('Asia/Kolkata');

$isProd = config('app_env') === 'production';
error_reporting(E_ALL);
ini_set('display_errors', $isProd ? '0' : '1');
ini_set('log_errors', '1');
$logDir = rtrim((string) config('storage_path', APP_ROOT . '/storage'), '/') . '/logs';
if (is_dir($logDir) || @mkdir($logDir, 0750, true)) {
    ini_set('error_log', $logDir . '/php-error.log');
}

require APP_ROOT . '/app/lib/db.php';
require APP_ROOT . '/app/lib/helpers.php';

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_name('ycab_sid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}
