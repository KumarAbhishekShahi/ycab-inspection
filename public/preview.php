<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/app/lib/auth.php';
require APP_ROOT . '/app/inspections.php';
require APP_ROOT . '/app/lib/images.php';
require APP_ROOT . '/app/report.php';
require APP_ROOT . '/app/views/layout.php';

// F05: preview, Confirm & generate, download and share.
$user = require_login();
$idParam = input($_GET, 'id');
$row = require_inspection_access(ctype_digit($idParam) ? (int) $idParam : 0, $user);
$id = (int) $row['id'];
$self = '/preview.php?id=' . $id;

$canFinalise = in_array($user['role'], ['admin', 'engineer'], true) && report_can_generate($row);
$blockers = $canFinalise ? report_blockers($row) : [];
$error = null;

if (is_post()) {
    csrf_check();
    $action = input($_POST, 'action');
    if ($action === 'share' && (int) $row['pdf_version'] > 0) {
        $text = 'YOGa Clean Air inspection report ' . $row['code'] . ': ' . report_share_url($id, $user['id'])
            . ' (link valid for ' . report_share_days() . ' days)';
        redirect('https://wa.me/?text=' . rawurlencode($text));
    }
    if ($action !== 'generate' || !$canFinalise) {
        forbid();
    }
    if (!$blockers) {
        try {
            report_generate($id, $user['id'], (int) input($_POST, 'version'));
            $_SESSION['flash'] = ['text' => 'Report ready.'];
            redirect($self);
        } catch (Throwable $ex) {
            error_log('Report ' . $id . ': ' . $ex->getMessage());
            $error = 'The report could not be generated. Please try again.';
        }
    }
}

$version = (int) $row['pdf_version'];
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$title = 'Report ' . ($row['code'] ?: '#' . $id);

layout_header($title, $user);
?>
<h1><?= e($title) ?> <span class="status-chip s-<?= e($row['status']) ?>"><?= e(option_label('status', $row['status'])) ?></span></h1>
<p><a href="/status.php?id=<?= e($id) ?>">Stage &amp; history</a></p>
<?php if ($flash): ?><div class="alert notice" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php if ($blockers): ?>
  <div class="alert" role="alert">
    Complete these before generating the report:
    <ul><?php foreach ($blockers as $blocker): ?><li><?= e($blocker) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<?php if ($version > 0): ?>
  <div class="card">
    <strong>PDF version <?= e($version) ?></strong>
    <div class="actions">
      <a class="button" href="/report.php?id=<?= e($id) ?>">Download PDF</a>
      <form method="post" action="<?= e($self) ?>">
        <?= csrf_field() ?>
        <button name="action" value="share">Share on WhatsApp</button>
      </form>
    </div>
    <?php if ($version > 1 && $user['role'] !== 'engineer'): ?>
      <div class="muted">Older versions:
        <?php for ($v = $version - 1; $v >= 1; $v--): ?>
          <a class="button secondary" href="/report.php?id=<?= e($id) ?>&amp;v=<?= e($v) ?>">v<?= e($v) ?></a>
        <?php endfor; ?>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<div class="card">
  <?= report_html(report_data($row), false, fn (array $p): string => '/photo.php?id=' . (int) $p['id']) ?>
</div>

<div class="actions">
  <?php if ($canFinalise): ?>
    <?php if (in_array($row['status'], REPORT_EDITABLE, true)): ?>
      <a class="button secondary" href="/inspection.php?id=<?= e($id) ?>">Edit</a>
    <?php endif; ?>
    <?php if (!$blockers): ?>
      <form method="post" action="<?= e($self) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="version" value="<?= e($version) ?>">
        <button name="action" value="generate"><?= $version ? 'Generate new version' : 'Confirm &amp; generate' ?></button>
      </form>
    <?php endif; ?>
  <?php endif; ?>
  <a class="button secondary" href="/index.php">Back to list</a>
</div>
<?php
layout_footer();
