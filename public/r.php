<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/app/lib/audit.php';
require APP_ROOT . '/app/lib/images.php';
require APP_ROOT . '/app/report.php';

// F05: public report link. No login; the token is the permission. Serves the latest version.
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: private, no-store');

$token = isset($_GET['t']) && is_string($_GET['t']) ? $_GET['t'] : '';
$stmt = db()->prepare(
    "SELECT i.id, i.pdf_path, i.pdf_version, s.expires_at
       FROM share_links s JOIN inspections i ON i.id = s.inspection_id
      WHERE s.token_hash = ? AND s.purpose = 'report'"
);
$stmt->execute([hash('sha256', $token)]);
$row = $stmt->fetch();

if ($row && $row['expires_at'] <= date('Y-m-d H:i:s')) {
    http_response_code(410);
    exit('This link has expired. Please ask YOGa Clean Air for a new one.');
}
$path = $row ? report_version_path($row, (int) $row['pdf_version']) : null;
if ($path === null) {
    http_response_code(404);
    exit('Report not found.');
}
audit('share_download', null, 'inspection', (int) $row['id']);
report_send($path);
