<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/app/lib/auth.php';
require APP_ROOT . '/app/inspections.php';
require APP_ROOT . '/app/lib/images.php';
require APP_ROOT . '/app/prechecks.php';
require APP_ROOT . '/app/views/layout.php';

// F08: one pre-check for staff. ?photo=<id> is the only way to read a pre-check photo.
if (isset($_GET['photo'])) {
    $user = current_user() ?? forbid();
    $photoId = input($_GET, 'photo');
    $stmt = db()->prepare('SELECT precheck_id, file_path FROM precheck_photos WHERE id = ?');
    $stmt->execute([ctype_digit($photoId) ? (int) $photoId : 0]);
    $photo = $stmt->fetch();
    precheck_require_access($photo ? (int) $photo['precheck_id'] : 0, $user);
    $path = photo_full_path($photo['file_path']);
    if (!is_file($path)) {
        http_response_code(404);
        exit('Photo not found.');
    }
    session_write_close();
    header('Content-Type: image/jpeg');
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    readfile($path);
    exit;
}

$user = require_login();
$idParam = input($_GET, 'id');
$row = precheck_require_access(ctype_digit($idParam) ? (int) $idParam : 0, $user);
$id = (int) $row['id'];
$isStaff = in_array($user['role'], PC_STAFF, true);
$engineers = $isStaff ? db()->query("SELECT id, name FROM users WHERE role = 'engineer' AND active = 1 ORDER BY name")->fetchAll() : [];

$error = '';
if (is_post()) {
    csrf_check();
    $action = input($_POST, 'action');
    if (!$isStaff || ($action === 'delete' && $user['role'] !== 'admin')) {
        forbid();
    }
    $done = '';
    if ($action === 'decide') {
        $error = (string) precheck_decide($row, input($_POST, 'decision'), input($_POST, 'note'), $user['id']);
        $done = 'Decision saved.';
    } elseif ($action === 'convert') {
        $engineer = (int) input($_POST, 'engineer');
        if (!in_array($engineer, array_map('intval', array_column($engineers, 'id')), true)) {
            $error = 'Choose the engineer.';
        } elseif (precheck_convert($row, $engineer, $user['id']) === null) {
            $error = 'This pre-check is already converted.';
        }
        $done = 'Draft inspection created.';
    } elseif ($action === 'ai_wrong') {
        db()->prepare('UPDATE ai_checks SET staff_flag_wrong = 1 WHERE id = ? AND precheck_id = ?')
            ->execute([(int) input($_POST, 'check'), $id]);
        $done = 'Marked as AI wrong.';
    } elseif ($action === 'delete') {
        precheck_delete($row, $user['id']);
        $_SESSION['pc_flash'] = 'Pre-check deleted.';
        redirect('/prechecks.php');
    } else {
        $error = 'Unknown action.';
    }
    if ($error === '') {
        $_SESSION['pc_flash'] = $done;
        redirect('/precheck.php?id=' . $id);
    }
} else {
    audit('precheck_view', $user['id'], 'precheck', $id);
}
$flash = $_SESSION['pc_flash'] ?? null;
unset($_SESSION['pc_flash']);

$labels = [
    'name' => 'Name', 'mobile' => 'Mobile', 'submitter_role' => 'Filled by', 'email' => 'Email', 'best_time' => 'Best time to call',
    'visit_slots' => 'Preferred visit times', 'address' => 'Address', 'pin' => 'PIN', 'society' => 'Society / building',
    'tower' => 'Tower', 'floor' => 'Floor', 'property_type' => 'Property', 'building_age' => 'Building age',
    'site_status' => 'Site status', 'building' => 'Floor type', 'total_area' => 'Total area (sq ft)',
    'area_to_cover' => 'Area to cover (sq ft)', 'ac_type' => 'AC', 'fresh_air' => 'Fresh air today', 'dampness' => 'Dampness',
    'gaps' => 'Gaps at doors / windows', 'outside_near' => 'Near the windows outside', 'society_permission' => 'Society permission',
    'rooms' => 'Rooms', 'ref_code' => 'Referral code',
];
$roomLabels = ['name' => 'Name', 'size' => 'Size', 'vent_point' => 'Unit could go', 'glass_type' => 'Glass',
    'opening' => 'Opening size', 'reachable' => 'Outside reachable', 'socket_distance' => 'Power socket'];
$photos = precheck_photos_load($id);
$rooms = precheck_rooms_load($id);
$checks = ai_results(array_map(fn (array $p): string => ai_file_key($p['file_path']), $photos));
$summary = $checks ? ai_summary($photos, count($rooms)) : null;

