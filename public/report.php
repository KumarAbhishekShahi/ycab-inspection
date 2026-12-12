<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/app/lib/auth.php';
require APP_ROOT . '/app/lib/images.php';
require APP_ROOT . '/app/report.php';

// F05: download for logged-in users. Older versions are for office and admin only.
$user = require_login();
$idParam = input($_GET, 'id');
$row = require_inspection_access(ctype_digit($idParam) ? (int) $idParam : 0, $user);

$latest = (int) $row['pdf_version'];
$v = input($_GET, 'v');
$version = $v === '' ? $latest : (ctype_digit($v) ? (int) $v : 0);
if ($version !== $latest && $user['role'] === 'engineer') {
    forbid();
}
$path = report_version_path($row, $version);
if ($path === null) {
    http_response_code(404);
    exit('Report not found.');
}
report_send($path);
