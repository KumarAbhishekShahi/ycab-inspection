<?php
declare(strict_types=1);

/** Escape for HTML output. Use on EVERY echoed value. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Call at the top of every POST handler. */
function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Session expired. Please go back, refresh the page and try again.');
    }
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/** Dropdown/material definitions from app/options.php (cached). */
function options(?string $group = null): array
{
    static $opts = null;
    $opts ??= require APP_ROOT . '/app/options.php';
    return $group === null ? $opts : ($opts[$group] ?? []);
}

/** Label for a stored code, or "Not captured". */
function option_label(string $group, ?string $code): string
{
    if ($code === null || $code === '') {
        return 'Not captured';
    }
    $item = options($group)[$code] ?? $code;
    return is_array($item) ? (string) $item['label'] : (string) $item;
}

/** Report date format: "23 Nov 2026, 12:48 pm". */
function fmt_datetime(?string $dt): string
{
    return $dt ? date('j M Y, h:i a', strtotime($dt)) : 'Not captured';
}