layout_header($row['code'], $user);
?>
<h1><?= e($row['code']) ?> <span class="muted"><?= e(option_label('pc_status', $row['status'])) ?></span></h1>
<?php if ($flash): ?><div class="alert notice" role="status"><?= e($flash) ?></div><?php endif; ?>
<?php if ($error !== ''): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
<p class="actions">
  <a class="button" href="tel:+91<?= e($row['mobile']) ?>">Call</a>
  <a class="button secondary" href="https://wa.me/91<?= e($row['mobile']) ?>">WhatsApp</a>
  <?php if ($row['inspection_id'] !== null): ?>
    <a class="button secondary" href="/inspection.php?id=<?= e($row['inspection_id']) ?>">Inspection <?= e($row['inspection_code']) ?></a>
  <?php endif; ?>
</p>

<div class="card">
  <h2>Suggested: <?= e(option_label('pc_outcome', $row['outcome'])) ?></h2>
  <?php if ($row['completeness_pct'] !== null): ?><p class="muted">Required information supplied: <?= e($row['completeness_pct']) ?>%</p><?php endif; ?>
  <ul>
    <?php foreach (json_decode((string) $row['outcome_reasons'], true) ?: [] as $reason): ?><li><?= e($reason) ?></li><?php endforeach; ?>
  </ul>
  <?php if ($row['decision'] !== null): ?>
    <p><strong>Decision: <?= e(option_label('pc_outcome', $row['decision'])) ?></strong>
      <?= $row['decision_note'] !== null ? ' — ' . e($row['decision_note']) : '' ?>
      <span class="muted">(<?= e(fmt_datetime($row['decided_at'])) ?>)</span></p>
  <?php endif; ?>
  <?php if ($isStaff): ?>
    <form method="post" action="/precheck.php?id=<?= e($id) ?>">
      <?= csrf_field() ?><input type="hidden" name="action" value="decide">
      <label for="decision">Your decision</label>
      <select id="decision" name="decision">
        <?php $current = input($_POST, 'decision') ?: ($row['decision'] ?? $row['outcome']); ?>
        <?php foreach (options('pc_outcome') as $code => $text): ?>
          <option value="<?= e($code) ?>" <?= $current === $code ? 'selected' : '' ?>><?= e($text) ?></option>
        <?php endforeach; ?>
      </select>
      <label for="note">Note <span class="muted">(required if different from the suggestion)</span></label>
      <input id="note" name="note" maxlength="255" value="<?= e(input($_POST, 'note') ?: $row['decision_note']) ?>">
      <div class="actions"><button>Save decision</button></div>
    </form>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Answers</h2>
  <dl>
    <?php foreach ($labels as $field => $label):
        $value = (string) $row[$field];
        if ($value !== '' && isset(PC_CHOICES[$field])) {
            $value = option_label(PC_CHOICES[$field], $value);
        } elseif ($value !== '' && $field === 'outside_near') {
            $value = implode(', ', array_map(fn (string $code): string => option_label('pc_outside', $code), explode(',', $value)));
        } ?>
      <dt><?= e($label) ?></dt><dd><?= e($value === '' ? 'Not answered' : $value) ?></dd>
    <?php endforeach; ?>
    <dt>Location pin</dt>
    <dd><?php if ($row['lat'] !== null): ?><a href="https://maps.google.com/?q=<?= e($row['lat'] . ',' . $row['lng']) ?>" target="_blank" rel="noopener noreferrer">Open map</a><?php else: ?>Not answered<?php endif; ?></dd>
    <dt>Video</dt>
    <dd><?php if ($row['video_link']): ?><a href="<?= e($row['video_link']) ?>" target="_blank" rel="noopener noreferrer"><?= e($row['video_link']) ?></a><?php else: ?>Not answered<?php endif; ?></dd>
    <dt>Received</dt><dd><?= e(fmt_datetime($row['created_at'])) ?></dd>
    <dt>Consent</dt><dd><?= e(fmt_datetime($row['consent_at'])) ?> (text <?= e($row['consent_version']) ?>)</dd>
  </dl>
</div>

<?php foreach ($rooms as $n => $room): ?>
  <div class="card">
    <h2>Room <?= e($n) ?></h2>
    <dl>
      <?php foreach ($roomLabels as $field => $label):
          $value = (string) $room[$field];
          if ($value !== '' && isset(PC_ROOM_CHOICES[$field])) {
              $value = option_label(PC_ROOM_CHOICES[$field], $value);
          } ?>
        <dt><?= e($label) ?></dt><dd><?= e($value === '' ? 'Not answered' : $value) ?></dd>
      <?php endforeach; ?>
    </dl>
  </div>
