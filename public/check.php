<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/app/lib/auth.php';
require APP_ROOT . '/app/inspections.php';
require APP_ROOT . '/app/lib/images.php';
require APP_ROOT . '/app/prechecks.php';
require APP_ROOT . '/app/views/layout.php';

// F08: public pre-check, no login. Write-only: nothing submitted is ever shown to anyone else.
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

$whatsapp = (string) preg_replace('/\D/', '', (string) config('company_whatsapp', ''));
$brand = function (): void { ?>
  <div class="brand">
    <?php if (is_file(APP_ROOT . '/public/assets/brand/logo.png')): ?><img src="/assets/brand/logo.png" alt=""><?php endif; ?>
    <strong>YOGa Clean Air · Y-CAB</strong>
  </div>
<?php };

$token = input($_GET, 't');
$link = isset($_GET['t']) ? precheck_link($token) : null;
if (isset($_GET['t']) && $link === null) {
    http_response_code(410);
    layout_header('Link not active');
    $brand(); ?>
    <div class="card">
      <h1>This link is no longer active</h1>
      <p>It has already been used or it has expired.</p>
      <?php if ($whatsapp !== ''): ?><p><a class="button" href="https://wa.me/<?= e($whatsapp) ?>">Message us on WhatsApp</a></p><?php endif; ?>
    </div>
    <?php layout_footer();
    exit;
}

$values = precheck_from_post([]);
if ($link !== null) {
    $values['name'] = (string) $link['prefill_name'];
    $values['mobile'] = (string) $link['prefill_mobile'];
}
$ref = input(is_post() ? $_POST : $_GET, 'ref');
$ref = preg_match('/^[A-Za-z0-9]{1,30}$/D', $ref) ? $ref : '';
$errors = [];
$problem = '';
$key = '';

if (is_post()) {
    $key = input($_POST, 'form');
    $form = $_SESSION['pc'][$key] ?? null;
    $values = precheck_from_post($_POST);
    if ($form === null) {
        $key = '';
        $problem = 'This page had timed out. Please check your answers, add your photos again and send.';
    } elseif ($form['done']) {
        redirect('/check_done.php'); // a second tap or a resubmit does nothing new
    } elseif (input($_POST, 'website_url') !== '') {
        $problem = 'We could not send this. Please message us on WhatsApp instead.';
    } elseif (time() - $form['at'] < PC_MIN_SECONDS) {
        $problem = 'That was very quick. Please check your answers and press Send again.';
    } elseif (!($errors = precheck_validate($values))) {
        $saved = precheck_save($values, $form['photos'], $ref, $link === null ? null : (int) $link['id']);
        if (is_string($saved)) {
            $problem = $saved;
        } else {
            $_SESSION['pc'][$key] = ['at' => $form['at'], 'photos' => [], 'done' => true];
            precheck_notify($saved['id'], $saved['code'], $saved['decision']);
            redirect('/check_done.php');
        }
    }
} else {
    precheck_tmp_cleanup();
}
if ($key === '') {
    $key = precheck_form_new();
}
$photos = $_SESSION['pc'][$key]['photos'];

$error = function (string $name) use (&$errors): void {
    if (isset($errors[$name])) {
        echo '<div class="error">' . e($errors[$name]) . '</div>';
    }
};
$text = function (string $name, string $label, array $attrs, bool $required = false) use (&$values, $error): void {
    $html = '';
    foreach ($attrs as $attr => $value) {
        $html .= ' ' . $attr . '="' . e($value) . '"';
    } ?>
    <label for="<?= e($name) ?>"><?= e($label) ?><?= $required ? ' *' : ' <span class="muted">(optional)</span>' ?></label>
    <input id="<?= e($name) ?>" name="<?= e($name) ?>" value="<?= e($values[$name]) ?>"<?= $html ?>>
    <?php $error($name);
};
$choice = function (string $name, string $label, bool $required = false, bool $dontKnow = false) use (&$values, $error): void {
    $items = options(PC_CHOICES[$name]) + ($dontKnow ? ['' => "Don't know"] : []); ?>
    <fieldset class="question">
      <legend><?= e($label) ?><?= $required ? ' *' : '' ?></legend>
      <div class="chips">
        <?php foreach ($items as $code => $title): ?>
          <label class="chip"><input type="radio" name="<?= e($name) ?>" value="<?= e($code) ?>"
            <?= $values[$name] !== '' && $values[$name] === (string) $code ? 'checked' : '' ?>><span><?= e($title) ?></span></label>
        <?php endforeach; ?>
      </div>
      <?php $error($name); ?>
    </fieldset>
<?php };

