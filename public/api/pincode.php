<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';
require APP_ROOT . '/app/lib/auth.php';
require APP_ROOT . '/app/lib/http.php';

// F02: PIN -> "District, State" (India Post open API).
$user = api_user();
$pin = input($_GET, 'pin');
if (!preg_match('/^[1-9]\d{5}$/D', $pin)) {
    json_reply(['error' => 'pin'], 422);
}
if (!rate_limit('pincode-user-' . $user['id'])) {
    json_reply(['error' => 'too_fast'], 429);
}
session_write_close();

$data = http_get_json('https://api.postalpincode.in/pincode/' . $pin);
$office = $data[0]['PostOffice'][0] ?? null;
if (!is_array($office)) {
    json_reply(['error' => 'unavailable'], 502);
}
json_reply(['place' => implode(', ', array_filter([(string) ($office['District'] ?? ''), (string) ($office['State'] ?? '')], 'strlen'))]);
