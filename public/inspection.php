<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/app/lib/auth.php';
require APP_ROOT . '/app/inspections.php';
require APP_ROOT . '/app/lib/images.php';
require APP_ROOT . '/app/report.php';
require APP_ROOT . '/app/views/layout.php';

$user = require_login();

$row = null;
if (isset($_GET['id'])) {
    $idParam = input($_GET, 'id');
    $row = require_inspection_access(ctype_digit($idParam) ? (int) $idParam : 0, $user);
}
$canEdit = in_array($user['role'], ['admin', 'engineer'], true) && ($row === null || in_array($row['status'], REPORT_EDITABLE, true));
// F04: photos are locked once a report has been generated.
$canEditPhotos = $canEdit && ($row === null || in_array($row['status'], STAGE_PRE_REPORT, true));
if ($row === null && !$canEdit) {
    forbid();
}

$values = inspection_to_form($row);
$materials = $row === null ? [] : inspection_materials_load((int) $row['id']);
$errors = [];
$step = (int) input($_GET, 'step');
$step = isset(INSPECTION_SECTIONS[$step]) || $step === 5 || $step === 7 ? $step : 1;

if (is_post()) {
    csrf_check();
    if (!$canEdit) {
        forbid();
    }
    $section = (int) input($_POST, 'section');
    $section = isset(INSPECTION_SECTIONS[$section]) ? $section : 1;

    // Required: section 1, the section being saved, and anything already stored.
    $required = array_merge(array_keys(INSPECTION_SECTIONS[1]), array_keys(INSPECTION_SECTIONS[$section]));
    if ($row !== null) {
        $required = array_merge($required, array_keys(array_filter($values, 'strlen')));
    }
    $required = array_diff($required, INSPECTION_OPTIONAL);

    $values = inspection_from_post($_POST);
    $materials = inspection_materials_from_post($_POST, $values);
    $errors = inspections_validate($values, $required) + inspection_materials_validate($materials);
    // The last field of the form. Missing = the server's max_input_vars cut the request short.
    if (input($_POST, 'form_end') !== '1') {
        $errors['form'] = 'Too many material lines to save at once. Use "Same for all units" or tick fewer items.';
    }

    if (!$errors) {
        $columns = inspection_columns($values);
        if ($row === null) {
            [$id, $code] = inspection_create($columns, $user['id']);
            audit('inspection_create', $user['id'], 'inspection', $id, $code);
        } else {
            $id = (int) $row['id'];
            inspection_update($id, $columns);
            audit('inspection_edit', $user['id'], 'inspection', $id, $row['code'] . ' section ' . $section);
        }
        inspection_materials_save($id, $materials);
        $_SESSION['flash'] = ['text' => in_array($row['status'] ?? 'draft', STAGE_PRE_REPORT, true) ? 'Draft saved.'
            : 'Saved. Open the report to generate a new PDF version.', 'at' => date('H:i')];
        $next = [1 => 2, 2 => 3, 3 => 4, 4 => 5, 6 => 7][$section];
        redirect('/inspection.php?id=' . $id . '&step=' . $next);
    }
    $step = $section;
}
$units = inspection_unit_count($values);
$perUnit = $units > 1 && $values['same_for_all_units'] === '0';

// Inspector: whoever created the inspection, not whoever is editing it.
$stmt = db()->prepare('SELECT name, phone FROM users WHERE id = ?');
$stmt->execute([$row['inspector_id'] ?? $user['id']]);
$inspector = $stmt->fetch() ?: ['name' => 'Not captured', 'phone' => null];

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

