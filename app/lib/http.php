<?php
declare(strict_types=1);

/* F02: outbound JSON requests, JSON replies for public/api, and rate limiting. Needs auth.php. */

function json_reply(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/** The logged-in user; API callers get 401 instead of a redirect. */
function api_user(): array
{
    return current_user() ?? json_reply(['error' => 'login'], 401);
}

/**
 * Allows one call per second for $key. A call that comes too soon is refused,
 * or delayed until its turn when $wait is true.
 */
function rate_limit(string $key, bool $wait = false): bool
{
    $dir = rtrim((string) config('storage_path', APP_ROOT . '/storage'), '/') . '/ratelimit';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $file = @fopen($dir . '/' . $key, 'c+');
    if (!$file || !flock($file, LOCK_EX)) {
        error_log("rate_limit: cannot lock $dir/$key");
        return false;
    }
    $gap = 1.0 - (microtime(true) - (float) stream_get_contents($file));
    if ($gap > 0 && !$wait) {
        fclose($file);
        return false;
    }
    if ($gap > 0) {
        usleep((int) (min($gap, 1.0) * 1_000_000));
    }
    ftruncate($file, 0);
    rewind($file);
    fwrite($file, sprintf('%.6F', microtime(true)));
    fclose($file); // also releases the lock
    return true;
}

/** Decoded JSON from an HTTPS GET, or null on any failure. */
function http_get_json(string $url): ?array
{
    // The URL can hold coordinates or an API key, so only the host is ever logged.
    $host = (string) parse_url($url, PHP_URL_HOST);
    if (!function_exists('curl_init')) {
        error_log('http_get_json: the PHP curl extension is missing');
        return null;
    }
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT        => 6,
        CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
        CURLOPT_USERAGENT      => (string) config('geocoder.user_agent', 'InspectionApp/1.0'),
    ]);
    $body   = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $data   = is_string($body) && $status === 200 ? json_decode($body, true) : null;
    if (!is_array($data)) {
        error_log("http_get_json: $host failed (HTTP $status, curl " . curl_errno($curl) . ')');
        return null;
    }
    return $data;
}
