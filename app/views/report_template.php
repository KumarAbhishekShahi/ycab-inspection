<?php
/**
 * F05: the one report layout, used by preview.php and the PDF. Included by report_html(),
 * which provides $data, $pdf, $photoSrc and $logoSrc. Tables only: Dompdf has no flex or grid.
 */
declare(strict_types=1);

$value = function (?string $v): string {
    return $v === null || $v === '' ? '<span class="missing">Not captured</span>' : nl2br(e($v), false);
};

/** Label/value pairs, two per row. */
$pairs = function (array $items) use ($value): void {
    ?>
    <table class="grid">
      <?php foreach (array_chunk($items, 2) as $pair): ?>
        <tr>
          <?php foreach ([0, 1] as $i): ?>
            <td><?php if (isset($pair[$i])): ?><span class="label"><?= e($pair[$i][0]) ?>:</span> <?= $value($pair[$i][1]) ?><?php endif; ?></td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
    </table>
    <?php
};

$footer = '<div class="footer">Yogan Solutions Pvt. Ltd. &middot; +91-124-4373790 | +91-8882915302<br>'
    . '4112, Basement, Ashok Road, DLF Phase-4, Gurugram<br>info@yogacleanair.com | www.yogacleanair.com</div>';
?>
<?php if ($pdf): ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
  @page { margin: 30pt 30pt 56pt 30pt; }
  body { margin: 0; }
  .footer { position: fixed; left: 0; right: 0; bottom: -40pt; font-family: "DejaVu Sans", sans-serif; }
</style>
<?php endif; ?>
<style>
  .report { font-family: "DejaVu Sans", sans-serif; font-size: 9.5pt; line-height: 1.35; color: #1f2937; background: #fff; }
  .report table { width: 100%; border-collapse: collapse; }
  .report td, .report th { vertical-align: top; text-align: left; padding: 3pt 4pt; }
  .report .head { border-bottom: 1.5pt solid #1d4ed8; margin-bottom: 8pt; }
  .report .head td { vertical-align: middle; }
  .report .logo { max-height: 42pt; max-width: 130pt; }
  .report .brand { font-weight: bold; font-size: 12pt; }
  .report h1 { font-size: 12.5pt; margin: 0; text-align: right; }
  .report h2 { font-size: 10.5pt; margin: 10pt 0 4pt; border-bottom: 0.5pt solid #cbd5e1; }
  .report .remote { font-style: italic; margin-bottom: 4pt; }
  .report .client { font-size: 11.5pt; font-weight: bold; }
  .report .right { text-align: right; }
  .report .label { color: #6b7280; }
  .report .grid td { width: 50%; }
  .report .summary { margin-top: 6pt; background: #f1f5f9; }
  .report .summary td { width: 25%; }
  .report .list th, .report .list td { border: 0.5pt solid #cbd5e1; }
  .report .list th { background: #f1f5f9; }
  .report .block { page-break-inside: avoid; }
  .report .photos { table-layout: fixed; }
  .report .photos td { width: 33.33%; text-align: center; }
  .report .caption { font-size: 8.5pt; color: #4b5563; }
  .report .missing { color: #9ca3af; font-style: italic; }
  .report .remarks { background: #f1f5f9; padding: 6pt 8pt; }
  .report .sign { margin-top: 12pt; page-break-inside: avoid; }
  .footer { text-align: right; font-size: 7.5pt; line-height: 1.25; color: #6b7280; }
  .report .footer { margin-top: 10pt; }
</style>
<?php if ($pdf): ?>
</head>
<body>
<?php echo $footer; /* must be a direct child of body to repeat on every page */ ?>
<?php endif; ?>
<div class="report">

  <table class="head">
    <tr>
      <td style="width:28%">
        <?php if ($logoSrc !== null): ?><img class="logo" src="<?= e($logoSrc) ?>" alt="YOGa Clean Air">
        <?php else: ?><span class="brand">YOGa Clean Air</span><?php endif; ?>
      </td>
      <td><h1>Inspection Report – YOGa Clean Air Bubble (Y-CAB)</h1></td>
    </tr>
  </table>

  <?php if ($data['remote']): ?>
    <div class="remote">Remote inspection based on customer-supplied information</div>
  <?php endif; ?>

  <table>
    <tr>
      <td style="width:62%">
        <div class="client"><?= $value($data['client']) ?></div>
        <div><?= $value($data['address']) ?></div>
        <div><span class="label">Contact:</span> <?= e($data['phone']) ?></div>
      </td>
      <td class="right"><?= e($data['when']) ?></td>
    </tr>
  </table>

  <table class="summary">
    <tr>
      <?php foreach ($data['summary'] as [$label, $v]): ?>
        <td><div class="label"><?= e($label) ?></div><?= $value($v) ?></td>
      <?php endforeach; ?>
    </tr>
  </table>

  <h2>Technical Site Assessment</h2>
  <?php $pairs($data['grid']); ?>

  <h2>Installation Requirements</h2>
  <?php $pairs($data['install']); ?>

  <h2>Materials</h2>
  <?php if (!$data['materials']): ?>
    <div><?= $value(null) ?></div>
  <?php else: ?>
    <table class="list">
      <tr><th style="width:50%">Item</th><th style="width:20%">Qty</th><th>Size</th></tr>
      <?php foreach ($data['materials'] as $group): ?>
        <?php if ($group['title'] !== null): ?><tr><th colspan="3"><?= e($group['title']) ?></th></tr><?php endif; ?>
        <?php foreach ($group['lines'] as [$item, $qty, $size]): ?>
          <tr><td><?= e($item) ?></td><td><?= e($qty) ?></td><td><?= e($size === '' ? '–' : $size) ?></td></tr>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>

  <?php foreach ($data['photos'] as $category => $photos): ?>
    <?php if (!$photos) { continue; } ?>
    <?php foreach (array_chunk($photos, 3) as $n => $three): ?>
      <div class="block">
        <?php if ($n === 0): ?><h2><?= e(option_label('photo_category', $category)) ?></h2><?php endif; ?>
        <table class="photos">
          <tr>
            <?php foreach ([0, 1, 2] as $i): ?>
              <td>
                <?php if (isset($three[$i])): $photo = $three[$i]; ?>
                  <img src="<?= e($photoSrc($photo)) ?>" alt="Inspection photo" style="width:<?= e($photo['box'][0]) ?>pt;height:<?= e($photo['box'][1]) ?>pt">
                  <div class="caption"><?= e($photo['text']) ?></div>
                <?php endif; ?>
              </td>
            <?php endforeach; ?>
          </tr>
        </table>
      </div>
    <?php endforeach; ?>
  <?php endforeach; ?>

  <h2>Remarks</h2>
  <div class="remarks"><?= $value($data['remarks']) ?></div>

  <div class="sign">
    <span class="label">Inspected by:</span> <?= $value($data['inspector'][0]) ?> · <?= e($data['inspector'][1]) ?>
  </div>

  <?php if (!$pdf) { echo $footer; } ?>
</div>
<?php if ($pdf): ?>
</body>
</html>
<?php endif;
