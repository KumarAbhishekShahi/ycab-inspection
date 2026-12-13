<?php
declare(strict_types=1);

/* F01: validate, save and load inspections. Form values are strings keyed by field name. */

require_once __DIR__ . '/status.php';

/** Form sections that save data (7 is read-only) => field => label. */
const INSPECTION_SECTIONS = [
    1 => [
        'client_name'     => 'Client / Company Name',
        'site_address'    => 'Site Address',
        'persons_met'     => 'Person(s) Met',
        'contact_phone'   => 'Contact Number',
        'inspection_date' => 'Inspection Date',
        'inspection_time' => 'Inspection Time',
        'pin'             => 'Location PIN',
    ],
    2 => [
        'total_area'    => 'Total Area at Site (sq ft)',
        'area_to_cover' => 'Area to Cover (sq ft)',
        'units'         => 'Total Recommended Units',
    ],
    3 => [
        'building_type' => 'Building Type',
        'sealing'       => 'Sealing',
        'dampness'      => 'Dampness',
        'leakages'      => 'Leakages',
        'ac_type'       => 'AC Type',
        'fresh_air'     => 'Fresh Air Provision',
        'site_type'     => 'Site Type',
        'building'      => 'Building',
        'outside_air'   => 'Outside Air',
    ],
    4 => [
        'installation_type'       => 'Installation Type',
        'mounting_type'           => 'Mounting Type',
        'cutting'                 => 'Cutting Requirement',
        'glass_replacement'       => 'Glass Replacement Required',
        'glass_type'              => 'Glass Type',
        'custom_grill'            => 'Custom Grill Required',
        'ducting_required'        => 'Ducting Required',
        'ducting_type'            => 'Ducting Type',
        'additional_requirements' => 'Additional Requirements',
        'glass_delivery_date'     => 'Glass delivery date',
        'units_now'               => 'Units to install now',
    ],
    6 => ['remarks' => 'Remarks'],
];

const INSPECTION_OPTIONAL = ['persons_met', 'remarks', 'additional_requirements', 'glass_delivery_date', 'units_now'];

/** Field asked only when another field is "Yes". */
const INSPECTION_CONDITIONAL = ['glass_type' => 'glass_replacement', 'ducting_type' => 'ducting_required'];

function normalise_phone(string $phone): string
{
    $phone = (string) preg_replace('/[\s\-()]+/', '', $phone);
    return (string) preg_replace('/^(\+91|91(?=\d{10}$))/', '', $phone);
}

function format_phone(?string $phone): string
{
    if ($phone === null || $phone === '') {
        return 'Not captured';
    }
    return preg_match('/^\d{10}$/', $phone) ? '+91 ' . substr($phone, 0, 5) . ' ' . substr($phone, 5) : $phone;
}

/** Cleaned values from a POST. */
function inspection_from_post(array $post): array
{
    $cutting = is_array($post['cutting'] ?? null) ? array_filter($post['cutting'], 'is_string') : [];
    $post['cutting'] = implode(',', array_unique($cutting));

    $values = [];
    foreach (INSPECTION_SECTIONS as $fields) {
        foreach (array_keys($fields) as $field) {
            $values[$field] = str_replace("\r\n", "\n", input($post, $field));
        }
    }
    $values['contact_phone']   = normalise_phone($values['contact_phone']);
    $values['pin']             = (string) preg_replace('/\s+/', '', $values['pin']);
    $values['inspection_time'] = (string) preg_replace('/^(\d\d:\d\d):\d\d$/', '$1', $values['inspection_time']);
    foreach (INSPECTION_CONDITIONAL as $field => $parent) {
        if ($values[$parent] !== '1') {
            $values[$field] = '';
        }
    }
    $values['same_for_all_units'] = input($post, 'same_for_all_units') === '0' ? '0' : '1';
    [$values['lat'], $values['lng']] = inspection_coordinates(input($post, 'lat'), input($post, 'lng'));
    return $values;
}

/** Hidden fields filled by "Use my location": [lat, lng], or two empty strings if unusable. */
function inspection_coordinates(string $lat, string $lng): array
{
    if (!is_numeric($lat) || !is_numeric($lng) || abs((float) $lat) > 90 || abs((float) $lng) > 180) {
        return ['', ''];
    }
    return [sprintf('%.6F', (float) $lat), sprintf('%.6F', (float) $lng)];
}

/** Values to show for a stored row, or a blank form with date and time set to now (null). */
function inspection_to_form(?array $row): array
{
    $values = [];
    foreach (INSPECTION_SECTIONS as $fields) {
        foreach (array_keys($fields) as $field) {
            $values[$field] = (string) ($row[$field] ?? '');
        }
    }
    $values['same_for_all_units'] = (string) ($row['same_for_all_units'] ?? '1');
    $values['lat'] = (string) ($row['lat'] ?? '');
    $values['lng'] = (string) ($row['lng'] ?? '');
    if ($row === null) {
        $now = time() - time() % 300;
        $values['inspection_date'] = date('Y-m-d', $now);
        $values['inspection_time'] = date('H:i', $now);
    } elseif (!empty($row['inspected_at'])) {
        $values['inspection_date'] = substr($row['inspected_at'], 0, 10);
        $values['inspection_time'] = substr($row['inspected_at'], 11, 5);
    }
    return $values;
}

