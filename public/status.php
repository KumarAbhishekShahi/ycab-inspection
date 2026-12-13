<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/app/lib/auth.php';
require APP_ROOT . '/app/inspections.php';
require APP_ROOT . '/app/views/layout.php';

// F07: current stage, change it, history.
$user = require_login();
$idParam = input($_GET, 'id');
$row = require_inspection_access(ctype_digit($idParam) ? (int) $idParam : 0, $user);
$id = (int) $row['id'];
$self = '/status.php?id=' . $id;

$values = ['to' => '', 'date' => '', 'reason' => '', 'note' => ''];
$error = null;
if (is_post()) {
    csrf_check();
    foreach (array_keys($values) as $name) {
        $values[$name] = str_replace("\r\n", "\n", input($_POST, $name));
    }
    if ($user['role'] === 'engineer' && !in_array($values['to'], STAGE_ENGINEER, true)) {
        forbid();
    }
    $error = stage_change($id, $user, input($_POST, 'from'), $values);
    if ($error === null) {
        $_SESSION['flash'] = ['text' => 'Stage saved.'];
        redirect($self);
    }
    $row = require_inspection_access($id, $user);
}

$targets = stage_targets($row, $user['role']);
$history = stage_history($id);
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$title = 'Stage ' . ($row['code'] ?: '#' . $id);
$day = fn (string $date): string => date('j M Y', strtotime($date));

layout_header($title, $user);
?>
<h1><?= e($title) ?> <span class="status-chip s-<?= e($row['status']) ?>"><?= e(option_label('status', $row['status'])) ?></span></h1>
<p><?= e($row['client_name'] ?: 'Not captured') ?></p>
<?php if ($flash): ?><div class="alert notice" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>

<?php if ($targets): ?>
  <form class="card" method="post" action="<?= e($self) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="from" value="<?= e($row['status']) ?>">
    <label for="to">New stage</label>
    <select id="to" name="to" required>
      <option value="">Select…</option>
      <?php foreach ($targets as $code): ?>
        <option value="<?= e($code) ?>" <?= $values['to'] === $code ? 'selected' : '' ?>><?= e(option_label('status', $code) . (stage_is_back($row['status'], $code) ? ' (move back)' : '')) ?></option>
      <?php endforeach; ?>
    </select>
    <label for="date">Date <span class="muted">(for Visit Scheduled and Install Scheduled)</span></label>
    <input type="date" id="date" name="date" value="<?= e($values['date']) ?>">
    <?php if (in_array('closed', $targets, true)): ?>
      <label for="reason">Reason <span class="muted">(for Closed)</span></label>
      <select id="reason" name="reason">
        <option value="">Select…</option>
        <?php foreach (options('stage_close_reason') as $code => $label): ?>
          <option value="<?= e($code) ?>" <?= $values['reason'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    <?php endif; ?>
    <label for="note">Note <span class="muted">(<?= $user['role'] === 'admin' ? 'needed to move back' : 'optional' ?>)</span></label>
    <textarea id="note" name="note" rows="2" maxlength="255"><?= e($values['note']) ?></textarea>
    <div class="actions"><button>Save stage</button></div>
  </form>
<?php endif; ?>
<?php if ((int) $row['pdf_version'] === 0 && $row['status'] !== 'closed'): ?>
  <p class="muted">Quoted and later stages are offered after the report is generated.</p>
<?php endif; ?>

<h2>History</h2>
<ul class="timeline">
  <?php foreach ($history as $item): ?>
    <li class="s-<?= e($item['to_status']) ?>">
      <strong><?= e($item['from_status'] === null ? 'Created as ' . option_label('status', $item['to_status'])
          : option_label('status', $item['from_status']) . ' → ' . option_label('status', $item['to_status'])) ?></strong>
      <?php if ($item['event_date'] !== null): ?><div>For <?= e($day($item['event_date'])) ?></div><?php endif; ?>
      <?php if ($item['reason'] !== null): ?><div>Reason: <?= e(option_label('stage_close_reason', $item['reason'])) ?></div><?php endif; ?>
      <?php if ($item['note'] !== null): ?><div><?= e($item['note']) ?></div><?php endif; ?>
      <div class="muted"><?= e(fmt_datetime($item['at'])) ?> · <?= e($item['name'] ?: 'Not captured') ?></div>
    </li>
  <?php endforeach; ?>
</ul>

<p class="actions">
  <a class="button secondary" href="/inspection.php?id=<?= e($id) ?>">Open inspection</a>
  <a class="button secondary" href="/index.php">Back to list</a>
</p>
<?php
layout_footer();
