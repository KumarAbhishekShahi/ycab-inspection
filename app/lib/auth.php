<?php
declare(strict_types=1);

require_once __DIR__ . '/audit.php';

const LOGIN_MAX_FAILURES = 5;
const LOGIN_LOCK_SECONDS = 900;

/** Request value as a string ('' when missing or sent as an array). */
function input(array $source, string $key): string
{
    return isset($source[$key]) && is_string($source[$key]) ? trim($source[$key]) : '';
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

/** Changes whenever the password changes, which ends the user's other sessions. */
function session_stamp(string $passwordHash): string
{
    return hash('sha256', $passwordHash);
}

/** Locked when the last 5 failures fell within 15 min and the newest is under 15 min old. */
function login_locked(string $username): bool
{
    $stmt = db()->prepare(
        'SELECT COUNT(*) AS n, TIMESTAMPDIFF(SECOND, MIN(at), MAX(at)) AS span, TIMESTAMPDIFF(SECOND, MAX(at), NOW()) AS age
           FROM (SELECT at FROM login_attempts WHERE username = ? ORDER BY at DESC, id DESC LIMIT ' . LOGIN_MAX_FAILURES . ') AS recent'
    );
    $stmt->execute([$username]);
    $row = $stmt->fetch();

    return (int) $row['n'] >= LOGIN_MAX_FAILURES
        && (int) $row['span'] <= LOGIN_LOCK_SECONDS
        && (int) $row['age'] < LOGIN_LOCK_SECONDS;
}

/** Returns null on success, otherwise the message to show. */
function attempt_login(string $username, string $password): ?string
{
    $username = mb_substr(mb_strtolower(trim($username)), 0, 150);
    $invalid  = 'Wrong email or password.';
    $locked   = 'Too many failed attempts. Try again in 15 minutes.';

    // One attempt at a time per username, so parallel requests cannot slip past the lockout.
    $lock = 'ycab_login_' . md5($username);
    $got  = db()->prepare('SELECT GET_LOCK(?, 5)');
    $got->execute([$lock]);
    if ((int) $got->fetchColumn() !== 1) {
        return $locked;
    }

    try {
        if (login_locked($username)) {
            audit('login_locked', null, 'user', null, $username);
            return $locked;
        }

        $stmt = db()->prepare('SELECT id, password_hash, active FROM users WHERE email = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch() ?: null;

        // Verify against a dummy hash for unknown emails so response time does not reveal them.
        $hash = $user['password_hash'] ?? '$2y$10$usesomesillystringforsalt$';
        $ok   = password_verify($password, $hash) && $user !== null && (int) $user['active'] === 1;

        if (!$ok) {
            db()->prepare('INSERT INTO login_attempts (username, ip) VALUES (?, ?)')
                ->execute([$username, $_SERVER['REMOTE_ADDR'] ?? null]);
            $userId = $user ? (int) $user['id'] : null;
            audit('login_failed', $userId, 'user', $userId, $username);
            return login_locked($username) ? $locked : $invalid;
        }

        db()->prepare('DELETE FROM login_attempts WHERE username = ?')->execute([$username]);
        session_regenerate_id(true);
        $_SESSION = ['uid' => (int) $user['id'], 'stamp' => session_stamp($user['password_hash'])];
        audit('login', (int) $user['id'], 'user', (int) $user['id']);
        return null;
    } finally {
        db()->prepare('SELECT RELEASE_LOCK(?)')->execute([$lock]);
    }
}

function end_session(): void
{
    $_SESSION = [];
    $p = session_get_cookie_params();
    unset($p['lifetime']);
    setcookie((string) session_name(), '', ['expires' => 1] + $p);
    session_destroy();
}

/** The logged-in, still-active user, or null. */
function current_user(): ?array
{
    if (empty($_SESSION['uid'])) {
        return null;
    }
    $stmt = db()->prepare('SELECT id, name, email, role, password_hash FROM users WHERE id = ? AND active = 1');
    $stmt->execute([$_SESSION['uid']]);
    $user = $stmt->fetch();
    if (!$user || !hash_equals(session_stamp($user['password_hash']), (string) ($_SESSION['stamp'] ?? ''))) {
        end_session();
        return null;
    }
    unset($user['password_hash']);
    $user['id'] = (int) $user['id'];
    return $user;
}

function require_login(): array
{
    return current_user() ?? redirect('/login.php');
}

function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        forbid();
    }
    return $user;
}

function forbid(): never
{
    http_response_code(403);
    exit('You do not have access to this page.');
}

/**
 * Call on every page that takes an inspection id. Returns the row; 403 if an engineer
 * is neither its inspector nor its creator (also for ids that do not exist).
 */
function require_inspection_access(int $id, array $user): array
{
    $stmt = db()->prepare('SELECT * FROM inspections WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($user['role'] === 'engineer'
        && (!$row || ((int) $row['inspector_id'] !== $user['id'] && (int) $row['created_by'] !== $user['id']))) {
        forbid();
    }
    if (!$row) {
        http_response_code(404);
        exit('Inspection not found.');
    }
    return $row;
}