/** $required lists fields that must not be empty. Filled fields are always checked. */
function inspections_validate(array $values, array $required): array
{
    $errors = [];
    $whole = fn (string $v, int $min, int $max): bool => ctype_digit($v) && (int) $v >= $min && (int) $v <= $max;
    $length = fn (string $v, int $min, int $max): bool => mb_strlen($v) >= $min && mb_strlen($v) <= $max;

    foreach (INSPECTION_SECTIONS as $section => $fields) {
        foreach ($fields as $field => $label) {
            $v = $values[$field] ?? '';
            $asked = !isset(INSPECTION_CONDITIONAL[$field]) || ($values[INSPECTION_CONDITIONAL[$field]] ?? '') === '1';
            if ($v === '') {
                if ($asked && in_array($field, $required, true)) {
                    $errors[$field] = ($section === 3 || $section === 4 ? 'Choose ' : 'Enter ') . $label . '.';
                }
                continue;
            }
            $error = match ($field) {
                'client_name'     => $length($v, 2, 120) ? null : 'Use 2 to 120 characters.',
                'site_address'    => $length($v, 1, 500) ? null : 'Use up to 500 characters.',
                'persons_met'     => $length($v, 1, 200) ? null : 'Use up to 200 characters.',
                'remarks'         => $length($v, 1, 2000) ? null : 'Use up to 2000 characters.',
                'contact_phone'   => preg_match('/^[6-9]\d{9}$/D', $v) ? null : 'Enter a 10-digit Indian mobile number.',
                'pin'             => preg_match('/^[1-9]\d{5}$/D', $v) ? null : 'Enter a 6-digit PIN code.',
                'inspection_date' => inspection_date_error($v),
                'inspection_time' => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $v) ? null : 'Enter a valid time.',
                'total_area'      => $whole($v, 50, 100000) ? null : 'Enter a whole number from 50 to 100000.',
                'area_to_cover'   => $whole($v, 1, 100000) ? null : 'Enter a whole number from 1 to 100000.',
                'units'           => $whole($v, 1, 50) ? null : 'Enter a whole number from 1 to 50.',
                'units_now'       => $whole($v, 1, inspection_unit_count($values)) ? null
                    : 'Enter a number from 1 to ' . inspection_unit_count($values) . ' (total units).',
                'cutting'         => inspection_cutting_error($v),
                'glass_replacement', 'custom_grill', 'ducting_required'
                                  => isset(options('yes_no')[$v]) ? null : 'Choose Yes or No.',
                'glass_delivery_date' => inspection_is_date($v) ? null : 'Enter a valid date.',
                'additional_requirements' => $length($v, 1, 2000) ? null : 'Use up to 2000 characters.',
                default           => isset(options($field)[$v]) ? null : 'Choose a value from the list.',
            };
            if ($error !== null) {
                $errors[$field] = $error;
            }
        }
    }

    $total = $values['total_area'] ?? '';
    $cover = $values['area_to_cover'] ?? '';
    if (!isset($errors['total_area']) && !isset($errors['area_to_cover']) && $total !== '' && $cover !== ''
        && (int) $cover > (int) $total) {
        $errors['area_to_cover'] = 'Area to Cover cannot be more than Total Area (' . (int) $total . ' sq ft).';
    }
    return $errors;
}

function inspection_is_date(string $v): bool
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
    return $date && $date->format('Y-m-d') === $v && $v >= '2000-01-01';
}

/** Total recommended units as entered in section 2; 1 until it is valid. */
function inspection_unit_count(array $values): int
{
    $units = $values['units'] ?? '';
    return ctype_digit($units) && (int) $units >= 1 && (int) $units <= 50 ? (int) $units : 1;
}

function inspection_cutting_error(string $v): ?string
{
    $codes = explode(',', $v);
    if (array_diff($codes, array_keys(options('cutting')))) {
        return 'Choose a value from the list.';
    }
    return count($codes) > 1 && in_array('none', $codes, true) ? '"None" cannot be combined with other choices.' : null;
}

function inspection_date_error(string $v): ?string
{
    if (!inspection_is_date($v)) {
        return 'Enter a valid date.';
    }
    return $v > date('Y-m-d') ? 'Inspection date cannot be in the future.' : null;
}

/** Column => value for a set of valid form values; empty becomes NULL. */
function inspection_columns(array $values): array
{
    $date = $values['inspection_date'];
    $time = $values['inspection_time'];
    unset($values['inspection_date'], $values['inspection_time']);

    $columns = array_map(fn (string $v): ?string => $v === '' ? null : $v, $values);
    // Never invent midnight: both parts or nothing.
    $columns['inspected_at'] = $date !== '' && $time !== '' ? "$date $time:00" : null;
    return $columns;
}

