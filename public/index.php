<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/app/lib/auth.php';
require APP_ROOT . '/app/views/layout.php';

$user = require_login();
$isEngineer = $user['role'] === 'engineer';
const PER_PAGE = 25;

$filters = [];
foreach (['q', 'status', 'engineer', 'from', 'to'] as $key) {
    $filters[$key] = input($_GET, $key);
}

$where = [];
$args = [];
if ($isEngineer) {
    $where[] = '(i.inspector_id = ? OR i.created_by = ?)';
    array_push($args, $user['id'], $user['id']);
}
if ($filters['q'] !== '') {
    $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
    $where[] = '(i.client_name LIKE ? OR i.contact_phone LIKE ? OR i.pin LIKE ? OR i.code LIKE ?)';
    array_push($args, $like, $like, $like, $like);
}
if (isset(options('status')[$filters['status']])) {
    $where[] = 'i.status = ?';
    $args[] = $filters['status'];
}
if (!$isEngineer && ctype_digit($filters['engineer'])) {
    $where[] = 'i.inspector_id = ?';
    $args[] = (int) $filters['engineer'];
}
foreach (['from' => ['>=', '00:00:00'], 'to' => ['<=', '23:59:59']] as $key => [$op, $time]) {
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters[$key])) {
        $where[] = "COALESCE(i.inspected_at, i.created_at) $op ?";
        $args[] = $filters[$key] . ' ' . $time;
    }
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$stmt = db()->prepare('SELECT COUNT(*) FROM inspections i' . $whereSql);
$stmt->execute($args);
$total = (int) $stmt->fetchColumn();
$pages = max(1, (int) ceil($total / PER_PAGE));
$page = min($pages, max(1, (int) input($_GET, 'page')));

$stmt = db()->prepare(
    'SELECT i.id, i.code, i.status, i.client_name, i.contact_phone, i.pin, i.inspected_at, u.name AS engineer,
            (SELECT h.event_date FROM status_history h WHERE h.inspection_id = i.id AND h.to_status = i.status ORDER BY h.id DESC LIMIT 1) AS stage_date
       FROM inspections i LEFT JOIN users u ON u.id = i.inspector_id' . $whereSql .
    ' ORDER BY i.created_at DESC, i.id DESC LIMIT ' . PER_PAGE . ' OFFSET ' . (($page - 1) * PER_PAGE)
);
$stmt->execute($args);
$rows = $stmt->fetchAll();

$engineers = $isEngineer ? [] : db()->query("SELECT id, name FROM users WHERE role = 'engineer' OR id IN (SELECT inspector_id FROM inspections) ORDER BY name")->fetchAll();

$pageUrl = fn (int $p): string => '/index.php?' . http_build_query(array_filter($filters, 'strlen') + ['page' => $p]);

// Counters over everything this user may see, whatever is filtered.
$stmt = db()->prepare("SELECT COALESCE(SUM(DATE(COALESCE(inspected_at, created_at)) = CURDATE()), 0) AS today,
        COALESCE(SUM(status = 'draft'), 0) AS drafts, COALESCE(SUM(status = 'submitted'), 0) AS awaiting
    FROM inspections" . ($isEngineer ? ' WHERE inspector_id = ? OR created_by = ?' : ''));
$stmt->execute($isEngineer ? [$user['id'], $user['id']] : []);
$counts = $stmt->fetch();
$today = date('Y-m-d');

layout_header('Inspections', $user);
?>
<h1>Inspections</h1>
<?php if ($user['role'] !== 'office'): ?><p><a class="button" href="/inspection.php"><?= icon('plus') ?>New inspection</a></p><?php endif; ?>
<div class="stats">
  <a class="stat" href="/index.php?from=<?= e($today) ?>&amp;to=<?= e($today) ?>"><b><?= e($counts['today']) ?></b>Today</a>
  <a class="stat s-draft" href="/index.php?status=draft"><b><?= e($counts['drafts']) ?></b>Drafts</a>
  <a class="stat s-submitted" href="/index.php?status=submitted"><b><?= e($counts['awaiting']) ?></b>Awaiting quote</a>
</div>
<form class="card" method="get" action="/index.php">
  <label for="q">Search client, phone, PIN or code</label>
  <input type="search" id="q" name="q" value="<?= e($filters['q']) ?>" data-filter>
  <div class="muted">Typing filters this page. Search looks through all inspections.</div>
  <label for="status">Status</label>
  <select id="status" name="status">
    <option value="">All</option>
    <?php foreach (options('status') as $code => $label): ?>
      <option value="<?= e($code) ?>" <?= $filters['status'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <?php if (!$isEngineer): ?>
    <label for="engineer">Engineer</label>
    <select id="engineer" name="engineer">
      <option value="">All</option>
      <?php foreach ($engineers as $eng): ?>
        <option value="<?= e($eng['id']) ?>" <?= $filters['engineer'] === (string) $eng['id'] ? 'selected' : '' ?>><?= e($eng['name']) ?></option>
      <?php endforeach; ?>
    </select>
  <?php endif; ?>
  <label for="from">From date</label>
  <input type="date" id="from" name="from" value="<?= e($filters['from']) ?>">
  <label for="to">To date</label>
  <input type="date" id="to" name="to" value="<?= e($filters['to']) ?>">
  <div class="actions">
    <button><?= icon('search') ?>Search</button>
    <a class="button secondary" href="/index.php">Clear</a>
  </div>
</form>

<p class="muted"><?= e($total) ?> found</p>
<?php foreach ($rows as $row): ?>
  <div class="card record s-<?= e($row['status']) ?>" data-row>
    <a class="title-link" href="/inspection.php?id=<?= e($row['id']) ?>"><?= e($row['client_name'] ?: 'Not captured') ?></a>
    <div>
      <span class="status-chip"><?= e(option_label('status', $row['status'])) ?></span>
      <?php if ($row['stage_date'] !== null): ?><span><?= e(date('j M Y', strtotime($row['stage_date']))) ?></span><?php endif; ?>
      <a class="title-link" href="/status.php?id=<?= e($row['id']) ?>">Stage &amp; history</a>
    </div>
    <div class="muted">
      <?= e($row['code'] ?: '#' . $row['id']) ?> · <?= e($row['contact_phone'] ?: 'No phone') ?> · PIN <?= e($row['pin'] ?: 'Not captured') ?><br>
      <?= e(fmt_datetime($row['inspected_at'])) ?> · <?= e($row['engineer'] ?: 'No engineer') ?>
    </div>
  </div>
<?php endforeach; ?>
<?php if (!$rows): ?><div class="card empty"><?= icon('search') ?><p>No inspections found.</p></div><?php endif; ?>

<?php if ($pages > 1): ?>
  <nav class="actions">
    <?php if ($page > 1): ?><a class="button secondary" href="<?= e($pageUrl($page - 1)) ?>">Previous</a><?php endif; ?>
    <span class="muted">Page <?= e($page) ?> of <?= e($pages) ?></span>
    <?php if ($page < $pages): ?><a class="button secondary" href="<?= e($pageUrl($page + 1)) ?>">Next</a><?php endif; ?>
  </nav>
<?php endif; ?>
<?php
layout_footer();
