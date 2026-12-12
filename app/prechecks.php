<?php
declare(strict_types=1);

/* F08: public pre-check (no login) and its triage. Needs lib/auth.php, inspections.php, lib/images.php. */

const PC_CONSENT_VERSION = '2026-12-v1'; // change together with PC_CONSENT_TEXT
const PC_CONSENT_TEXT = 'I agree that YOGa Clean Air (Yogan Solutions Pvt. Ltd.) may use these details and photos '
    . 'to assess the site and contact me. I am the owner, or I have permission to share them. '
    . 'I can ask for them to be deleted.';
const PC_MIN_SECONDS = 10;
const PC_MAX_PER_IP_HOUR = 5;
const PC_MAX_PER_MOBILE_DAY = 3;
const PC_MAX_UPLOADS_PER_IP_HOUR = 40; // photos arrive before the form is sent, so they are capped too
const PC_STAFF = ['admin', 'office']; // decide, convert, create links

/** Choice field => option group. */
const PC_CHOICES = [
    'submitter_role' => 'pc_role', 'property_type' => 'pc_property_type', 'site_status' => 'site_type',
    'rooms' => 'pc_rooms', 'area_band' => 'pc_area_band', 'vent_point' => 'pc_vent_point', 'glass_type' => 'pc_glass',
    'near_pollution' => 'pc_yes_no_dk', 'ac_type' => 'pc_ac', 'society_permission' => 'pc_permission',
];
const PC_FIELDS = ['name', 'mobile', 'submitter_role', 'pin', 'society', 'property_type', 'site_status', 'rooms',
    'area_band', 'vent_point', 'glass_type', 'near_pollution', 'ac_type', 'society_permission', 'video_link', 'best_time'];

function precheck_from_post(array $post): array
{
    $values = [];
    foreach (PC_FIELDS as $field) {
        $values[$field] = input($post, $field);
    }
    $values['mobile']  = normalise_phone($values['mobile']);
    $values['pin']     = (string) preg_replace('/\s+/', '', $values['pin']);
    $values['consent'] = input($post, 'consent') === '1' ? '1' : '';
    return $values;
}

/** field => message. */
function precheck_validate(array $v): array
{
    $errors = [];
    if (mb_strlen($v['name']) < 2 || mb_strlen($v['name']) > 120) {
        $errors['name'] = 'Please enter your name.';
    }
    if (!preg_match('/^[6-9]\d{9}$/D', $v['mobile'])) {
        $errors['mobile'] = 'Please enter a 10-digit mobile number.';
    }
    if (!preg_match('/^[1-9]\d{5}$/D', $v['pin'])) {
        $errors['pin'] = 'Please enter the 6-digit PIN code.';
    }
    foreach (PC_CHOICES as $field => $group) {
        $required = in_array($field, ['property_type', 'rooms', 'vent_point'], true);
        if (($v[$field] === '' && $required) || ($v[$field] !== '' && !isset(options($group)[$v[$field]]))) {
            $errors[$field] = 'Please choose one.';
        }
    }
    foreach (['society' => 120, 'best_time' => 60] as $field => $max) {
        if (mb_strlen($v[$field]) > $max) {
            $errors[$field] = "Please use up to $max characters.";
        }
    }
    $link = $v['video_link'];
    if ($link !== '' && (mb_strlen($link) > 300 || !str_starts_with($link, 'https://') || !filter_var($link, FILTER_VALIDATE_URL))) {
        $errors['video_link'] = 'Please paste a link that starts with https://';
    }
    if ($v['consent'] !== '1') {
        $errors['consent'] = 'Please tick the box so we can use these details.';
    }
    return $errors;
}

/**
 * CR-0001 triage rules. A suggestion only; staff decide. $a: form values plus 'photos' (count).
 * @return array{decision: string, reasons: list<string>}
 */