/** One labelled field with its error underneath. */
$field = function (string $name, string $type, array $attrs = []) use (&$values, &$errors): void {
    $label = $attrs['label'] ?? array_replace(...INSPECTION_SECTIONS)[$name];
    unset($attrs['label']);
    $attrs = ['id' => $name, 'name' => $name] + $attrs;
    if (isset($errors[$name])) {
        $attrs += ['aria-invalid' => 'true', 'aria-describedby' => $name . '-error'];
    }
    $html = '';
    foreach ($attrs as $key => $value) {
        $html .= ' ' . $key . '="' . e($value) . '"';
    }
    // F19: up to five choices become segmented buttons; the values are the same codes.
    $choices = $type === 'select' ? options($attrs['data-list'] ?? $name) : [];
    if ($choices && count($choices) <= 5) { ?>
      <fieldset class="question" data-clearable>
        <legend><?= e($label) ?></legend>
        <div class="chips">
          <?php foreach ($choices as $code => $text): ?>
            <label class="chip"><input type="radio" name="<?= e($name) ?>" value="<?= e($code) ?>"
              <?= $values[$name] === (string) $code ? 'checked' : '' ?><?= isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="' . e($name) . '-error"' : '' ?>><span><?= e($text) ?></span></label>
          <?php endforeach; ?>
        </div>
        <?php if (isset($errors[$name])): ?><div class="error" id="<?= e($name) ?>-error"><?= e($errors[$name]) ?></div><?php endif; ?>
      </fieldset>
      <?php return;
    }
    ?>
    <label for="<?= e($name) ?>"><?= e($label) ?><?= in_array($name, INSPECTION_OPTIONAL, true) ? ' <span class="muted">(optional)</span>' : '' ?></label>
    <?php if ($type === 'textarea'): ?>
      <textarea rows="3"<?= $html ?>><?= e($values[$name]) ?></textarea>
    <?php elseif ($type === 'select'): ?>
      <select<?= $html ?>>
        <option value="">Select…</option>
        <?php foreach ($choices as $code => $text): ?>
          <option value="<?= e($code) ?>" <?= $values[$name] === (string) $code ? 'selected' : '' ?>><?= e($text) ?></option>
        <?php endforeach; ?>
      </select>
    <?php else: ?>
      <input type="<?= e($type) ?>" value="<?= e($values[$name]) ?>"<?= $html ?>>
    <?php endif; ?>
    <?php if (isset($errors[$name])): ?><div class="error" id="<?= e($name) ?>-error"><?= e($errors[$name]) ?></div><?php endif;
};

$materialErrors = preg_grep('/^m-/', array_keys($errors)) !== [];
$sectionOpen = fn (int $n): bool => !$canEdit || $n === $step
    || (isset(INSPECTION_SECTIONS[$n]) && array_intersect_key($errors, INSPECTION_SECTIONS[$n]) !== [])
    || ($n === 4 && $materialErrors);

/** The materials checklist for one unit (0 = all units). */
$checklist = function (int $unit) use (&$materials, &$errors): void {
    foreach (options('materials') as $code => $item):
        $line = $materials[$unit][$code] ?? null;
        $name = "m[$unit][$code]";
        ?>
        <div class="tile" data-material>
          <label class="check">
            <input type="checkbox" name="<?= e($name) ?>[on]" value="1" <?= $line !== null ? 'checked' : '' ?>>
            <span><?= e($item['label']) ?> <span class="muted">(<?= e($item['unit']) ?>)</span></span>
          </label>
          <fieldset class="sub">
            <?php foreach (['qty' => 'Quantity (' . $item['unit'] . ')'] + ($item['has_size'] ? ['size' => 'Size'] : []) as $part => $text):
                $id = "m-$unit-$code-$part"; ?>
              <label for="<?= e($id) ?>"><?= e($text) ?></label>
              <input type="text" id="<?= e($id) ?>" name="<?= e($name . "[$part]") ?>" value="<?= e($line[$part] ?? '') ?>"
                <?= $part === 'qty' ? 'inputmode="decimal" maxlength="9"' : 'maxlength="50"' ?>
                <?= isset($errors[$id]) ? 'aria-invalid="true" aria-describedby="' . e($id) . '-error"' : '' ?>>
              <?php if (isset($errors[$id])): ?><div class="error" id="<?= e($id) ?>-error"><?= e($errors[$id]) ?></div><?php endif; ?>
            <?php endforeach; ?>
          </fieldset>
        </div>
    <?php endforeach;
};
$saveButton = function (int $n) use ($canEdit, $flash): void {
    if ($canEdit): ?>
      <div class="actions savebar"><button name="section" value="<?= e($n) ?>">Save &amp; continue</button>
        <?php if (isset($flash['at'])): ?><span class="saved">Saved ✓ <?= e($flash['at']) ?></span><?php endif; ?></div>
    <?php endif;
};
$photos = $row === null ? [] : photos_load((int) $row['id']);
// Unit choices come from the saved inspection, so the upload API accepts exactly these.
$photoUnits = inspection_unit_count(['units' => (string) ($row['units'] ?? '')]);

