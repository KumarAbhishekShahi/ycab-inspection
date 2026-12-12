<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/app/lib/auth.php';
require APP_ROOT . '/app/inspections.php';
require APP_ROOT . '/app/lib/images.php';
require APP_ROOT . '/app/prechecks.php';
require APP_ROOT . '/app/views/layout.php';

// F08: remote self-survey, no login. Write-only: only a personal link shows its own unfinished answers.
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
$values['rooms'] = '1';
$draft = ['values' => null, 'photos' => []];
if ($link !== null) {
    $draft = precheck_draft($link);
    $values = array_replace($values, $draft['values'] ?? ['name' => (string) $link['prefill_name'], 'mobile' => (string) $link['prefill_mobile']]);
}
$ref = input(is_post() ? $_POST : $_GET, 'ref');
$ref = preg_match('/^[A-Za-z0-9]{1,30}$/D', $ref) ? $ref : '';
$scope = $link === null ? '' : (string) $link['id'];
$errors = [];
$missing = [];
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
        // Show once what is missing; the second Send goes through.
        if ($values['prefers_visit'] !== '1' && input($_POST, 'send_anyway') !== '1') {
            $missing = precheck_missing($values, array_keys($form['photos']))['list'];
        }
        if (!$missing) {
            $saved = precheck_save($values, $form['photos'], $ref, $link === null ? null : (int) $link['id']);
            if (is_string($saved)) {
                $problem = $saved;
            } else {
                $_SESSION['pc'][$key] = ['at' => $form['at'], 'photos' => [], 'done' => true, 'scope' => $scope];
                precheck_notify($saved['id'], $saved['code'], $saved['outcome']);
                redirect('/check_done.php');
            }
        }
    }
} else {
    precheck_tmp_cleanup();
}
if ($key === '') {
    $key = precheck_form_new($scope, $draft['photos']);
}
$photos = $_SESSION['pc'][$key]['photos'];
$rooms = (int) $values['rooms'] ?: 1;

$error = function (string $name) use (&$errors): void {
    if (isset($errors[$name])) {
        echo '<div class="error">' . e($errors[$name]) . '</div>';
    }
};
/** $note: '*' for required, otherwise a short grey hint. */
$mark = fn (string $note): string => $note === '*' ? ' *' : ($note === '' ? '' : ' <span class="muted">(' . e($note) . ')</span>');
$text = function (string $name, string $label, array $attrs = [], string $note = 'optional') use (&$values, $error, $mark): void {
    $html = '';
    foreach ($attrs as $attr => $value) {
        $html .= ' ' . $attr . '="' . e($value) . '"';
    } ?>
    <label for="<?= e($name) ?>"><?= e($label) ?><?= $mark($note) ?></label>
    <input id="<?= e($name) ?>" name="<?= e($name) ?>" value="<?= e($values[$name]) ?>"<?= $html ?>>
    <?php $error($name);
};
/** Big tap targets. $type radio or checkbox. */
$chips = function (string $name, array $items, array $selected, string $label, string $note, string $errorKey, string $type = 'radio') use ($error, $mark): void { ?>
    <fieldset class="question">
      <legend><?= e($label) ?><?= $mark($note) ?></legend>
      <div class="chips">
        <?php foreach ($items as $code => $title): ?>
          <label class="chip"><input type="<?= e($type) ?>" name="<?= e($name) ?>" value="<?= e($code) ?>"
            <?= in_array((string) $code, $selected, true) ? 'checked' : '' ?>><span><?= e($title) ?></span></label>
        <?php endforeach; ?>
      </div>
      <?php $error($errorKey); ?>
    </fieldset>
<?php };
$choice = function (string $name, string $label, string $note = '') use (&$values, $chips): void {
    $chips($name, options(PC_CHOICES[$name]), [$values[$name]], $label, $note, $name);
};
$roomChoice = function (int $n, string $name, string $label, string $note = '') use (&$values, $chips): void {
    $chips("room[$n][$name]", options(PC_ROOM_CHOICES[$name]), [$values['room_list'][$n][$name] ?? ''], $label, $note, "room-$n-$name");
};
$roomText = function (int $n, string $name, string $label, string $placeholder) use (&$values, $error): void { ?>
    <label for="room-<?= e($n) ?>-<?= e($name) ?>"><?= e($label) ?> <span class="muted">(optional)</span></label>
    <input id="room-<?= e($n) ?>-<?= e($name) ?>" name="room[<?= e($n) ?>][<?= e($name) ?>]" maxlength="<?= e(PC_ROOM_TEXT[$name]) ?>"
      value="<?= e($values['room_list'][$n][$name] ?? '') ?>" placeholder="<?= e($placeholder) ?>">
    <?php $error("room-$n-$name");
};

