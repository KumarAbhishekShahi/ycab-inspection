<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/app/lib/auth.php';
require APP_ROOT . '/app/inspections.php';
require APP_ROOT . '/app/lib/images.php';
require APP_ROOT . '/app/prechecks.php';
require APP_ROOT . '/app/views/layout.php';

// F08: staff list of pre-checks and "create personal link".
$user = require_login();
$isStaff = in_array($user['role'], PC_STAFF, true);
const PER_PAGE = 25;

$link = ['name' => '', 'mobile' => ''];
$error = '';
if (is_post()) {
    csrf_check();
    if (!$isStaff) {
        forbid();
    }
    $link = ['name' => input($_POST, 'name'), 'mobile' => normalise_phone(input($_POST, 'mobile'))];
    if (mb_strlen($link['name']) < 2 || mb_strlen($link['name']) > 120 || !preg_match('/^[6-9]\d{9}$/D', $link['mobile'])) {
        $error = 'Enter a name and a 10-digit Indian mobile number.';
    } else {
        $url = precheck_link_create($link['name'], $link['mobile'], $user['id']);
        $_SESSION['pc_link'] = ['url' => $url, 'mobile' => $link['mobile']];
        redirect('/prechecks.php');
    }
}
$created = $_SESSION['pc_link'] ?? null;
$flash = $_SESSION['pc_flash'] ?? null;
unset($_SESSION['pc_link'], $_SESSION['pc_flash']);

$filters = ['decision' => input($_GET, 'decision'), 'status' => input($_GET, 'status')];
$where = [];
$args = [];
if (!$isStaff) {
    $where[] = 'i.inspector_id = ?';
    $args[] = $user['id'];
}
if (isset(options('pc_decision')[$filters['decision']])) {
    $where[] = 'COALESCE(p.decision, p.suggested_decision) = ?';
    $args[] = $filters['decision'];
}
if (isset(options('pc_status')[$filters['status']])) {
    $where[] = 'p.status = ?';
    $args[] = $filters['status'];
}
$from = ' FROM prechecks p LEFT JOIN inspections i ON i.id = p.inspection_id' . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
$stmt = db()->prepare('SELECT COUNT(*)' . $from);
$stmt->execute($args);
$total = (int) $stmt->fetchColumn();
$pages = max(1, (int) ceil($total / PER_PAGE));
$page = min($pages, max(1, (int) input($_GET, 'page')));
$stmt = db()->prepare('SELECT p.id, p.code, p.status, p.name, p.mobile, p.pin, p.created_at, p.decision, p.suggested_decision'
    . $from . ' ORDER BY p.created_at DESC, p.id DESC LIMIT ' . PER_PAGE . ' OFFSET ' . (($page - 1) * PER_PAGE));
$stmt->execute($args);
$rows = $stmt->fetchAll();
$pageUrl = fn (int $p): string => '/prechecks.php?' . http_build_query(array_filter($filters, 'strlen') + ['page' => $p]);

layout_header('Pre-checks', $user);
?>
<h1>Pre-checks</h1>
<?php if ($flash): ?><div class="alert notice" role="status"><?= e($flash) ?></div><?php endif; ?>
<?php if ($created !== null): ?>
  <div class="alert notice" role="status">
    Personal link created. Copy or send it now; it is not shown again. It works once, for <?= e((int) config('share_link_days', 14)) ?> days.
    <p><code><?= e($created['url']) ?></code></p>
    <a class="button" href="https://wa.me/91<?= e($created['mobile']) ?>?text=<?= e(rawurlencode('Please answer a few quick questions about your site: ' . $created['url'])) ?>">Send on WhatsApp</a>
  </div>
<?php endif; ?>
<?php if ($isStaff): ?>
  <details class="card" <?= $error !== '' ? 'open' : '' ?>>
    <summary>Create pre-check link</summary>
    <?php if ($error !== ''): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="/prechecks.php">
      <?= csrf_field() ?>
      <label for="name">Name</label>
      <input id="name" name="name" maxlength="120" value="<?= e($link['name']) ?>">
      <label for="mobile">Mobile</label>
      <input id="mobile" name="mobile" type="tel" maxlength="16" value="<?= e($link['mobile']) ?>">
      <div class="actions"><button>Create link</button></div>
    </form>
    <p class="muted">General link for anyone: <?= e(rtrim((string) config('base_url'), '/')) ?>/check</p>
  </details>
<?php endif; ?>
<form class="card" method="get" action="/prechecks.php">
  <?php foreach (['decision' => ['Decision', 'pc_decision'], 'status' => ['Status', 'pc_status']] as $name => [$label, $group]): ?>
    <label for="<?= e($name) ?>"><?= e($label) ?></label>
    <select id="<?= e($name) ?>" name="<?= e($name) ?>">
      <option value="">All</option>
      <?php foreach (options($group) as $code => $text): ?>
        <option value="<?= e($code) ?>" <?= $filters[$name] === $code ? 'selected' : '' ?>><?= e($text) ?></option>
      <?php endforeach; ?>
    </select>
  <?php endforeach; ?>
  <div class="actions"><button>Filter</button><a class="button secondary" href="/prechecks.php">Clear</a></div>
</form>

<p class="muted"><?= e($total) ?> found</p>
<?php foreach ($rows as $row): ?>
  <div class="card">
    <a class="title-link" href="/precheck.php?id=<?= e($row['id']) ?>"><?= e($row['name']) ?></a>
    <div><?= e(option_label('pc_status', $row['status'])) ?> ·
      <?= e($row['decision'] !== null ? option_label('pc_decision', $row['decision']) : 'Suggested: ' . option_label('pc_decision', $row['suggested_decision'])) ?></div>
    <div class="muted"><?= e($row['code']) ?> · <?= e($row['mobile']) ?> · PIN <?= e($row['pin']) ?> · <?= e(fmt_datetime($row['created_at'])) ?></div>
  </div>
<?php endforeach; ?>
<?php if (!$rows): ?><div class="card">No pre-checks found.</div><?php endif; ?>
<?php if ($pages > 1): ?>
  <nav class="actions">
    <?php if ($page > 1): ?><a class="button secondary" href="<?= e($pageUrl($page - 1)) ?>">Previous</a><?php endif; ?>
    <span class="muted">Page <?= e($page) ?> of <?= e($pages) ?></span>
    <?php if ($page < $pages): ?><a class="button secondary" href="<?= e($pageUrl($page + 1)) ?>">Next</a><?php endif; ?>
  </nav>
<?php endif; ?>
<?php
layout_footer();