// F08: the pre-check this inspection came from.
$precheck = null;
if ($row !== null) {
    $stmt = db()->prepare('SELECT id, code FROM prechecks WHERE inspection_id = ?');
    $stmt->execute([(int) $row['id']]);
    $precheck = $stmt->fetch() ?: null;
}

/** One photo card; with a null photo, the blank one that photos.js copies. */
$photoCard = function (?array $photo) use ($canEditPhotos, $photoUnits): void {
    $id = $photo === null ? '' : (int) $photo['id'];
    $unit = (int) ($photo['unit_no'] ?? 0);
    ?>
    <figure class="photo" data-photo="<?= e($id) ?>">
      <img alt="Inspection photo" loading="lazy" <?= $photo === null ? '' : 'src="/photo.php?id=' . e($id) . '"' ?>>
      <?php if ($canEditPhotos): ?>
        <input type="text" data-caption maxlength="150" placeholder="Caption" aria-label="Caption" value="<?= e($photo['caption'] ?? '') ?>">
        <?php if ($photoUnits > 1): ?>
          <select data-unit aria-label="Unit">
            <option value="0">All units</option>
            <?php for ($n = 1; $n <= $photoUnits; $n++): ?>
              <option value="<?= e($n) ?>" <?= $unit === $n ? 'selected' : '' ?>>Unit <?= e($n) ?></option>
            <?php endfor; ?>
          </select>
        <?php endif; ?>
        <button type="button" class="secondary" data-delete>Delete</button>
        <div class="error" data-status role="status"></div>
      <?php else: ?>
        <figcaption><?= e($photo['caption'] ?? '') ?>
          <?php if ($photoUnits > 1): ?><span class="muted"><?= e($unit ? 'Unit ' . $unit : 'All units') ?></span><?php endif; ?>
        </figcaption>
      <?php endif; ?>
    </figure>
    <?php
};
$title = $row === null ? 'New inspection' : ($row['code'] ?: '#' . $row['id']);

// Stepper ticks show what is saved, not what is typed.
$saved = inspection_to_form($row);
$sectionDone = function (int $n) use ($row, $saved): bool {
    if ($row === null) {
        return false;
    }
    if ($n === 5) {
        return !photos_missing((int) $row['id']);
    }
    if ($n === 6) {
        return $saved['remarks'] !== '';
    }
    foreach (array_keys(INSPECTION_SECTIONS[$n] ?? []) as $name) {
        $parent = INSPECTION_CONDITIONAL[$name] ?? null;
        if (!in_array($name, INSPECTION_OPTIONAL, true) && ($parent === null || $saved[$parent] === '1') && $saved[$name] === '') {
            return false;
        }
    }
    return isset(INSPECTION_SECTIONS[$n]);
};
$steps = [1 => 'Client', 2 => 'Area', 3 => 'Technical', 4 => 'Installation', 5 => 'Photos', 6 => 'Remarks', 7 => 'Inspector'];

layout_header($title, $user);
?>
<h1><?= e($title) ?><?php if ($row !== null): ?> <span class="status-chip s-<?= e($row['status']) ?>"><?= e(option_label('status', $row['status'])) ?></span><?php endif; ?></h1>
<?php if ($row !== null): ?><p><a href="/status.php?id=<?= e((int) $row['id']) ?>">Stage &amp; history</a></p><?php endif; ?>
<nav class="stepper" aria-label="Sections">
  <?php foreach ($steps as $n => $text): $isDone = $sectionDone($n); ?>
    <a href="#s<?= e($n) ?>"<?= $isDone ? ' class="done"' : '' ?>><?= $isDone ? icon('check') : '' ?><?= e($n . '. ' . $text) ?><?= $isDone ? '<span class="offscreen"> (saved)</span>' : '' ?></a>
  <?php endforeach; ?>
</nav>
<?php if ($flash): ?><div class="alert notice" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<?php if ($precheck !== null): ?><p><a href="/precheck.php?id=<?= e($precheck['id']) ?>">From pre-check <?= e($precheck['code']) ?></a></p><?php endif; ?>
<?php if (($row['source'] ?? '') === 'remote'): ?><p class="muted">Remote inspection based on customer-supplied information. Check the pre-filled values and materials.</p><?php endif; ?>
<?php if ($errors): ?><div class="alert" role="alert">Not saved yet. <?= e($errors['form'] ?? 'Please correct the fields marked below.') ?></div><?php endif; ?>