/** Example drawing and tip per photo slot. The drawings are fixed markup, never user data. */
$examples = [
    'window_inside' => ['<rect x="22" y="8" width="76" height="54"/><path d="M60 8v54M22 35h76"/>', 'Stand back so the whole window and frame show.'],
    'outside_view'  => ['<path d="M8 62h104M18 62V30h22v32M50 62V16h24v46M84 62V38h18v24"/><circle cx="100" cy="14" r="7"/>', 'Look straight out. Include what is nearby below.'],
    'socket'        => ['<rect x="36" y="12" width="48" height="48" rx="6"/><path d="M52 30v9M68 30v9M60 45v7"/>', 'Show the socket and the wall up to the window.'],
    'measure'       => ['<rect x="22" y="8" width="76" height="42"/><path d="M22 62h76M22 56v12M98 56v12M40 59v6M60 59v6M80 59v6"/>', 'Hold the tape across the opening so numbers are readable.'],
    'facade'        => ['<rect x="34" y="8" width="52" height="56"/><path d="M44 20h10M66 20h10M44 34h10M66 34h10M44 48h10M66 48h10"/>', 'From outside, show the floor and window concerned.'],
    'floor_plan'    => ['<rect x="18" y="10" width="84" height="52"/><path d="M58 10v30M58 40h44M18 44h22"/>', 'A photo or screenshot of the plan is enough.'],
];
$tile = function (string $slot, int $room) use (&$photos, $examples): void {
    $have = isset($photos["$slot:$room"]);
    [$drawing, $tip] = $examples[$slot]; ?>
    <div class="photo" data-slot="<?= e("$slot:$room") ?>">
      <strong><?= e(option_label('pc_photo_slot', $slot)) ?><?= in_array($slot, PC_ROOM_SLOTS_REQUIRED, true) ? ' *' : '' ?></strong>
      <svg class="example" viewBox="0 0 120 70" role="img" aria-label="Example drawing"><?= $drawing ?></svg>
      <div class="muted"><?= e($tip) ?></div>
      <img alt="" hidden>
      <div class="muted" data-status role="status"><?= $have ? 'Photo added ✓' : '' ?></div>
      <label class="button secondary"><span data-add><?= $have ? 'Change photo' : 'Add photo' ?></span>
        <input type="file" class="offscreen" accept="image/*">
      </label>
      <button type="button" class="secondary" data-remove <?= $have ? '' : 'hidden' ?>>Remove</button>
    </div>
<?php };
$nav = function (): void { ?>
    <div class="actions step-nav" hidden>
      <button type="button" class="secondary" data-back>Back</button>
      <button type="button" data-next>Next</button>
    </div>
<?php };

layout_header('Site self-survey');
$brand(); ?>
<h1>Tell us about your site</h1>
<p>About 10 minutes with photos. It helps us tell you whether an engineer needs to visit. * means needed for a decision without a visit.</p>
<?php if ($problem !== '' || $errors): ?>
  <div class="alert" role="alert"><?= e($problem !== '' ? $problem : 'Not sent yet. Please check the answers marked below.') ?></div>
<?php endif; ?>
<noscript><p class="muted">Photos need JavaScript. You can send them to us on WhatsApp.</p></noscript>

