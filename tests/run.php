<?php
declare(strict_types=1);
// Tiny dependency-free test runner (TST-04). Runs every tests/unit/*Test.php.
// Local:  php tests/run.php   (or: docker compose exec app php tests/run.php)
// Unit tests must not need the database or config.php.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('APP_ROOT', dirname(__DIR__));
date_default_timezone_set('Asia/Kolkata');
if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed { return $default; }
}
require APP_ROOT . '/app/lib/helpers.php';

$GLOBALS['__tests'] = [];
function test(string $name, callable $fn): void { $GLOBALS['__tests'][] = [$name, $fn]; }

final class AssertionFailed extends Exception {}
function assert_true(bool $cond, string $msg = 'expected true'): void
{
    if (!$cond) { throw new AssertionFailed($msg); }
}
function assert_same(mixed $expected, mixed $actual, string $msg = ''): void
{
    if ($expected !== $actual) {
        throw new AssertionFailed(($msg ? "$msg: " : '') . 'expected ' . var_export($expected, true)
            . ', got ' . var_export($actual, true));
    }
}

$files = glob(__DIR__ . '/unit/*Test.php') ?: [];
sort($files);
foreach ($files as $f) { require $f; }

$pass = 0; $fail = 0;
foreach ($GLOBALS['__tests'] as [$name, $fn]) {
    try { $fn(); $pass++; echo "  ✓ $name\n"; }
    catch (Throwable $e) { $fail++; echo "  ✗ $name — " . $e->getMessage() . "\n"; }
}
echo "\n$pass passed, $fail failed (" . count($files) . " files)\n";
exit($fail > 0 ? 1 : 0);