<form method="post" action="<?= e($row === null ? '/inspection.php' : '/inspection.php?id=' . (int) $row['id']) ?>" data-max-fields="<?= e((int) ini_get('max_input_vars')) ?>" novalidate>
  <?= csrf_field() ?>
  <?php if ($canEdit): ?>
    <!-- Pressing Enter saves the current section, not the first one. -->
    <button class="offscreen" name="section" value="<?= e($step) ?>" tabindex="-1" aria-hidden="true">Save</button>
  <?php endif; ?>
  <fieldset <?= $canEdit ? '' : 'disabled' ?>>

    <details class="card" id="s1" <?= $sectionOpen(1) ? 'open' : '' ?>>
      <summary>1. Client &amp; site</summary>
      <?php
      $field('client_name', 'text', ['maxlength' => 120, 'autocomplete' => 'off']);
      if ($canEdit): ?>
        <div class="actions"><button type="button" class="secondary" id="use-location">Use my location</button></div>
        <div class="muted" id="location-status" role="status"></div>
        <?php if (config('geocoder.provider', 'nominatim') === 'nominatim'): ?>
          <div class="muted">Address lookup &copy; OpenStreetMap contributors</div>
        <?php endif; ?>
        <input type="hidden" name="lat" value="<?= e($values['lat']) ?>">
        <input type="hidden" name="lng" value="<?= e($values['lng']) ?>">
      <?php endif;
      $field('site_address', 'textarea', ['maxlength' => 500]);
      $field('persons_met', 'text', ['maxlength' => 200, 'autocomplete' => 'off']);
      $field('contact_phone', 'tel', ['maxlength' => 20, 'inputmode' => 'tel', 'autocomplete' => 'off']);
      $field('inspection_date', 'date', ['max' => date('Y-m-d')]);
      $field('inspection_time', 'time');
      $field('pin', 'text', ['maxlength' => 7, 'inputmode' => 'numeric', 'autocomplete' => 'off']);
      ?>
      <div class="muted" id="pin-place" role="status"></div>
      <?php
      $saveButton(1);
      ?>
    </details>

    <details class="card" id="s2" <?= $sectionOpen(2) ? 'open' : '' ?>>
      <summary>2. Area &amp; units</summary>
      <?php
      foreach (array_keys(INSPECTION_SECTIONS[2]) as $name) {
          $field($name, 'number', ['inputmode' => 'numeric', 'min' => 1]);
      }
      $saveButton(2);
      ?>
    </details>

    <details class="card" id="s3" <?= $sectionOpen(3) ? 'open' : '' ?>>
      <summary>3. Technical assessment</summary>
      <?php
      foreach (array_keys(INSPECTION_SECTIONS[3]) as $name) {
          $field($name, 'select');
      }
      $saveButton(3);
      ?>
    </details>

    <details class="card" id="s4" <?= $sectionOpen(4) ? 'open' : '' ?>>
      <summary>4. Installation</summary>
      <?php
      $yesNo = ['data-list' => 'yes_no'];
      $field('installation_type', 'select');
      $field('mounting_type', 'select');
      $cutting = explode(',', $values['cutting']);
      ?>
      <fieldset class="question">
        <legend>Cutting Requirement <span class="muted">(choose all that apply)</span></legend>
        <div class="chips">
          <?php foreach (options('cutting') as $code => $text): ?>
            <label class="chip"><input type="checkbox" name="cutting[]" value="<?= e($code) ?>" <?= in_array((string) $code, $cutting, true) ? 'checked' : '' ?>><span><?= e($text) ?></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <?php if (isset($errors['cutting'])): ?><div class="error"><?= e($errors['cutting']) ?></div><?php endif; ?>

      <?php $field('glass_replacement', 'select', $yesNo); ?>
      <fieldset data-show-when="glass_replacement"><?php $field('glass_type', 'select'); ?></fieldset>
      <?php
      $field('custom_grill', 'select', $yesNo);
      $field('ducting_required', 'select', $yesNo);
      ?>
      <fieldset data-show-when="ducting_required"><?php $field('ducting_type', 'select'); ?></fieldset>
      <?php
      $field('additional_requirements', 'textarea', ['maxlength' => 2000]);
      $field('glass_delivery_date', 'date');
      $field('units_now', 'number', ['inputmode' => 'numeric', 'min' => 1, 'label' => 'Install now: how many of ' . $units . ' unit(s)']);
      ?>

      <h2>Materials</h2>
      <?php if ($units > 1): ?>
        <input type="hidden" name="same_for_all_units" value="0">
        <label class="check">
          <input type="checkbox" id="same_for_all_units" name="same_for_all_units" value="1" <?= $perUnit ? '' : 'checked' ?>>
          <span>Same for all units</span>
        </label>
      <?php endif; ?>
      <fieldset data-units="all" <?= $perUnit ? 'hidden disabled' : '' ?>><?php $checklist(0); ?></fieldset>
      <?php if ($units > 1): ?>
        <fieldset data-units="each" <?= $perUnit ? '' : 'hidden disabled' ?>>
          <?php for ($unit = 1; $unit <= $units; $unit++): ?>
            <div data-unit-panel="<?= e($unit) ?>">
              <h2>Unit <?= e($unit) ?></h2>
              <?php $checklist($unit); ?>
            </div>
          <?php endfor; ?>
        </fieldset>
      <?php endif; ?>
      <?php $saveButton(4); ?>
    </details>

    <details class="card" id="s5" <?= $sectionOpen(5) ? 'open' : '' ?>>
      <summary>5. Photos</summary>
      <?php if ($row === null): ?>
        <p class="muted">Save section 1 first, then add photos.</p>
      <?php else: ?>
        <div id="photos" data-inspection="<?= e((int) $row['id']) ?>" data-limit="<?= e(photo_limit()) ?>">
          <?php foreach (PHOTO_CATEGORIES as $category): ?>
            <div data-category="<?= e($category) ?>">
              <h2><?= e(option_label('photo_category', $category)) ?></h2>
              <div class="photo-grid">
                <?php foreach ($photos[$category] as $photo) { $photoCard($photo); } ?>
              </div>
              <?php if ($canEditPhotos): ?>
                <div data-queue></div>
                <label class="button secondary">Add photos
                  <input type="file" class="offscreen" accept="image/*" multiple>
                </label>
              <?php elseif (!$photos[$category]): ?>
                <p class="muted">Not captured</p>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
          <?php if (!empty($photos['customer'])): // F08: sent by the customer; read-only, not in the report ?>
            <h2><?= e(option_label('photo_category', 'customer')) ?></h2>
            <div class="photo-grid">
              <?php foreach ($photos['customer'] as $photo): ?>
                <figure class="photo">
                  <img alt="Customer photo" loading="lazy" src="/photo.php?id=<?= e($photo['id']) ?>">
                  <figcaption><?= e($photo['caption']) ?></figcaption>
                </figure>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <?php if ($canEditPhotos): ?>
            <template id="photo-card"><?php $photoCard(null); ?></template>
            <div class="actions"><button type="button" id="photos-done">Continue</button></div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </details>

    <details class="card" id="s6" <?= $sectionOpen(6) ? 'open' : '' ?>>
      <summary>6. Remarks</summary>
      <?php
      $field('remarks', 'textarea', ['maxlength' => 2000]);
      $saveButton(6);
      ?>
    </details>

    <details class="card" id="s7" <?= $sectionOpen(7) ? 'open' : '' ?>>
      <summary>7. Inspector</summary>
      <label>Inspected By</label>
      <div><?= e($inspector['name']) ?></div>
      <label>Inspector Contact</label>
      <div><?= e(format_phone($inspector['phone'])) ?></div>
    </details>

  </fieldset>
  <input type="hidden" name="form_end" value="1">
</form>
<p class="actions">
  <?php if ($row !== null): ?><a class="button" href="/preview.php?id=<?= e((int) $row['id']) ?>">Preview report</a><?php endif; ?>
  <a class="button secondary" href="/index.php">Back to list</a>
</p>
<script src="/assets/form.js?v=<?= e(filemtime(APP_ROOT . '/public/assets/form.js')) ?>" defer></script>
<?php if ($canEditPhotos && $row !== null): ?>
  <script src="/assets/photos.js?v=<?= e(filemtime(APP_ROOT . '/public/assets/photos.js')) ?>" defer></script>
<?php endif;
layout_footer();