<form id="precheck" method="post" action="<?= e($link === null ? '/check' : '/check/' . $token) ?>" novalidate
  data-max-mb="<?= e((int) config('max_upload_mb', 8)) ?>"
  data-restore="<?= !is_post() && $draft['values'] === null ? '1' : '0' ?>"
  data-start="<?= $missing ? 'consent' : '' ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="form" value="<?= e($key) ?>">
  <input type="hidden" name="t" value="<?= e($link === null ? '' : $token) ?>">
  <input type="hidden" name="ref" value="<?= e($ref) ?>">
  <div class="offscreen" aria-hidden="true"><label>Leave this empty <input name="website_url" tabindex="-1" autocomplete="off"></label></div>

  <div class="bar">
    <label class="check"><input type="checkbox" name="prefers_visit" value="1" <?= $values['prefers_visit'] === '1' ? 'checked' : '' ?>>
      <span>I prefer a physical inspection</span></label>
    <progress id="progress" max="5" value="1" hidden></progress>
    <div class="muted" id="step-label"></div>
  </div>

  <section class="card" data-step="about">
    <h2>About you</h2>
    <?php
    $text('name', 'Your name', ['maxlength' => 120, 'autocomplete' => 'name'], '*');
    $text('mobile', 'Mobile number', ['type' => 'tel', 'inputmode' => 'tel', 'maxlength' => 16, 'autocomplete' => 'tel'], '*');
    $choice('submitter_role', 'I am the', '*');
    $text('email', 'Email', ['type' => 'email', 'maxlength' => 190, 'autocomplete' => 'email']);
    $text('best_time', 'Best time to call', ['maxlength' => 60]);
    $nav();
    ?>
  </section>

  <section class="card" data-step="property">
    <h2>Property</h2>
    <?php $text('address', 'Address', ['maxlength' => 300, 'autocomplete' => 'street-address'], '*'); ?>
    <div class="actions"><button type="button" class="secondary" id="use-location">Use my location</button></div>
    <div class="muted" id="location-status" role="status"><?= $values['lat'] !== '' ? 'Location pin attached ✓' : '' ?></div>
    <input type="hidden" name="lat" value="<?= e($values['lat']) ?>">
    <input type="hidden" name="lng" value="<?= e($values['lng']) ?>">
    <?php $text('pin', 'PIN code', ['inputmode' => 'numeric', 'maxlength' => 7, 'autocomplete' => 'postal-code'], '*'); ?>
    <div data-visit>
      <?php $text('visit_slots', 'When can we visit?', ['maxlength' => 120, 'placeholder' => 'e.g. Tue or Sat morning'], '*'); ?>
    </div>
    <div data-full>
      <?php
      $text('society', 'Society or building name', ['maxlength' => 120]);
      $text('tower', 'Tower', ['maxlength' => 40]);
      $text('floor', 'Floor number', ['inputmode' => 'numeric', 'maxlength' => 2, 'placeholder' => '0 for ground floor'], '*');
      $choice('property_type', 'Type of property', '*');
      $choice('building_age', 'Building age');
      $choice('site_status', 'Right now it is', '*');
      $choice('building', 'The floor is');
      $text('total_area', 'Total area (sq ft)', ['inputmode' => 'numeric', 'maxlength' => 6], '*');
      $text('area_to_cover', 'Area to cover (sq ft)', ['inputmode' => 'numeric', 'maxlength' => 6], '*');
      $choice('ac_type', 'Air conditioning', '*');
      $choice('fresh_air', 'Fresh air system today');
      $choice('dampness', 'Dampness on walls');
      $choice('gaps', 'Gaps around doors or windows');
      $chips('outside_near[]', options('pc_outside'), explode(',', $values['outside_near']),
          'Near the windows outside (choose all that apply)', '*', 'outside_near', 'checkbox');
      $choice('society_permission', 'Society permission for outside fixtures', '*');
      ?>
    </div>
    <?php $nav(); ?>
  </section>

  <section class="card" data-step="rooms" data-full>
    <h2>Rooms to cover</h2>
    <?php $chips('rooms', options('pc_rooms'), [$values['rooms']], 'How many rooms?', '*', 'rooms'); ?>
    <?php for ($n = 1; $n <= PC_MAX_ROOMS; $n++): ?>
      <fieldset class="room" data-room="<?= e($n) ?>" <?= $n > $rooms ? 'hidden disabled' : '' ?>>
        <h2>Room <?= e($n) ?></h2>
        <?php
        $roomText($n, 'name', 'Room name', 'e.g. Master bedroom');
        $roomText($n, 'size', 'Approximate size', 'e.g. 12 x 14 ft. Leave blank if not known');
        $roomChoice($n, 'vent_point', 'Where could the unit go?', '*');
        $roomChoice($n, 'glass_type', 'Window glass');
        $roomText($n, 'opening', 'Opening size, width x height', 'e.g. 24 x 36 inch. Leave blank if not known');
        $roomChoice($n, 'reachable', 'Can the outside of the window be reached from inside (balcony or ledge)?');
        $roomChoice($n, 'socket_distance', 'Nearest power socket');
        ?>
      </fieldset>
    <?php endfor; ?>
    <?php $nav(); ?>
  </section>

  <section class="card" data-step="photos" data-full>
    <h2>Photos</h2>
    <?php for ($n = 1; $n <= PC_MAX_ROOMS; $n++): ?>
      <div data-room="<?= e($n) ?>" <?= $n > $rooms ? 'hidden' : '' ?>>
        <h2>Room <?= e($n) ?></h2>
        <div class="photo-grid"><?php foreach (PC_ROOM_SLOTS as $slot) { $tile($slot, $n); } ?></div>
      </div>
    <?php endfor; ?>
    <h2>Whole property <span class="muted">(optional)</span></h2>
    <div class="photo-grid"><?php foreach (PC_PROPERTY_SLOTS as $slot) { $tile($slot, 0); } ?></div>
    <?php
    $text('video_link', 'Video link (Google Drive or unlisted YouTube)', ['type' => 'url', 'maxlength' => 300, 'placeholder' => 'https://']);
    $nav();
    ?>
  </section>

  <section class="card" data-step="consent">
    <h2>Consent and send</h2>
    <?php if ($missing): ?>
      <div class="alert" role="alert">
        Not sent yet. These are still missing, so we would have to visit:
        <ul><?php foreach ($missing as $item): ?><li><?= e($item) ?></li><?php endforeach; ?></ul>
        Go back and add them, or send as it is.
      </div>
      <input type="hidden" name="send_anyway" value="1">
    <?php endif; ?>
    <label class="check"><input type="checkbox" name="consent" value="1" <?= $values['consent'] === '1' ? 'checked' : '' ?>>
      <span><?= e(PC_CONSENT_TEXT) ?> *</span></label>
    <?php if (config('privacy_url')): ?><p><a href="<?= e(config('privacy_url')) ?>" target="_blank" rel="noopener">Privacy notice</a></p><?php endif; ?>
    <?php $error('consent'); ?>
    <div class="actions">
      <button type="button" class="secondary step-nav" data-back hidden>Back</button>
      <button id="send"><?= $missing ? 'Send anyway' : 'Send' ?></button>
    </div>
  </section>
</form>
<script src="/assets/check.js?v=<?= e(filemtime(APP_ROOT . '/public/assets/check.js')) ?>" defer></script>
<?php
layout_footer();