/** First save: assigns the next YCAB-YYYY-NNNN code. Returns [id, code]. */
function inspection_create(array $columns, int $userId): array
{
    if ((int) db()->query("SELECT GET_LOCK('ycab_code', 10)")->fetchColumn() !== 1) {
        throw new RuntimeException('Could not reserve an inspection code.');
    }
    try {
        $prefix = 'YCAB-' . date('Y') . '-';
        $stmt = db()->prepare('SELECT MAX(CAST(SUBSTRING(code, ?) AS UNSIGNED)) FROM inspections WHERE code LIKE ?');
        $stmt->execute([strlen($prefix) + 1, $prefix . '%']);
        $code = $prefix . sprintf('%04d', (int) $stmt->fetchColumn() + 1);

        $columns += ['code' => $code, 'status' => 'draft', 'inspector_id' => $userId, 'created_by' => $userId];
        $names = array_keys($columns); // from INSPECTION_SECTIONS and above, never from the request
        db()->prepare('INSERT INTO inspections (' . implode(', ', $names) . ') VALUES (' . implode(', ', array_fill(0, count($names), '?')) . ')')
            ->execute(array_values($columns));
        $id = (int) db()->lastInsertId();
        stage_history_add($id, null, 'draft', $userId);
        return [$id, $code];
    } finally {
        db()->query("SELECT RELEASE_LOCK('ycab_code')");
    }
}

function inspection_update(int $id, array $columns): void
{
    $set = implode(', ', array_map(fn (string $name): string => "$name = ?", array_keys($columns)));
    db()->prepare("UPDATE inspections SET $set WHERE id = ?")->execute([...array_values($columns), $id]);
}

/* Materials: [unit_no => [item code => ['qty' => string, 'size' => string]]], only ticked items. */

function inspection_materials_from_post(array $post, array $values): array
{
    $posted = is_array($post['m'] ?? null) ? $post['m'] : [];
    $units = inspection_unit_count($values);
    $same = $values['same_for_all_units'] === '1';

    if ($units === 1) {
        // Units just went down to 1 from a per-unit list: keep the first unit's items.
        $sources = [0 => !$same && isset($posted[1]) ? $posted[1] : ($posted[0] ?? [])];
    } elseif ($same) {
        $sources = [0 => $posted[0] ?? []];
    } else {
        $sources = [];
        for ($unit = 1; $unit <= $units; $unit++) {
            $sources[$unit] = $posted[$unit] ?? [];
        }
    }

    $materials = [];
    foreach ($sources as $unit => $items) {
        foreach (options('materials') as $code => $item) {
            $line = is_array($items) ? ($items[$code] ?? null) : null;
            if (is_array($line) && input($line, 'on') === '1') {
                $materials[$unit][$code] = ['qty' => input($line, 'qty'), 'size' => $item['has_size'] ? input($line, 'size') : ''];
            }
        }
    }
    return $materials;
}

/** Errors keyed "m-<unit>-<code>-qty|size". */
function inspection_materials_validate(array $materials): array
{
    $errors = [];
    foreach ($materials as $unit => $items) {
        foreach ($items as $code => $line) {
            $key = "m-$unit-$code-";
            if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/D', $line['qty']) || (float) $line['qty'] <= 0) {
                $errors[$key . 'qty'] = 'Enter a quantity above 0.';
            }
            if (options('materials')[$code]['has_size']) {
                if ($line['size'] === '') {
                    $errors[$key . 'size'] = 'Enter the size.';
                } elseif (mb_strlen($line['size']) > 50) {
                    $errors[$key . 'size'] = 'Use up to 50 characters.';
                }
            }
        }
    }
    return $errors;
}

function inspection_materials_load(int $id): array
{
    $stmt = db()->prepare('SELECT unit_no, item_code, qty, size FROM inspection_materials WHERE inspection_id = ? ORDER BY id');
    $stmt->execute([$id]);
    $materials = [];
    foreach ($stmt as $line) {
        $materials[(int) $line['unit_no']][$line['item_code']] = [
            'qty'  => (string) preg_replace('/\.?0+$/', '', (string) $line['qty']),
            'size' => (string) $line['size'],
        ];
    }
    return $materials;
}

/** Replaces the stored list in one transaction. */
function inspection_materials_save(int $id, array $materials): void
{
    db()->beginTransaction();
    try {
        db()->prepare('DELETE FROM inspection_materials WHERE inspection_id = ?')->execute([$id]);
        $insert = db()->prepare('INSERT INTO inspection_materials (inspection_id, unit_no, item_code, qty, size) VALUES (?, ?, ?, ?, ?)');
        foreach ($materials as $unit => $items) {
            foreach ($items as $code => $line) {
                $insert->execute([$id, $unit, $code, $line['qty'], $line['size'] ?: null]);
            }
        }
        db()->commit();
    } catch (Throwable $ex) {
        db()->rollBack();
        throw $ex;
    }
}
