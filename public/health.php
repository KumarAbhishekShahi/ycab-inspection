<?php
declare(strict_types=1);
// Environment check. Open /health.php?key=<health_key from config.php>. Wrong/missing key → 404.
require __DIR__ . '/../app/bootstrap.php';

$key = (string) ($_GET['key'] ?? '');
if ($key === '' || !hash_equals((string) config('health_key'), $key)) {
    http_response_code(404);
    exit('Not found');
}
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

$checks = [];
$add = function (string $name, bool $ok, string $detail = '') use (&$checks): void {
    $checks[] = [$name, $ok, $detail];
};

$add('PHP ≥ 8.1', version_compare(PHP_VERSION, '8.1.0', '>='), PHP_VERSION);
foreach (['pdo_mysql', 'gd', 'mbstring', 'fileinfo', 'openssl'] as $ext) {
    $add("Extension $ext", extension_loaded($ext));
}
if (extension_loaded('gd')) {
    $add('GD JPEG support', !empty(gd_info()['JPEG Support']));
}

try {
    $ver = (string) db()->query('SELECT VERSION()')->fetchColumn();
    $add('Database connection', true, $ver);
    try {
        $n = (int) db()->query('SELECT COUNT(*) FROM schema_migrations')->fetchColumn();
        $files = count(glob(APP_ROOT . '/db/migrations/*.sql') ?: []);
        $add('Migrations applied', $n === $files, "$n of $files");
    } catch (Throwable) {
        $add('Migrations applied', false, 'run: php scripts/migrate.php');
    }
} catch (Throwable $ex) {
    $add('Database connection', false, 'check db settings in config.php');
    error_log('health db: ' . $ex->getMessage());
}

$storage = (string) config('storage_path');
$add('Storage writable', is_dir($storage) && is_writable($storage), $storage);
$add('Storage outside web root', !str_starts_with((realpath($storage) ?: $storage) . '/', (realpath(__DIR__) ?: __DIR__) . '/'));
$add('HTTPS', is_https() || config('app_env') !== 'production', is_https() ? 'on' : 'off');
$add('display_errors off in production', config('app_env') !== 'production' || !ini_get('display_errors'));

$ini = [];
foreach (['upload_max_filesize', 'post_max_size', 'max_file_uploads', 'max_execution_time', 'memory_limit'] as $k) {
    $ini[$k] = (string) ini_get($k);
}
$allOk = !in_array(false, array_column($checks, 1), true);
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Health – YCAB</title>
<style>body{font-family:system-ui,sans-serif;padding:16px;color:#1f2937}table{border-collapse:collapse}
td{padding:6px 10px;border-bottom:1px solid #e5e7eb}.ok{color:#047857}.bad{color:#b91c1c;font-weight:600}</style></head>
<body>
<h1><?= $allOk ? '✅ All checks passed' : '❌ Some checks failed' ?></h1>
<table>
<?php foreach ($checks as [$name, $ok, $detail]): ?>
  <tr><td><?= e($name) ?></td><td class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? 'OK' : 'FAIL' ?></td><td><?= e($detail) ?></td></tr>
<?php endforeach; ?>
</table>
<h2>PHP limits (need upload_max_filesize ≥ 8M, post_max_size ≥ 10M, max_execution_time ≥ 60 for PDFs)</h2>
<table>
<?php foreach ($ini as $k => $v): ?>
  <tr><td><?= e($k) ?></td><td><?= e($v) ?></td></tr>
<?php endforeach; ?>
</table>
<p><small>Env: <?= e(config('app_env')) ?> · <?= e(date('j M Y, h:i a')) ?></small></p>
</body></html>
