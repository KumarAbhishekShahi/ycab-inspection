<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';
require APP_ROOT . '/app/lib/auth.php';
require APP_ROOT . '/app/lib/http.php';
require APP_ROOT . '/app/inspections.php';
require APP_ROOT . '/app/lib/images.php';
require APP_ROOT . '/app/prechecks.php';

// F08: photo upload/remove while the public form is open. No login; tied to the form's session key.
if (!is_post()) {
    json_reply(['error' => 'Method not allowed.'], 405);
}
csrf_check();
$key = input($_POST, 'form');
$slot = input($_POST, 'slot');
if (!isset($_SESSION['pc'][$key]) || $_SESSION['pc'][$key]['done']) {
    json_reply(['error' => 'This page has timed out. Please reload it.'], 409);
}
if (!isset(options('pc_photo_slot')[$slot])) {
    json_reply(['error' => 'Unknown photo.'], 422);
}
$old = $_SESSION['pc'][$key]['photos'][$slot] ?? null;

if (input($_POST, 'action') === 'remove') {
    if ($old !== null) {
        @unlink(photo_full_path($old['file_path']));
        unset($_SESSION['pc'][$key]['photos'][$slot]);
    }
    json_reply(['ok' => true]);
}

$file = $_FILES['photo'] ?? null;
$maxMb = (int) config('max_upload_mb', 8);
$code = is_array($file) && is_int($file['error']) ? $file['error'] : UPLOAD_ERR_NO_FILE;
if ($code === UPLOAD_ERR_INI_SIZE || ($code === UPLOAD_ERR_OK && $file['size'] > $maxMb * 1024 * 1024)) {
    json_reply(['error' => "The photo is larger than $maxMb MB."], 413);
}
if ($code !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
    json_reply(['error' => 'The upload did not arrive. Please try again.'], 400);
}
if (!precheck_upload_allowed()) {
    json_reply(['error' => 'Too many photos for now. Please try again later.'], 429);
}
$stored = photo_store($file['tmp_name'], 'precheck-tmp');
if ($stored === null) {
    json_reply(['error' => 'This file is not a photo we can read.'], 422);
}
if ($old !== null) {
    @unlink(photo_full_path($old['file_path']));
}
$_SESSION['pc'][$key]['photos'][$slot] = $stored;
json_reply(['ok' => true], 201);
