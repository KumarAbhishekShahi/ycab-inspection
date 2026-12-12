<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/app/lib/auth.php';

if (is_post()) {
    csrf_check();
    $user = current_user();
    if ($user !== null) {
        audit('logout', $user['id'], 'user', $user['id']);
        end_session();
    }
}
redirect('/login.php');
