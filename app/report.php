<?php
declare(strict_types=1);

/* F05: report data, PDF versions and share links. Needs inspections.php and lib/images.php. */

require_once __DIR__ . '/status.php';

/** Stages in which the form can still be changed. */
const REPORT_EDITABLE = [...STAGE_PRE_REPORT, 'submitted'];
const REPORT_PHOTO_BOX = [160, 140]; // max photo size on the page, in pt

function report_value(mixed $v): ?string
{
    return $v === null || $v === '' ? null : (string) $v;
}

/** Everything the template prints, for both preview and PDF. lat/lng are deliberately left out (F02 AC-4). */
function report_data(array $row): array
{
    $id = (int) $row['id'];
    $code = fn (string $field): ?string => report_value($row[$field]) === null ? null : option_label($field, (string) $row[$field]);
    $yesNo = fn (string $field): ?string => report_value($row[$field]) === null ? null : option_label('yes_no', (string) $row[$field]);
    $area = fn (string $field): ?string => report_value($row[$field]) === null ? null : $row[$field] . ' sq ft';

    $grid = [];
    foreach (INSPECTION_SECTIONS[3] as $field => $label) {
        $grid[] = [$label, $code($field)];
    }

    $cutting = array_filter(explode(',', (string) $row['cutting']), 'strlen');
    $install = [
        ['Installation Type', $code('installation_type')],
        ['Mounting Type', $code('mounting_type')],
        ['Cutting Requirement', $cutting ? implode(', ', array_map(fn ($c) => option_label('cutting', $c), $cutting)) : null],
        ['Glass Replacement Required', $yesNo('glass_replacement')],
    ];
    if ((string) $row['glass_replacement'] === '1') {
        $install[] = ['Glass Type', $code('glass_type')];
    }
    $install[] = ['Custom Grill Required', $yesNo('custom_grill')];
    $install[] = ['Ducting Required', $yesNo('ducting_required')];
    if ((string) $row['ducting_required'] === '1') {
        $install[] = ['Ducting Type', $code('ducting_type')];
    }
    $delivery = report_value($row['glass_delivery_date']);
    $install[] = ['Glass delivery date', $delivery === null ? null : date('j M Y', strtotime($delivery))];
    $now = report_value($row['units_now']);
    $install[] = ['Units to install now', $now === null ? null : $now . (report_value($row['units']) === null ? '' : ' of ' . $row['units'])];
    $install[] = ['Additional Requirements', report_value($row['additional_requirements'])];

    $units = (int) $row['units'];
    $materials = [];
    foreach (inspection_materials_load($id) as $unit => $items) {
        $title = $unit ? 'Unit ' . $unit : ($units > 1 ? 'All units' : null);
        foreach ($items as $item => $line) {
            $def = options('materials')[$item] ?? ['label' => $item, 'unit' => ''];
            $materials[$unit]['title'] = $title;
            $materials[$unit]['lines'][] = [$def['label'], trim($line['qty'] . ' ' . $def['unit']), $line['size']];
        }
    }
    ksort($materials);

    $photos = array_fill_keys(PHOTO_CATEGORIES, []);
    $stmt = db()->prepare('SELECT id, category, unit_no, file_path, caption, width, height FROM photos WHERE inspection_id = ? ORDER BY sort, id');
    $stmt->execute([$id]);
    foreach ($stmt as $photo) {
        if (!isset($photos[$photo['category']])) {
            continue;
        }
        $w = max(1, (int) $photo['width']);
        $h = max(1, (int) $photo['height']);
        $scale = min(REPORT_PHOTO_BOX[0] / $w, REPORT_PHOTO_BOX[1] / $h);
        $photo['box'] = [(int) round($w * $scale), (int) round($h * $scale)];
        $unit = $units > 1 && (int) $photo['unit_no'] > 0 ? 'Unit ' . $photo['unit_no'] : '';
        $photo['text'] = implode(' · ', array_filter([(string) $photo['caption'], $unit], 'strlen'));
        $photos[$photo['category']][] = $photo;
    }

    $stmt = db()->prepare('SELECT name, phone FROM users WHERE id = ?');
    $stmt->execute([$row['inspector_id']]);
    $inspector = $stmt->fetch() ?: ['name' => null, 'phone' => null];

    return [
        'client'    => report_value($row['client_name']),
        'address'   => report_value($row['site_address']),
        'phone'     => format_phone($row['contact_phone']),
        'when'      => fmt_datetime($row['inspected_at']),
        'summary'   => [
            ['Location PIN', report_value($row['pin'])],
            ['Total Area at Site', $area('total_area')],
            ['Area to Cover', $area('area_to_cover')],
            ['Total Recommended Units', report_value($row['units'])],
        ],
        'grid'      => $grid,
        'install'   => $install,
        'materials' => $materials,
        'photos'    => $photos,
        'remarks'   => report_value($row['remarks']),
        'remote'    => ($row['source'] ?? '') === 'remote',
        'inspector' => [report_value($inspector['name']), format_phone($inspector['phone'])],
    ];
}

/** $photoSrc maps a photo row to its image source: an URL in the preview, a file in the PDF. */
function report_html(array $data, bool $pdf, callable $photoSrc): string
{
    $logo = APP_ROOT . '/public/assets/brand/logo.png';
    $logoSrc = is_file($logo) ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($logo)) : null;
    ob_start();
    require APP_ROOT . '/app/views/report_template.php';
    return (string) ob_get_clean();
}

/** F07: a later stage keeps "Generate new version" once it has a report. */
function report_can_generate(array $row): bool
{
    return in_array($row['status'], REPORT_EDITABLE, true) || (int) $row['pdf_version'] > 0;
}