function precheck_suggest(array $a): array
{
    $is = fn (string $key, string ...$values): bool => in_array((string) ($a[$key] ?? ''), $values, true);
    $rooms = (int) ($a['rooms'] ?? 0);

    $visit = array_keys(array_filter([
        'Only an outside wall (core cut)'                      => $is('vent_point', 'wall'),
        'Fixed glass'                                          => $is('vent_point', 'fixed'),
        'Toughened glass'                                      => $is('glass_type', 'toughened'),
        'Central / VRV ducted AC'                              => $is('ac_type', 'central'),
        'Under construction'                                   => $is('site_status', 'construction'),
        'Office'                                               => $is('property_type', 'office'),
        'Farmhouse or villa with more than 4 rooms'            => $is('property_type', 'farmhouse', 'villa') && $rooms > 4,
        'Outside air near exhaust, DG set, garbage or traffic' => $is('near_pollution', 'yes'),
        'Society permission needs to be checked'               => $is('society_permission', 'need_check'),
    ]));
    if ($visit) {
        return ['decision' => 'site_visit', 'reasons' => $visit];
    }

    // A remote quote needs every one of these confirmed. "Don't know" does not count.
    $missing = array_keys(array_filter([
        'No openable window, grill or balcony confirmed' => !$is('vent_point', 'openable', 'grill', 'balcony'),
        'Window glass not confirmed as normal'           => $is('vent_point', 'openable') && !$is('glass_type', 'normal'),
        'Pollution source outside not ruled out'         => !$is('near_pollution', 'no'),
        'Not confirmed as a lived-in (Living) site'      => !$is('site_status', 'living'),
        'More than 4 rooms'                              => $rooms < 1 || $rooms > 4,
        'Fewer than 2 photos'                            => (int) ($a['photos'] ?? 0) < 2,
        'Society permission not confirmed'               => !$is('society_permission', 'not_needed', 'have'),
    ]));
    if ($missing) {
        return ['decision' => 'video_call', 'reasons' => $missing];
    }
    return ['decision' => 'remote_quote', 'reasons' => ['Window, grill or balcony available, normal glass, no pollution source, '
        . 'lived-in, up to 4 rooms, photos received, permission in place. Check on installation day.']];
}

