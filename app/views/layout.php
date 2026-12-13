<?php
declare(strict_types=1);

/** URL of a file under public/assets, changing when the file does. */
function asset(string $file): string
{
    return "/assets/$file?v=" . filemtime(APP_ROOT . "/public/assets/$file");
}

/** Decorative icon from the sprite; always pair it with text. */
function icon(string $name): string
{
    return '<svg class="icon" aria-hidden="true"><use href="' . e(asset('icons.svg') . '#' . $name) . '"/></svg>';
}

function layout_header(string $title, ?array $user = null): void
{
    ?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($title) ?> · YCAB Inspection</title>
  <?php foreach (['css/tokens.css', 'css/base.css', 'css/components.css'] as $file): ?>
  <link rel="stylesheet" href="<?= e(asset($file)) ?>">
  <?php endforeach; ?>
  <script src="<?= e(asset('js/ui.js')) ?>" defer></script>
</head>
<body<?= $user !== null ? ' class="has-nav"' : '' ?>>
<?php if ($user !== null): ?>
  <header class="topbar">
    <strong>YOGa Clean Air · Y-CAB</strong>
    <span class="muted"><?= e($user['name']) ?> (<?= e(option_label('roles', $user['role'])) ?>)</span>
    <form method="post" action="/logout.php"><?= csrf_field() ?><button class="ghost">Log out</button></form>
  </header>
  <nav class="sidenav" aria-label="Main">
    <?php $new = in_array($user['role'], ['admin', 'office'], true)
        ? (int) db()->query("SELECT COUNT(*) FROM prechecks WHERE status = 'new'")->fetchColumn() : 0; ?>
    <?php $links = ['/index.php' => ['list', 'Inspections', ['index.php', 'inspection.php', 'preview.php', 'status.php']],
        '/prechecks.php' => ['inbox', 'Pre-checks', ['prechecks.php', 'precheck.php']]];
    if ($user['role'] === 'admin') {
        $links['/admin/users.php'] = ['users', 'Users', ['users.php']];
    }
    foreach ($links as $url => [$symbol, $text, $pages]): ?>
      <a href="<?= e($url) ?>"<?= in_array(basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')), $pages, true) ? ' aria-current="page"' : '' ?>>
        <?= icon($symbol) ?><span><?= e($text) ?><?php if ($url === '/prechecks.php' && $new > 0): ?><span class="badge" aria-label="<?= e($new) ?> new"><?= e($new) ?></span><?php endif; ?></span></a>
    <?php endforeach; ?>
  </nav>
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
