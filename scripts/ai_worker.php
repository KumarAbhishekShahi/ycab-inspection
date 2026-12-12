<?php
declare(strict_types=1);
// F18: checks queued photos. cron: */3 * * * * php ~/ycab/scripts/ai_worker.php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/app/lib/images.php';
require APP_ROOT . '/app/prechecks.php';

const AI_RUN_SECONDS = 50;
const AI_CALL_SECONDS = 20;
const AI_MAX_JOBS = 20;

$lock = fopen(photo_full_path('ai_worker.lock'), 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    exit("Another worker is running.\n");
}
$deadline = microtime(true) + AI_RUN_SECONDS;

// Housekeeping: retry jobs a crash left running, drop old raw replies and unsent forms' rows.
db()->exec("UPDATE ai_jobs SET status = IF(attempts >= 3, 'failed', 'queued') WHERE status = 'running' AND run_after < NOW() - INTERVAL 5 MINUTE");
db()->exec('UPDATE ai_checks SET raw = NULL WHERE raw IS NOT NULL AND created_at < NOW() - INTERVAL 90 DAY');
db()->exec('DELETE FROM ai_checks WHERE precheck_id IS NULL AND created_at < NOW() - INTERVAL 30 DAY');
db()->exec('DELETE FROM ai_jobs WHERE precheck_id IS NULL AND created_at < NOW() - INTERVAL 30 DAY');

$provider = ai_provider();
$done = 0;
$prechecks = [];
if ($provider !== null) {
    $jobs = db()->query("SELECT * FROM ai_jobs WHERE status = 'queued' AND run_after <= NOW() ORDER BY id LIMIT " . AI_MAX_JOBS)->fetchAll();
    foreach ($jobs as $job) {
        // Both tries of a job must fit in what is left of this run.
        $timeout = (int) min(AI_CALL_SECONDS, ($deadline - microtime(true)) / 2);
        if ($timeout < 5) {
            break;
        }
        ai_run($job, $provider, $timeout, false);
        if ($job['precheck_id'] !== null) {
            $prechecks[(int) $job['precheck_id']] = true;
        }
        $done++;
    }
}
foreach (array_keys($prechecks) as $id) {
    precheck_refresh_outcome($id);
}
echo "Processed $done job(s).\n";
