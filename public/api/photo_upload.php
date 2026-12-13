<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';
require APP_ROOT . '/app/lib/auth.php';
require APP_ROOT . '/app/lib/http.php';
require APP_ROOT . '/app/inspections.php';
require APP_ROOT . '/app/lib/images.php';

// F04: action=upload (default) | update (caption, unit) | delete. One photo per request.
$user = api_user();
if (!is_post()) {
    json_reply(['error' => 'Method not allowed.'], 405);
}
csrf_check();
if (!in_array($user['role'], ['admin', 'engineer'], true)) {
    forbid();
}

$action = input($_POST, 'action') ?: 'upload';
$photo = null;
if ($action === 'upload') {
    $inspectionId = (int) input($_POST, 'inspection_id');
} else {
    $stmt = db()->prepare('SELECT id, inspection_id, file_path FROM photos WHERE id = ?');
    $stmt->execute([(int) input($_POST, 'id')]);
    $photo = $stmt->fetch() ?: null;
    if ($photo === null) {
        json_reply(['error' => 'This photo no longer exists.'], 404);
    }
    $inspectionId = (int) $photo['inspection_id'];
}
$row = require_inspection_access($inspectionId, $user);
if (!in_array($row['status'], STAGE_PRE_REPORT, true)) {
    json_reply(['error' => 'Photos can only be changed before the report is generated.'], 409);
}
session_write_close(); // image work must not hold up the user's other requests

if ($action === 'delete') {
    db()->prepare('DELETE FROM photos WHERE id = ?')->execute([$photo['id']]);
    @unlink(photo_full_path($photo['file_path']));
    audit('photo_delete', $user['id'], 'inspection', $inspectionId, 'photo ' . $photo['id']);
    json_reply(['ok' => true]);
}

$units = inspection_unit_count(['units' => (string) $row['units']]);
$unit = input($_POST, 'unit_no');
$unit = ctype_digit($unit) && (int) $unit <= $units ? (int) $unit : 0;

if ($action === 'update') {
    $caption = input($_POST, 'caption');
    if (mb_strlen($caption) > 150) {
        json_reply(['error' => 'Use up to 150 characters.'], 422);
    }
    db()->prepare('UPDATE photos SET caption = ?, unit_no = ? WHERE id = ?')
        ->execute([$caption === '' ? null : $caption, $unit, $photo['id']]);
    json_reply(['ok' => true]);
}
if ($action !== 'upload') {
    json_reply(['error' => 'Unknown action.'], 422);
}

$category = input($_POST, 'category');
if (!in_array($category, PHOTO_CATEGORIES, true)) {
    json_reply(['error' => 'Unknown photo category.'], 422);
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

$stored = photo_store($file['tmp_name'], $inspectionId);
if ($stored === null) {
    json_reply(['error' => 'This file is not a photo we can read.'], 422);
}

$saved = false;
try {
    db()->beginTransaction();
    // Locking the inspection row keeps parallel uploads within the limit.
    db()->prepare('SELECT id FROM inspections WHERE id = ? FOR UPDATE')->execute([$inspectionId]);
    $stmt = db()->prepare('SELECT COUNT(*) AS n, COALESCE(MAX(sort), 0) AS last FROM photos WHERE inspection_id = ? AND category = ?');
    $stmt->execute([$inspectionId, $category]);
    $have = $stmt->fetch();
    if ((int) $have['n'] < photo_limit()) {
        db()->prepare('INSERT INTO photos (inspection_id, category, unit_no, file_path, width, height, bytes, sort, uploaded_by)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$inspectionId, $category, $unit, $stored['file_path'], $stored['width'], $stored['height'],
                $stored['bytes'], (int) $have['last'] + 1, $user['id']]);
        $id = (int) db()->lastInsertId();
        db()->commit();
        $saved = true;
    } else {
        db()->rollBack();
    }
} finally {
    if (!$saved) {
        @unlink(photo_full_path($stored['file_path']));
    }
}
if (!$saved) {
    json_reply(['error' => 'Limit reached: ' . photo_limit() . ' photos in this category.'], 409);
}
audit('photo_upload', $user['id'], 'inspection', $inspectionId, "photo $id $category");
json_reply(['id' => $id], 201);
