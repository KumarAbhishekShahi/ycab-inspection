<?php
declare(strict_types=1);
// Create a staff user with a random password (printed once).
// php scripts/create_user.php --name="Sushil Kumar" --email=sushil@yogacleanair.com --phone=9999999999 --role=engineer

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../app/bootstrap.php';

$o = getopt('', ['name:', 'email:', 'phone::', 'role::']);
$name  = trim((string) ($o['name'] ?? ''));
$email = strtolower(trim((string) ($o['email'] ?? '')));
$phone = preg_replace('/\D/', '', (string) ($o['phone'] ?? ''));
$role  = (string) ($o['role'] ?? 'engineer');

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !isset(options('roles')[$role])) {
    fwrite(STDERR, "Usage: php scripts/create_user.php --name=\"Name\" --email=a@b.com [--phone=9xxxxxxxxx] [--role=admin|engineer|office]\n");
    exit(1);
}
$phone = strlen($phone) > 10 ? substr($phone, -10) : $phone;

$password = rtrim(strtr(base64_encode(random_bytes(12)), '+/', '-_'), '=');
db()->prepare('INSERT INTO users (name, email, phone, role, password_hash) VALUES (?, ?, ?, ?, ?)')
    ->execute([$name, $email, $phone ?: null, $role, password_hash($password, PASSWORD_DEFAULT)]);

echo "Created $role '$name' <$email>\nTemporary password: $password\n(Shown once. Share privately; change after first login.)\n";