layout_header('Site pre-check');
$brand(); ?>
<h1>Quick site pre-check</h1>
<p>About 3 minutes. It helps us tell you whether an engineer needs to visit. * means required.</p>
<?php if ($problem !== '' || $errors): ?>
  <div class="alert" role="alert"><?= e($problem !== '' ? $problem : 'Not sent yet. Please check the answers marked below.') ?></div>
<?php endif; ?>
<nav class="dots" aria-label="Progress">
  <?php foreach (['About you', 'Property', 'Window or balcony', 'Photos', 'Consent'] as $n => $step): ?>
    <a href="#step<?= e($n + 1) ?>" title="<?= e($step) ?>" aria-label="<?= e($step) ?>"><?= e($n + 1) ?></a>
  <?php endforeach; ?>
</nav>

<form id="precheck" method="post" action="<?= e($link === null ? '/check' : '/check/' . $token) ?>" data-max-mb="<?= e((int) config('max_upload_mb', 8)) ?>" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="form" value="<?= e($key) ?>">
  <input type="hidden" name="ref" value="<?= e($ref) ?>">
  <div class="offscreen" aria-hidden="true"><label>Leave this empty <input name="website_url" tabindex="-1" autocomplete="off"></label></div>

  <section class="card" id="step1">
    <h2>About you</h2>
    <?php
    $text('name', 'Your name', ['maxlength' => 120, 'autocomplete' => 'name'], true);
    $text('mobile', 'Mobile number', ['type' => 'tel', 'inputmode' => 'tel', 'maxlength' => 16, 'autocomplete' => 'tel'], true);
    $choice('submitter_role', 'I am the');
    ?>
  </section>

  <section class="card" id="step2">
    <h2>Property</h2>
    <?php
    $text('pin', 'PIN code', ['inputmode' => 'numeric', 'maxlength' => 7, 'autocomplete' => 'postal-code'], true);
    $text('society', 'Society or building name', ['maxlength' => 120]);
    $choice('property_type', 'Type of property', true);
    $choice('site_status', 'Right now it is', false, true);
    $choice('rooms', 'Rooms to cover', true);
    $choice('area_band', 'Approximate area');
    ?>
  </section>

  <section class="card" id="step3">
    <h2>Where the unit could sit (main room)</h2>
    <?php
    $choice('vent_point', 'What opens to the outside?', true);
    $choice('glass_type', 'Window glass');
    $choice('near_pollution', 'Is there a kitchen exhaust, DG set, garbage or road traffic just outside?');
    $choice('ac_type', 'Air conditioning');
    $choice('society_permission', 'Society permission for outside fixtures');
    ?>
  </section>

  <section class="card" id="step4">
    <h2>Photos <span class="muted">(optional, but they often save a visit)</span></h2>
    <noscript><p class="muted">Photos need JavaScript. You can send them to us on WhatsApp.</p></noscript>
    <div class="photo-grid">
      <?php foreach (options('pc_photo_slot') as $slot => $title): $have = isset($photos[$slot]); ?>
        <div class="photo" data-slot="<?= e($slot) ?>">
          <strong><?= e($title) ?></strong>
          <img alt="" hidden>
          <div class="muted" data-status role="status"><?= $have ? 'Photo added ✓' : '' ?></div>
          <label class="button secondary"><span data-add><?= $have ? 'Change photo' : 'Add photo' ?></span>
            <input type="file" class="offscreen" accept="image/*">
          </label>
          <button type="button" class="secondary" data-remove <?= $have ? '' : 'hidden' ?>>Remove</button>
        </div>
      <?php endforeach; ?>
    </div>
    <?php $text('video_link', 'Video link (Google Drive or unlisted YouTube)', ['type' => 'url', 'maxlength' => 300, 'placeholder' => 'https://']); ?>
  </section>

  <section class="card" id="step5">
    <h2>Consent</h2>
    <?php $text('best_time', 'Best time to call', ['maxlength' => 60]); ?>
    <label class="check"><input type="checkbox" name="consent" value="1" <?= $values['consent'] === '1' ? 'checked' : '' ?>>
      <span><?= e(PC_CONSENT_TEXT) ?> *</span></label>
    <?php if (config('privacy_url')): ?><p><a href="<?= e(config('privacy_url')) ?>" target="_blank" rel="noopener">Privacy notice</a></p><?php endif; ?>
    <?php $error('consent'); ?>
    <div class="actions"><button id="send">Send</button></div>
  </section>
</form>
<script src="/assets/check.js?v=<?= e(filemtime(APP_ROOT . '/public/assets/check.js')) ?>" defer></script>
<?php
layout_footer();
