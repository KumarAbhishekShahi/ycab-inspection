<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';
require APP_ROOT . '/app/lib/auth.php';
require APP_ROOT . '/app/lib/http.php';
require APP_ROOT . '/app/inspections.php';
require APP_ROOT . '/app/lib/images.php';
require APP_ROOT . '/app/prechecks.php';

// F18: inline check of a photo just uploaded to the open public form. No login; tied to its session key.
if (!is_post()) {
    json_reply(['error' => 'Method not allowed.'], 405);
}
csrf_check();
$key = input($_POST, 'form');
$form = $_SESSION['pc'][$key] ?? null;
$slot = input($_POST, 'slot');
$parts = precheck_photo_key($slot);
$photo = $form === null || $form['done'] || $parts === null ? null : ($form['photos'][$slot] ?? null);
if ($photo === null) {
    json_reply(['error' => 'Unknown photo.'], 404);
}
session_write_close(); // other uploads must not wait for the provider

$provider = ai_provider();
if ($provider === null) {
    json_reply(['status' => 'off']);
}
$values = precheck_from_post($_POST);
$job = ai_job($photo['file_path'], ai_context($parts[0], $values['room_list'][$parts[1]] ?? [], $values['outside_near']));
// A photo already checked is never sent again from here, so the caps cannot be drained by repeating.
if ($job['status'] === 'queued' && (int) $job['attempts'] === 0) {
    ai_run($job, $provider, max(1, (int) config('ai.inline_timeout', 8)), true);
}
$result = ai_results([ai_file_key($photo['file_path'])])[ai_file_key($photo['file_path'])] ?? ['verdict' => 'pending'];
$issues = json_decode((string) ($result['issues'] ?? ''), true) ?: [];
$tip = (string) ($result['client_tip'] ?? '');
if ($tip === '' && $result['verdict'] === 'retake') {
    $tip = options('ai_issue')[$issues[0] ?? 'wrong_subject'];
}
json_reply(['status' => $result['verdict'], 'tip' => $tip]);
