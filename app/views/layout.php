<?php
declare(strict_types=1);

function layout_header(string $title, ?array $user = null): void
{
    ?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($title) ?> · YCAB Inspection</title>
  <link rel="stylesheet" href="/assets/app.css?v=<?= e(filemtime(APP_ROOT . '/public/assets/app.css')) ?>">
</head>
<body>
<?php if ($user !== null): ?>
  <header>
    <strong>YOGa Clean Air · Y-CAB</strong>
    <a href="/index.php">Inspections</a>
    <?php if ($user['role'] === 'admin'): ?><a href="/admin/users.php">Users</a><?php endif; ?>
    <span class="muted"><?= e($user['name']) ?> (<?= e(option_label('roles', $user['role'])) ?>)</span>
    <form method="post" action="/logout.php"><?= csrf_field() ?><button class="secondary">Log out</button></form>
  </header>
<?php endif; ?>
<main>
<?php
}

function layout_footer(): void
{
    ?></main>
</body>
</html>
<?php
}