/** What still stops "Confirm & generate"; empty when ready. */
function report_blockers(array $row): array
{
    $required = [];
    foreach (INSPECTION_SECTIONS as $fields) {
        $required = array_merge($required, array_keys($fields));
    }
    $values = inspection_to_form($row);
    $errors = inspections_validate($values, array_diff($required, INSPECTION_OPTIONAL));

    $labels = array_replace(...INSPECTION_SECTIONS);
    $blockers = [];
    foreach ($errors as $field => $message) {
        $blockers[] = $labels[$field] . ': ' . $message;
    }
    if (inspection_materials_validate(inspection_materials_load((int) $row['id']))) {
        $blockers[] = 'Materials: a quantity or size is missing.';
    }
    foreach (photos_missing((int) $row['id']) as $category) {
        $blockers[] = $category . ': add at least one photo.';
    }
    return $blockers;
}

function report_file_name(array $row, int $version): string
{
    $client = trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', (string) $row['client_name']), '-');
    $date = $row['inspected_at'] ? substr($row['inspected_at'], 0, 10) : date('Y-m-d');
    return sprintf(
        'YCAB_Inspection_%s_%s_%s_v%d.pdf',
        substr($client, 0, 40) ?: 'Client',
        preg_match('/^\d{6}$/', (string) $row['pin']) ? $row['pin'] : 'NOPIN',
        str_replace('-', '', $date),
        $version
    );
}

function report_render_pdf(array $data): string
{
    require_once APP_ROOT . '/vendor/autoload.php';
    $tmp = photo_full_path('tmp');
    if (!is_dir($tmp) && !@mkdir($tmp, 0750, true) && !is_dir($tmp)) {
        throw new RuntimeException('Cannot create the temporary folder.');
    }
    $options = new Dompdf\Options();
    $options->setChroot([photo_full_path('photos')]);
    $options->setIsRemoteEnabled(false);
    $options->setTempDir($tmp);
    $options->setFontCache($tmp);
    $options->setDefaultFont('DejaVu Sans');

    $dompdf = new Dompdf\Dompdf($options);
    $dompdf->loadHtml(report_html($data, true, fn (array $p): string => photo_full_path($p['file_path'])), 'UTF-8');
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    return (string) $dompdf->output();
}

/**
 * Saves the next PDF version; before the first report it also moves the stage to Inspected. $seen is the version the user
 * was looking at, so a double tap or a second tab does not create two.
 */
function report_generate(int $id, int $userId, int $seen): void
{
    $lock = 'ycab_report_' . $id;
    $got = db()->prepare('SELECT GET_LOCK(?, 10)');
    $got->execute([$lock]);
    if ((int) $got->fetchColumn() !== 1) {
        throw new RuntimeException('The report is already being generated.');
    }
    try {
        $stmt = db()->prepare('SELECT * FROM inspections WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ((int) $row['pdf_version'] !== $seen) {
            return;
        }
        @set_time_limit(60);
        $version = $seen + 1;
        $relative = 'pdf/' . $id . '/' . report_file_name($row, $version);
        $path = photo_full_path($relative);
        if (!is_dir(dirname($path)) && !@mkdir(dirname($path), 0750, true) && !is_dir(dirname($path))) {
            throw new RuntimeException('Cannot create the report folder.');
        }
        $pdf = report_render_pdf(report_data($row));
        if (file_put_contents($path, $pdf) !== strlen($pdf)) {
            @unlink($path);
            throw new RuntimeException('Cannot save the report.');
        }
        db()->beginTransaction();
        try {
            // Read the stage again: it may have been changed while the PDF was being made.
            $stmt = db()->prepare('SELECT status FROM inspections WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            $from = (string) $stmt->fetchColumn();
            $to = in_array($from, STAGE_PRE_REPORT, true) ? 'submitted' : $from;
            db()->prepare('UPDATE inspections SET pdf_path = ?, pdf_version = ?, status = ?, submitted_at = COALESCE(submitted_at, ?) WHERE id = ?')
                ->execute([$relative, $version, $to, date('Y-m-d H:i:s'), $id]);
            if ($to !== $from) {
                stage_history_add($id, $from, $to, $userId);
            }
            db()->commit();
        } catch (Throwable $ex) {
            db()->rollBack();
            throw $ex;
        }
        audit('finalise', $userId, 'inspection', $id, $row['code'] . ' v' . $version);
    } finally {
        db()->prepare('SELECT RELEASE_LOCK(?)')->execute([$lock]);
    }
}

/** Absolute path of one stored version, or null. */
function report_version_path(array $row, int $version): ?string
{
    if ($version === (int) $row['pdf_version']) {
        $path = photo_full_path((string) $row['pdf_path']);
    } else {
        // The name carries client, PIN and date, which may have changed since that version.
        $path = glob(photo_full_path('pdf/' . (int) $row['id']) . '/*_v' . $version . '.pdf')[0] ?? '';
    }
    return $version >= 1 && is_file($path) ? $path : null;
}

function report_send(string $path): never
{
    session_write_close();
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . basename($path) . '"');
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    readfile($path);
    exit;
}

function report_share_days(): int
{
    return (int) config('share_link_days', 14);
}

/** New expiring public link. Only the token's hash is stored. */
function report_share_url(int $id, int $userId): string
{
    $token = bin2hex(random_bytes(32));
    db()->prepare("INSERT INTO share_links (token_hash, inspection_id, purpose, expires_at, created_by) VALUES (?, ?, 'report', ?, ?)")
        ->execute([hash('sha256', $token), $id, date('Y-m-d H:i:s', strtotime('+' . report_share_days() . ' days')), $userId]);
    audit('share_create', $userId, 'inspection', $id);
    return rtrim((string) config('base_url'), '/') . '/r.php?t=' . $token;
}
