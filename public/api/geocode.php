<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';
require APP_ROOT . '/app/lib/auth.php';
require APP_ROOT . '/app/lib/http.php';

// F02: coordinates -> address + PIN. POST keeps the coordinates out of access logs.
$user = api_user();
if (!is_post()) {
    json_reply(['error' => 'method'], 405);
}
csrf_check();

$lat = input($_POST, 'lat');
$lng = input($_POST, 'lng');
if (!is_numeric($lat) || !is_numeric($lng) || abs((float) $lat) > 90 || abs((float) $lng) > 180) {
    json_reply(['error' => 'coordinates'], 422);
}
if (!rate_limit('geocode-user-' . $user['id'])) {
    json_reply(['error' => 'too_fast'], 429);
}
session_write_close(); // do not hold up the user's other requests while the provider answers

$point = sprintf('%.6F,%.6F', (float) $lat, (float) $lng);
$address = '';
$pin = '';
$place = [];

if (config('geocoder.provider', 'nominatim') === 'google') {
    $data = http_get_json('https://maps.googleapis.com/maps/api/geocode/json?' . http_build_query([
        'latlng' => $point, 'language' => 'en', 'key' => (string) config('geocoder.google_key', ''),
    ]));
    $result = $data['results'][0] ?? [];
    $address = (string) ($result['formatted_address'] ?? '');
    $parts = [];
    foreach ($result['address_components'] ?? [] as $component) {
        foreach ($component['types'] ?? [] as $type) {
            $parts[$type] = (string) $component['long_name'];
        }
    }
    $pin = $parts['postal_code'] ?? '';
    $place = [$parts['locality'] ?? $parts['administrative_area_level_3'] ?? '', $parts['administrative_area_level_1'] ?? ''];
} else {
    rate_limit('nominatim', true); // usage policy: at most 1 request per second for the whole app
    [$y, $x] = explode(',', $point);
    $data = http_get_json('https://nominatim.openstreetmap.org/reverse?' . http_build_query([
        'format' => 'jsonv2', 'lat' => $y, 'lon' => $x, 'zoom' => 18, 'addressdetails' => 1, 'accept-language' => 'en',
    ]));
    $parts = $data['address'] ?? [];
    $address = (string) ($data['display_name'] ?? '');
    $pin = (string) ($parts['postcode'] ?? '');
    $place = [$parts['city'] ?? $parts['state_district'] ?? $parts['county'] ?? '', $parts['state'] ?? ''];
}

if ($address === '') {
    json_reply(['error' => 'unavailable'], 502);
}
$pin = (string) preg_replace('/\s+/', '', $pin);
json_reply([
    'address' => mb_substr($address, 0, 500),
    'pin'     => preg_match('/^[1-9]\d{5}$/D', $pin) ? $pin : '',
    'place'   => implode(', ', array_filter($place, 'strlen')),
]);
