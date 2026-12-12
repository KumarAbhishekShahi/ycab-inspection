<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/app/lib/auth.php';
require APP_ROOT . '/app/views/layout.php';

// F19: every component on one page, for testing and for new features. Admin only.
$user = require_login();
if ($user['role'] !== 'admin') {
    forbid();
}

layout_header('Style guide', $user);
?>
<h1>Style guide</h1>

<div class="card">
  <h2>Buttons</h2>
  <div class="actions">
    <button type="button"><?= icon('plus') ?>Primary</button>
    <button type="button" class="secondary">Secondary</button>
    <button type="button" class="ghost">Ghost</button>
    <button type="button" class="danger">Danger</button>
    <button type="button" disabled>Disabled</button>
  </div>
</div>

<div class="card">
  <h2>Inputs</h2>
  <label for="sg-text">Text</label><input id="sg-text" value="Test Client">
  <label for="sg-bad">With error</label><input id="sg-bad" aria-invalid="true">
  <div class="error">Please fill this.</div>
  <label class="check"><input type="checkbox" checked><span>Checkbox</span></label>
  <fieldset class="question" data-clearable>
    <legend>Segmented buttons</legend>
    <div class="chips">
      <?php foreach (options('dampness') as $code => $text): ?>
        <label class="chip"><input type="radio" name="sg-seg" value="<?= e($code) ?>"><span><?= e($text) ?></span></label>
      <?php endforeach; ?>
    </div>
  </fieldset>
</div>

<div class="card">
  <h2>Status and outcome chips</h2>
  <p><?php foreach (options('status') as $code => $text): ?><span class="status-chip s-<?= e($code) ?>"><?= e($text) ?></span> <?php endforeach; ?></p>
  <p><?php foreach (options('pc_outcome') as $code => $text): ?><span class="status-chip o-<?= e($code) ?>"><?= e($text) ?></span> <?php endforeach; ?></p>
</div>

<div class="stats">
  <a class="stat" href="#"><b>3</b>Today</a>
  <a class="stat s-draft" href="#"><b>5</b>Drafts</a>
  <a class="stat s-submitted" href="#"><b>2</b>Awaiting quote</a>
</div>
<div class="card record s-draft"><a class="title-link" href="#">Record</a><div><span class="status-chip">Draft</span></div><div class="muted">Details</div></div>

<nav class="stepper" aria-label="Sections">
  <a class="done" href="#"><?= icon('check') ?>1. Saved</a><a href="#">2. To do</a>
</nav>

<div class="card">
  <h2>Messages</h2>
  <div class="alert">Error message</div>
  <div class="alert notice">Success message</div>
  <p class="muted">Muted text</p>
  <span class="saved">Saved ✓ 10:42</span> <span class="badge">4</span>
</div>

<div class="card">
  <h2>Material tile and quantity</h2>
  <div class="tile">
    <label class="check"><input type="checkbox" checked><span>Electric wire</span></label>
    <div class="sub"><label for="sg-qty">Quantity (m)</label><input id="sg-qty" name="sg[x][qty]" inputmode="decimal" value="2"></div>
  </div>
  <progress max="5" value="2"></progress>
</div>

<div class="card empty"><?= icon('camera') ?><p>Empty state</p></div>

<div class="card">
  <h2>Icons</h2>
  <p><?php foreach (['list', 'inbox', 'users', 'plus', 'check', 'search', 'pin', 'camera'] as $name): ?><?= icon($name) ?> <?= e($name) ?> <?php endforeach; ?></p>
</div>
<?php
layout_footer();
