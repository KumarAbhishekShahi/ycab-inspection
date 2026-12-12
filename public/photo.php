<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/app/lib/auth.php';
require APP_ROOT . '/app/lib/images.php';

// F04: the only way to read a stored photo.
$user = current_user() ?? forbid();
$stmt = db()->prepare('SELECT inspection_id, file_path FROM photos WHERE id = ?');
$id = input($_GET, 'id');
$stmt->execute([ctype_digit($id) ? (int) $id : 0]);
$photo = $stmt->fetch();
// An unknown id looks the same as someone else's photo to an engineer.
require_inspection_access($photo ? (int) $photo['inspection_id'] : 0, $user);
$path = photo_full_path($photo['file_path']);
if (!is_file($path)) {
    http_response_code(404);
    exit('Photo not found.');
}
session_write_close();

header('Content-Type: image/jpeg');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store'); // customer photos must not linger on the phone
readfile($path);