function precheck_ip_hash(): string
{
    return hash_hmac('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? ''), (string) config('health_key'));
}

/** Starts a form session. The random key is also the form's token; the last 5 are kept. */
function precheck_form_new(): string
{
    $key = bin2hex(random_bytes(16));
    $forms = array_slice($_SESSION['pc'] ?? [], -4, null, true);
    $_SESSION['pc'] = $forms + [$key => ['at' => time(), 'photos' => [], 'done' => false]];
    return $key;
}

/** Removes photos uploaded to forms that were never sent. */
function precheck_tmp_cleanup(): void
{
    foreach (glob(photo_full_path('photos/precheck-tmp') . '/*.jpg') ?: [] as $file) {
        if ((int) @filemtime($file) < time() - 86400) {
            @unlink($file);
        }
    }
}

/** Counts one photo upload for this IP; false when over the hourly cap. */
function precheck_upload_allowed(): bool
{
    $dir = photo_full_path('ratelimit');
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $file = @fopen($dir . '/pcup-' . precheck_ip_hash(), 'c+');
    if (!$file || !flock($file, LOCK_EX)) {
        error_log('precheck_upload_allowed: cannot lock the counter file');
        return false;
    }
    $recent = array_filter(explode(' ', (string) stream_get_contents($file)), fn (string $t): bool => (int) $t > time() - 3600);
    $allowed = count($recent) < PC_MAX_UPLOADS_PER_IP_HOUR;
    if ($allowed) {
        $recent[] = time();
        ftruncate($file, 0);
        rewind($file);
        fwrite($file, implode(' ', $recent));
    }
    fclose($file);
    return $allowed;
}

/** The usable personal link for a raw token, or null when unknown, expired or used. */
function precheck_link(string $token): ?array
{
    $stmt = db()->prepare("SELECT id, prefill_name, prefill_mobile FROM share_links
                            WHERE token_hash = ? AND purpose = 'precheck' AND used_at IS NULL AND expires_at > NOW()");
    $stmt->execute([hash('sha256', $token)]);
    return $stmt->fetch() ?: null;
}

/** Returns the URL. Only the hash of the token is stored, so it cannot be shown again. */
function precheck_link_create(string $name, string $mobile, int $userId): string
{
    $token = bin2hex(random_bytes(16));
    $expires = date('Y-m-d H:i:s', strtotime('+' . max(1, (int) config('share_link_days', 14)) . ' days'));
    db()->prepare("INSERT INTO share_links (token_hash, purpose, expires_at, created_by, prefill_name, prefill_mobile)
                   VALUES (?, 'precheck', ?, ?, ?, ?)")
        ->execute([hash('sha256', $token), $expires, $userId, $name, $mobile]);
    audit('precheck_link_create', $userId, 'share_link', (int) db()->lastInsertId());
    return rtrim((string) config('base_url'), '/') . '/check/' . $token;
}

/**
 * Stores a validated submission. $photos: slot => photo_store() result from the form session.
 * Returns [id, code, decision], or a message for the customer when a limit or the link refuses it.
 */
function precheck_save(array $values, array $photos, string $ref, ?int $linkId): array|string
{
    $later = 'We have already received several requests from you. Please try again later or message us on WhatsApp.';
    if ((int) db()->query("SELECT GET_LOCK('ycab_pc_code', 10)")->fetchColumn() !== 1) {
        return 'We are busy right now. Please try again in a minute.';
    }
    $moved = [];
    try {
        $ip = precheck_ip_hash();
        $stmt = db()->prepare('SELECT COUNT(*) FROM prechecks WHERE ip_hash = ? AND created_at > NOW() - INTERVAL 1 HOUR');
        $stmt->execute([$ip]);
        if ((int) $stmt->fetchColumn() >= PC_MAX_PER_IP_HOUR) {
            return $later;
        }
        $stmt = db()->prepare('SELECT COUNT(*) FROM prechecks WHERE mobile = ? AND created_at >= CURDATE()');
        $stmt->execute([$values['mobile']]);
        if ((int) $stmt->fetchColumn() >= PC_MAX_PER_MOBILE_DAY) {
            return $later;
        }

        db()->beginTransaction();
        if ($linkId !== null) {
            $claim = db()->prepare('UPDATE share_links SET used_at = NOW() WHERE id = ? AND used_at IS NULL AND expires_at > NOW()');
            $claim->execute([$linkId]);
            if ($claim->rowCount() !== 1) {
                db()->rollBack();
                return 'This link has already been used or has expired.';
            }
        }

        $prefix = 'PC-' . date('Y') . '-';
        $stmt = db()->prepare('SELECT MAX(CAST(SUBSTRING(code, ?) AS UNSIGNED)) FROM prechecks WHERE code LIKE ?');
        $stmt->execute([strlen($prefix) + 1, $prefix . '%']);
        $code = $prefix . sprintf('%04d', (int) $stmt->fetchColumn() + 1);

        $photos = array_filter($photos, fn (array $p): bool => is_file(photo_full_path($p['file_path'])));
        $suggest = precheck_suggest($values + ['photos' => count($photos)]);
        $columns = [];
        foreach (PC_FIELDS as $field) {
            $columns[$field] = $values[$field] === '' ? null : $values[$field];
        }
        $columns += [
            'code' => $code, 'ref_code' => $ref === '' ? null : $ref, 'share_link_id' => $linkId,
            'consent_at' => date('Y-m-d H:i:s'), 'consent_version' => PC_CONSENT_VERSION, 'ip_hash' => $ip,
            'suggested_decision' => $suggest['decision'], 'suggested_reasons' => json_encode($suggest['reasons']),
        ];
        $names = array_keys($columns); // fixed names from above, never from the request
        db()->prepare('INSERT INTO prechecks (' . implode(', ', $names) . ') VALUES (' . implode(', ', array_fill(0, count($names), '?')) . ')')
            ->execute(array_values($columns));
        $id = (int) db()->lastInsertId();

        $insert = db()->prepare('INSERT INTO precheck_photos (precheck_id, slot, file_path, width, height, bytes) VALUES (?, ?, ?, ?, ?, ?)');
        foreach ($photos as $slot => $photo) {
            $target = 'photos/pc-' . $id . '/' . basename($photo['file_path']);
            $path = photo_full_path($target);
            if ((!is_dir(dirname($path)) && !mkdir(dirname($path), 0750, true))
                || !rename(photo_full_path($photo['file_path']), $path)) {
                throw new RuntimeException('Cannot store a pre-check photo.');
            }
            $moved[] = $path;
            $insert->execute([$id, $slot, $target, $photo['width'], $photo['height'], $photo['bytes']]);
        }
        db()->commit();
        return ['id' => $id, 'code' => $code, 'decision' => $suggest['decision']];
    } catch (Throwable $ex) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        array_map('unlink', $moved);
        throw $ex;
    } finally {
        db()->query("SELECT RELEASE_LOCK('ycab_pc_code')");
    }
}

/** One email per new pre-check, without customer details. A failure is only logged. */
function precheck_notify(int $id, string $code, string $decision): void
{
    $to = (string) config('precheck_notify_email', '');
    $body = "New pre-check $code\nSuggested: " . option_label('pc_decision', $decision) . "\n\n"
        . rtrim((string) config('base_url'), '/') . "/precheck.php?id=$id\n";
    if ($to === '' || !@mail($to, "New pre-check $code", $body, 'Content-Type: text/plain; charset=utf-8')) {
        error_log("precheck_notify: no email sent for $code" . ($to === '' ? ' (precheck_notify_email is empty)' : ''));
    }
}

/** For staff pages. Engineers only see pre-checks converted into their own inspections. */
function precheck_require_access(int $id, array $user): array
{
    $stmt = db()->prepare('SELECT p.*, i.inspector_id, i.code AS inspection_code FROM prechecks p
                             LEFT JOIN inspections i ON i.id = p.inspection_id WHERE p.id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!in_array($user['role'], PC_STAFF, true) && (!$row || (int) $row['inspector_id'] !== $user['id'])) {
        forbid();
    }
    if (!$row) {
        http_response_code(404);
        exit('Pre-check not found.');
    }
    return $row;
}

function precheck_photos_load(int $id): array
{
    $stmt = db()->prepare('SELECT id, slot, file_path, width, height, bytes FROM precheck_photos WHERE precheck_id = ? ORDER BY id');
    $stmt->execute([$id]);
    return $stmt->fetchAll();
}

/** Stores the staff decision. Returns an error message or null. */
function precheck_decide(array $row, string $decision, string $note, int $userId): ?string
{
    if (!isset(options('pc_decision')[$decision])) {
        return 'Choose a decision.';
    }
    if ($decision !== $row['suggested_decision'] && $note === '') {
        return 'Add a note to explain why you chose a different decision.';
    }
    if (mb_strlen($note) > 255) {
        return 'Use up to 255 characters in the note.';
    }
    db()->prepare("UPDATE prechecks SET decision = ?, decision_note = ?, decided_by = ?, decided_at = NOW(),
                          status = IF(status = 'new', 'reviewed', status) WHERE id = ?")
        ->execute([$decision, $note === '' ? null : $note, $userId, $row['id']]);
    audit('precheck_decide', $userId, 'precheck', (int) $row['id'], $decision);
    return null;
}

/** Creates the draft inspection. Returns its id, or null when this pre-check is already converted. */
function precheck_convert(array $row, int $engineerId, int $userId): ?int
{
    // Claim first, so two clicks cannot create two inspections.
    $claim = db()->prepare("UPDATE prechecks SET status = 'converted' WHERE id = ? AND status <> 'converted' AND inspection_id IS NULL");
    $claim->execute([$row['id']]);
    if ($claim->rowCount() !== 1) {
        return null;
    }

    $values = array_merge(inspection_to_form(null), [
        'inspection_date'   => '',
        'inspection_time'   => '',
        'client_name'       => $row['name'],
        'contact_phone'     => $row['mobile'],
        'pin'               => $row['pin'],
        'site_address'      => (string) $row['society'],
        'site_type'         => (string) $row['site_status'],
        'ac_type'           => ['split' => 'normal', 'central' => 'fcu'][$row['ac_type']] ?? '',          // [A]
        'outside_air'       => ['yes' => 'chemical', 'no' => 'normal'][$row['near_pollution']] ?? '',     // [A]
        'installation_type' => ['openable' => 'glass', 'fixed' => 'glass', 'wall' => 'wall',
            'grill' => 'grill', 'balcony' => 'balcony'][$row['vent_point']] ?? '',
    ]);
    try {
        [$inspectionId, $code] = inspection_create(['inspector_id' => $engineerId] + inspection_columns($values), $userId);
    } catch (Throwable $ex) {
        db()->prepare('UPDATE prechecks SET status = ? WHERE id = ?')->execute([$row['status'], $row['id']]);
        throw $ex;
    }
    db()->prepare('UPDATE prechecks SET inspection_id = ? WHERE id = ?')->execute([$inspectionId, $row['id']]);

    $insert = db()->prepare("INSERT INTO photos (inspection_id, category, file_path, caption, width, height, bytes, sort, uploaded_by)
                             VALUES (?, 'customer', ?, ?, ?, ?, ?, ?, ?)");
    foreach (precheck_photos_load((int) $row['id']) as $n => $photo) {
        $target = 'photos/' . $inspectionId . '/' . basename($photo['file_path']);
        $path = photo_full_path($target);
        if ((!is_dir(dirname($path)) && !@mkdir(dirname($path), 0750, true))
            || !@copy(photo_full_path($photo['file_path']), $path)) {
            error_log("precheck_convert: could not copy photo {$photo['id']}");
            continue;
        }
        $insert->execute([$inspectionId, $target, option_label('pc_photo_slot', $photo['slot']),
            $photo['width'], $photo['height'], $photo['bytes'], $n + 1, $userId]);
    }
    audit('precheck_convert', $userId, 'precheck', (int) $row['id'], $code);
    return $inspectionId;
}

/** Removes the pre-check, its photos and its personal link. A converted inspection keeps its own copies. */
function precheck_delete(array $row, int $userId): void
{
    $photos = precheck_photos_load((int) $row['id']);
    db()->prepare('DELETE FROM prechecks WHERE id = ?')->execute([$row['id']]); // cascades to precheck_photos
    if ($row['share_link_id'] !== null) {
        db()->prepare("DELETE FROM share_links WHERE id = ? AND purpose = 'precheck'")->execute([$row['share_link_id']]);
    }
    foreach ($photos as $photo) {
        @unlink(photo_full_path($photo['file_path']));
    }
    @rmdir(photo_full_path('photos/pc-' . (int) $row['id']));
    audit('precheck_delete', $userId, 'precheck', (int) $row['id'], $row['code']);
}