<?php endforeach; ?>

<div class="card">
  <h2>Photos</h2>
  <?php if ($summary !== null): ?>
    <p><strong>Automatic check: <?= e(ucfirst($summary['status'])) ?></strong> <span class="muted">(advice only)</span></p>
    <?php if ($summary['reasons']): ?><ul><?php foreach ($summary['reasons'] as $reason): ?><li><?= e($reason) ?></li><?php endforeach; ?></ul><?php endif; ?>
  <?php endif; ?>
  <div class="photo-grid">
    <?php foreach ($photos as $photo): ?>
      <figure class="photo">
        <a href="/precheck.php?photo=<?= e($photo['id']) ?>"><img src="/precheck.php?photo=<?= e($photo['id']) ?>" alt="" loading="lazy"></a>
        <figcaption><?= (int) $photo['room_no'] > 0 ? 'Room ' . e($photo['room_no']) . ': ' : '' ?><?= e(option_label('pc_photo_slot', $photo['slot'])) ?></figcaption>
        <?php $check = $checks[ai_file_key($photo['file_path'])] ?? null; if ($check !== null): ?>
          <div class="<?= in_array($check['verdict'], ['retake', 'doubt'], true) ? 'error' : 'muted' ?>">AI: <?= e(option_label('ai_verdict', $check['verdict'])) ?>
            <?php foreach (json_decode((string) ($check['issues'] ?? ''), true) ?: [] as $issue): ?> · <?= e(str_replace('_', ' ', $issue)) ?><?php endforeach; ?>
            <?php foreach (json_decode((string) ($check['contradictions'] ?? ''), true) ?: [] as $c): ?>
              <br>Says <?= e(str_replace('_', ' ', $c['answer'])) ?>, photo shows <?= e(str_replace('_', ' ', $c['observed'])) ?> (<?= e(round(100 * $c['confidence'])) ?>%)
            <?php endforeach; ?>
          </div>
          <?php if ($isStaff && isset($check['id']) && $check['verdict'] !== 'pending'): ?>
            <?php if ($check['staff_flag_wrong']): ?><div class="muted">Marked as AI wrong</div><?php else: ?>
              <form method="post" action="/precheck.php?id=<?= e($id) ?>">
                <?= csrf_field() ?><input type="hidden" name="action" value="ai_wrong"><input type="hidden" name="check" value="<?= e($check['id']) ?>">
                <button class="secondary">AI wrong</button>
              </form>
            <?php endif; ?>
          <?php endif; ?>
        <?php endif; ?>
      </figure>
    <?php endforeach; ?>
  </div>
  <?php if (!$photos): ?><p class="muted">No photos</p><?php endif; ?>
</div>

<?php if ($isStaff && $row['status'] !== 'converted'): ?>
  <form class="card" method="post" action="/precheck.php?id=<?= e($id) ?>">
    <?= csrf_field() ?><input type="hidden" name="action" value="convert">
    <p class="muted"><?= $row['decision'] === 'remote_ok'
        ? 'Creates a remote inspection: the report says it is based on customer-supplied information.'
        : 'Creates a draft for a site visit. For a remote inspection, first save the decision "' . e(option_label('pc_outcome', 'remote_ok')) . '".' ?></p>
    <label for="engineer">Draft inspection for</label>
    <select id="engineer" name="engineer">
      <option value="">Select engineer…</option>
      <?php foreach ($engineers as $engineer): ?><option value="<?= e($engineer['id']) ?>"><?= e($engineer['name']) ?></option><?php endforeach; ?>
    </select>
    <div class="actions"><button><?= $row['decision'] === 'remote_ok' ? 'Create remote inspection' : 'Create visit inspection' ?></button></div>
  </form>
<?php endif; ?>
<?php if ($user['role'] === 'admin'): ?>
  <form method="post" action="/precheck.php?id=<?= e($id) ?>" onsubmit="return confirm('Delete this pre-check and its photos? This cannot be undone.')">
    <?= csrf_field() ?><input type="hidden" name="action" value="delete">
    <button class="secondary">Delete pre-check</button>
  </form>
<?php endif; ?>
<p><a class="button secondary" href="/prechecks.php">Back to list</a></p>
<?php
layout_footer();
