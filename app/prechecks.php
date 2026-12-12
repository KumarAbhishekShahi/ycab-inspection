<?php
declare(strict_types=1);

/* F08: remote self-survey (no login, CR-0002). Needs lib/auth.php, inspections.php, lib/images.php. */

require_once __DIR__ . '/ai/photo_check.php'; // F18

const PC_CONSENT_VERSION = '2026-12-v2'; // change together with PC_CONSENT_TEXT
const PC_CONSENT_TEXT = 'I agree that YOGa Clean Air (Yogan Solutions Pvt. Ltd.) may use these details and photos '
    . 'to assess the site and contact me. Photos may be checked by an automated AI service. '
    . 'I am the owner, or I have permission to share the owner\'s details. I can ask for them to be deleted.';
const PC_MIN_SECONDS = 10;
const PC_MAX_PER_IP_HOUR = 5;
const PC_MAX_PER_MOBILE_DAY = 3;
const PC_MAX_UPLOADS_PER_IP_HOUR = 80; // photos arrive before the form is sent, so they are capped too
const PC_STAFF = ['admin', 'office']; // decide, convert, create links
const PC_MAX_ROOMS = 10;

/** Choice field => option group. */
const PC_CHOICES = [
    'submitter_role' => 'pc_role', 'property_type' => 'pc_property_type', 'building_age' => 'pc_building_age',
    'site_status' => 'pc_site_status', 'building' => 'pc_building', 'ac_type' => 'pc_ac', 'fresh_air' => 'pc_fresh_air',
    'dampness' => 'pc_dampness', 'gaps' => 'pc_gaps', 'society_permission' => 'pc_permission',
];
const PC_ROOM_CHOICES = ['vent_point' => 'pc_vent_point', 'glass_type' => 'pc_glass', 'reachable' => 'pc_yes_no_dk',
    'socket_distance' => 'pc_socket'];
/** Room text field => longest value. */
const PC_ROOM_TEXT = ['name' => 60, 'size' => 40, 'opening' => 40];
const PC_FIELDS = ['name', 'mobile', 'submitter_role', 'email', 'best_time', 'visit_slots', 'address', 'lat', 'lng', 'pin',
    'society', 'tower', 'floor', 'property_type', 'building_age', 'site_status', 'building', 'total_area', 'area_to_cover',
    'ac_type', 'fresh_air', 'dampness', 'gaps', 'outside_near', 'society_permission', 'rooms', 'video_link'];
const PC_ROOM_SLOTS = ['window_inside', 'outside_view', 'socket', 'measure'];
const PC_ROOM_SLOTS_REQUIRED = ['window_inside', 'outside_view', 'socket'];
const PC_PROPERTY_SLOTS = ['facade', 'floor_plan'];
/** Required answers (CR-0002 ★), beyond name, mobile, PIN and consent, which block sending. */
const PC_REQUIRED = [
    'submitter_role' => 'Who you are', 'address' => 'Address', 'floor' => 'Floor number', 'property_type' => 'Type of property',
    'site_status' => 'Site status', 'total_area' => 'Total area', 'area_to_cover' => 'Area to cover', 'ac_type' => 'Air conditioning',
    'outside_near' => 'What is outside the windows', 'society_permission' => 'Society permission', 'rooms' => 'Number of rooms',
];

/** Rooms arrive as room[<n>][<field>]. Values also carry 'room_list', 'prefers_visit' and 'consent'. */
function precheck_from_post(array $post): array
{
    $outside = is_array($post['outside_near'] ?? null) ? array_filter($post['outside_near'], 'is_string') : [];
    $post['outside_near'] = implode(',', array_unique($outside));

    $values = [];
    foreach (PC_FIELDS as $field) {
        $values[$field] = str_replace("\r\n", "\n", input($post, $field));
    }
    $values['mobile'] = normalise_phone($values['mobile']);
    $values['pin']    = (string) preg_replace('/\s+/', '', $values['pin']);
    [$values['lat'], $values['lng']] = inspection_coordinates($values['lat'], $values['lng']);
    $values['prefers_visit'] = input($post, 'prefers_visit') === '1' ? '1' : '';
    $values['consent'] = input($post, 'consent') === '1' ? '1' : '';

    $posted = is_array($post['room'] ?? null) ? $post['room'] : [];
    $count = isset(options('pc_rooms')[$values['rooms']]) ? (int) $values['rooms'] : 1;
    $values['room_list'] = [];
    for ($n = 1; $n <= $count; $n++) {
        $room = is_array($posted[$n] ?? null) ? $posted[$n] : [];
        foreach (array_keys(PC_ROOM_TEXT + PC_ROOM_CHOICES) as $field) {
            $values['room_list'][$n][$field] = input($room, $field);
        }
    }
    return $values;
}

/** field => message. Only what blocks sending; unanswered questions are listed by precheck_missing(). */
function precheck_validate(array $v): array
{
    $errors = [];
    $visit = $v['prefers_visit'] === '1';
    if (mb_strlen($v['name']) < 2 || mb_strlen($v['name']) > 120) {
        $errors['name'] = 'Please enter your name.';
    }
    if (!preg_match('/^[6-9]\d{9}$/D', $v['mobile'])) {
        $errors['mobile'] = 'Please enter a 10-digit mobile number.';
    }
    if (!preg_match('/^[1-9]\d{5}$/D', $v['pin'])) {
        $errors['pin'] = 'Please enter the 6-digit PIN code.';
    }
    if ($visit && $v['address'] === '') {
        $errors['address'] = 'Please enter the address for the visit.';
    }
    if ($visit && $v['visit_slots'] === '') {
        $errors['visit_slots'] = 'Please tell us when we can visit.';
    }
    foreach (PC_CHOICES + ['rooms' => 'pc_rooms'] as $field => $group) {
        if ($v[$field] !== '' && !isset(options($group)[$v[$field]])) {
            $errors[$field] = 'Please choose one.';
        }
    }
    $outside = array_filter(explode(',', $v['outside_near']), 'strlen');
    if (array_diff($outside, array_keys(options('pc_outside')))
        || (count($outside) > 1 && array_intersect($outside, ['none', 'unknown']))) {
        $errors['outside_near'] = '"None of these" and "Don\'t know" cannot be combined with other choices.';
    }
    foreach (['society' => 120, 'best_time' => 60, 'visit_slots' => 120, 'address' => 300, 'tower' => 40] as $field => $max) {
        if (mb_strlen($v[$field]) > $max) {
            $errors[$field] = "Please use up to $max characters.";
        }
    }
    if ($v['email'] !== '' && (mb_strlen($v['email']) > 190 || !filter_var($v['email'], FILTER_VALIDATE_EMAIL))) {
        $errors['email'] = 'Please check the email address, or leave it blank.';
    }
    $whole = fn (string $x, int $min, int $max): bool => ctype_digit($x) && (int) $x >= $min && (int) $x <= $max;
    if ($v['floor'] !== '' && !$whole($v['floor'], 0, 99)) {
        $errors['floor'] = 'Enter the floor as a number (0 for ground).';
    }
    if ($v['total_area'] !== '' && !$whole($v['total_area'], 50, 100000)) {
        $errors['total_area'] = 'Enter a whole number from 50 to 100000.';
    }
    if ($v['area_to_cover'] !== '' && !$whole($v['area_to_cover'], 1, 100000)) {
        $errors['area_to_cover'] = 'Enter a whole number from 1 to 100000.';
    } elseif ($v['area_to_cover'] !== '' && $v['total_area'] !== '' && !isset($errors['total_area'])
        && (int) $v['area_to_cover'] > (int) $v['total_area']) {
        $errors['area_to_cover'] = 'This cannot be more than the total area.';
    }
    foreach ($v['room_list'] as $n => $room) {
        foreach (PC_ROOM_TEXT as $field => $max) {
            if (mb_strlen($room[$field]) > $max) {
                $errors["room-$n-$field"] = "Please use up to $max characters.";
            }
        }
        foreach (PC_ROOM_CHOICES as $field => $group) {
            if ($room[$field] !== '' && !isset(options($group)[$room[$field]])) {
                $errors["room-$n-$field"] = 'Please choose one.';
            }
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

/** Photo key used by the form: "<slot>:<room>", room 0 for the whole property. Returns [slot, room] or null. */
function precheck_photo_key(string $key): ?array
{
    if (!preg_match('/^([a-z_]+):(\d{1,2})$/D', $key, $m)) {
        return null;
    }
    [$slot, $room] = [$m[1], (int) $m[2]];
    $ok = $room === 0 ? in_array($slot, PC_PROPERTY_SLOTS, true)
        : $room <= PC_MAX_ROOMS && in_array($slot, PC_ROOM_SLOTS, true);
    return $ok ? [$slot, $room] : null;
}

/**
 * Required answers and photos not supplied. "Don't know" counts as not supplied: never guess.
 * $photos: the photo keys received.
 * @return array{list: list<string>, pct: int}
 */
function precheck_missing(array $v, array $photos): array
{
    $missing = [];
    $total = 0;
    foreach (PC_REQUIRED as $field => $label) {
        $total++;
        if (in_array((string) ($v[$field] ?? ''), ['', 'unknown'], true)) {
            $missing[] = $label;
        }
    }
    foreach ($v['room_list'] ?? [] as $n => $room) {
        $total += 1 + count(PC_ROOM_SLOTS_REQUIRED);
        if (in_array((string) ($room['vent_point'] ?? ''), ['', 'unknown'], true)) {
            $missing[] = "Room $n: where the unit could go";
        }
        foreach (PC_ROOM_SLOTS_REQUIRED as $slot) {
            if (!in_array("$slot:$n", $photos, true)) {
                $missing[] = "Room $n photo: " . option_label('pc_photo_slot', $slot);
            }
        }
    }
    return ['list' => $missing, 'pct' => (int) floor(100 * ($total - count($missing)) / max(1, $total))];
}

/**
 * CR-0002 outcome rules, in order. A suggestion only; staff decide. $ai is ai_summary() (rule 3);
 * null means the photo check is off, so what would be REMOTE OK goes to STAFF REVIEW.
 * @return array{outcome: string, reasons: list<string>, pct: int}
 */
function precheck_suggest(array $v, array $photos, ?array $ai = null): array
{
    ['list' => $missing, 'pct' => $pct] = precheck_missing($v, $photos);
    $result = fn (string $outcome, array $reasons): array => ['outcome' => $outcome, 'reasons' => $reasons, 'pct' => $pct];

    if (($v['prefers_visit'] ?? '') === '1') {
        return $result('visit_client', ['The client prefers a physical inspection']);
    }
    if ($missing) {
        return $result('visit_insufficient', $missing);
    }
    if (($ai['status'] ?? '') === 'insufficient') {
        return $result('visit_insufficient', $ai['reasons']);
    }

    $rooms = $v['room_list'] ?? [];
    $any = fn (callable $test): bool => (bool) array_filter($rooms, $test);
    $is = fn (string $key, string ...$codes): bool => in_array((string) ($v[$key] ?? ''), $codes, true);
    $count = (int) ($v['rooms'] ?? 0);
    $outside = explode(',', (string) ($v['outside_near'] ?? ''));

    $visit = array_keys(array_filter([
        'Only an outside wall (core cut)' => $any(fn (array $r): bool => ($r['vent_point'] ?? '') === 'wall'),
        'Toughened or fixed glass' => $any(fn (array $r): bool => ($r['vent_point'] ?? '') === 'fixed'
            || ($r['glass_type'] ?? '') === 'toughened'),
        'Central / VRV ducted AC (FCU)' => $is('ac_type', 'central'),
        'Under construction' => $is('site_status', 'construction'),
        'Office / commercial' => $is('property_type', 'office'),
        'Outside air near kitchen exhaust, DG set or garbage' => (bool) array_intersect($outside, ['exhaust', 'dg', 'garbage']),
        'Society permission needs to be checked' => $is('society_permission', 'need_check'),
        'Above ground floor with no access to the outside of the window' => (int) ($v['floor'] ?? 0) > 0
            && $any(fn (array $r): bool => ($r['reachable'] ?? '') === 'no'),
        'More than 4 rooms' => $count > 4,
        'Independent house or farmhouse with more than 2 rooms' => $is('property_type', 'villa', 'farmhouse') && $count > 2,
        'Heavy dampness' => $is('dampness', 'bad'),
    ]));
    if ($visit) {
        return $result('visit_technical', $visit);
    }
    if (($ai['status'] ?? '') === 'sufficient') {
        return $result('remote_ok', ['All required answers and photos received, the photos passed the automatic check '
            . 'and there is no technical reason to visit.']);
    }
    return $result('staff_review', $ai['reasons']
        ?? ['No technical reason to visit. The automatic photo check is off, so please look at the photos.']);
}

/** Links the photo checks to a saved pre-check and runs what can be run while the customer waits. */
function precheck_ai_attach(int $id, array $values): void
{
    $provider = ai_provider();
    if ($provider === null) {
        return;
    }
    foreach (precheck_photos_load($id) as $photo) {
        $context = ai_context($photo['slot'], $values['room_list'][(int) $photo['room_no']] ?? [], $values['outside_near']);
        $job = ai_job($photo['file_path'], $context);
        // Answers changed after the upload-time check: check again against what was sent.
        $stale = $job['status'] !== 'queued' && json_decode((string) $job['context'], true) !== $context;
        db()->prepare('UPDATE ai_jobs SET precheck_id = ?, photo_id = ?, file_path = ?, context = ?, status = ? WHERE id = ?')
            ->execute([$id, $photo['id'], $photo['file_path'], json_encode($context), $stale ? 'queued' : $job['status'], $job['id']]);
        db()->prepare('UPDATE ai_checks SET precheck_id = ?, photo_id = ? WHERE file_key = ?')
            ->execute([$id, $photo['id'], $job['file_key']]);
    }
    $timeout = max(1, (int) config('ai.inline_timeout', 8));
    $until = microtime(true) + $timeout;
    $stmt = db()->prepare("SELECT * FROM ai_jobs WHERE precheck_id = ? AND status = 'queued' ORDER BY id");
    $stmt->execute([$id]);
    foreach ($stmt->fetchAll() as $job) {
        if (microtime(true) >= $until) {
            break; // the worker does the rest
        }
        ai_run($job, $provider, (int) max(1, ceil($until - microtime(true))), true);
    }
}

/** Re-applies the rules once photo checks finish. A pre-check staff have decided is left alone. */
function precheck_refresh_outcome(int $id): ?string
{
    $stmt = db()->prepare('SELECT * FROM prechecks WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row || $row['decision'] !== null) {
        return $row['outcome'] ?? null;
    }
    $values = array_map(fn (mixed $x): string => (string) $x, $row);
    $values['prefers_visit'] = $row['client_prefers_visit'] ? '1' : '';
    $values['room_list'] = precheck_rooms_load($id);
    $photos = precheck_photos_load($id);
    $keys = array_map(fn (array $p): string => "{$p['slot']}:{$p['room_no']}", $photos);
    $ai = ai_provider() === null ? null : ai_summary($photos, count($values['room_list']));
    $suggest = precheck_suggest($values, $keys, $ai);
    db()->prepare('UPDATE prechecks SET outcome = ?, outcome_reasons = ?, completeness_pct = ? WHERE id = ? AND decision IS NULL')
        ->execute([$suggest['outcome'], json_encode($suggest['reasons']), $suggest['pct'], $id]);
    return $suggest['outcome'];
}

function precheck_ip_hash(): string
{
    return hash_hmac('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? ''), (string) config('health_key'));
}

/**
 * Starts a form session, or returns the last unsent one so a reload keeps its photos.
 * The random key is also the form's token; the last 5 are kept.
 */
function precheck_form_new(string $scope, array $photos = []): string
{
    foreach (array_reverse($_SESSION['pc'] ?? [], true) as $key => $form) {
        if (!$form['done'] && ($form['scope'] ?? '') === $scope) {
            $_SESSION['pc'][$key]['photos'] += $photos;
            return (string) $key;
        }
    }
    $key = bin2hex(random_bytes(16));
    $forms = array_slice($_SESSION['pc'] ?? [], -4, null, true);
    $_SESSION['pc'] = $forms + [$key => ['at' => time(), 'photos' => $photos, 'done' => false, 'scope' => $scope]];
    return $key;
}

/** Removes photos uploaded to forms that were never sent. */
function precheck_tmp_cleanup(): void
{
    $ages = ['precheck-tmp' => 1, 'precheck-draft' => max(1, (int) config('share_link_days', 14))]; // days
    foreach ($ages as $folder => $days) {
        foreach (glob(photo_full_path('photos/' . $folder) . '/*.jpg') ?: [] as $file) {
            if ((int) @filemtime($file) < time() - $days * 86400) {
                @unlink($file);
            }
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
    $stmt = db()->prepare("SELECT id, prefill_name, prefill_mobile, draft FROM share_links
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

/** Unfinished answers of a personal link: ['values' => form values or null, 'photos' => key => stored photo]. */
function precheck_draft(array $link): array
{
    $draft = json_decode((string) ($link['draft'] ?? ''), true);
    return ['values' => $draft['values'] ?? null, 'photos' => $draft['photos'] ?? []];
}

/** A null argument keeps what is stored. */
function precheck_draft_save(int $linkId, ?array $values, ?array $photos): void
{
    $stmt = db()->prepare('SELECT draft FROM share_links WHERE id = ?');
    $stmt->execute([$linkId]);
    $draft = precheck_draft(['draft' => $stmt->fetchColumn()]);
    $json = json_encode(['values' => $values ?? $draft['values'], 'photos' => $photos ?? $draft['photos']]);
    if ($json !== false && strlen($json) <= 100000) {
        db()->prepare('UPDATE share_links SET draft = ? WHERE id = ? AND used_at IS NULL')->execute([$json, $linkId]);
    }
}

/**
 * Stores a validated submission. $photos: photo key => photo_store() result from the form session.
 * Returns [id, code, outcome], or a message for the customer when a limit or the link refuses it.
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
            $claim = db()->prepare('UPDATE share_links SET used_at = NOW(), draft = NULL
                                     WHERE id = ? AND used_at IS NULL AND expires_at > NOW()');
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

        // Keep only photos of rooms still on the form, whose files still exist.
        foreach ($photos as $key => $photo) {
            $parts = precheck_photo_key((string) $key);
            if ($parts === null || $parts[1] > count($values['room_list']) || !is_file(photo_full_path($photo['file_path']))) {
                unset($photos[$key]);
            }
        }
        $suggest = precheck_suggest($values, array_keys($photos),
            ai_provider() === null ? null : ['status' => 'pending', 'reasons' => ['The automatic photo check has not finished yet.']]);
        $columns = [];
        foreach (PC_FIELDS as $field) {
            $columns[$field] = $values[$field] === '' ? null : $values[$field];
        }
        $columns += [
            'code' => $code, 'ref_code' => $ref === '' ? null : $ref, 'share_link_id' => $linkId,
            'client_prefers_visit' => $values['prefers_visit'] === '1' ? 1 : 0,
            'consent_at' => date('Y-m-d H:i:s'), 'consent_version' => PC_CONSENT_VERSION, 'ip_hash' => $ip,
            'outcome' => $suggest['outcome'], 'outcome_reasons' => json_encode($suggest['reasons']),
            'completeness_pct' => $suggest['pct'],
        ];
        $names = array_keys($columns); // fixed names from above, never from the request
        db()->prepare('INSERT INTO prechecks (' . implode(', ', $names) . ') VALUES (' . implode(', ', array_fill(0, count($names), '?')) . ')')
            ->execute(array_values($columns));
        $id = (int) db()->lastInsertId();

        $fields = array_keys(PC_ROOM_TEXT + PC_ROOM_CHOICES);
        $insert = db()->prepare('INSERT INTO precheck_rooms (precheck_id, room_no, ' . implode(', ', $fields) . ') VALUES (?, ?'
            . str_repeat(', ?', count($fields)) . ')');
        foreach ($values['room_list'] as $n => $room) {
            $insert->execute([$id, $n, ...array_map(fn (string $f): ?string => $room[$f] === '' ? null : $room[$f], $fields)]);
        }

        $insert = db()->prepare('INSERT INTO precheck_photos (precheck_id, slot, room_no, file_path, width, height, bytes)
                                 VALUES (?, ?, ?, ?, ?, ?, ?)');
        foreach ($photos as $key => $photo) {
            [$slot, $room] = precheck_photo_key((string) $key);
            $target = 'photos/pc-' . $id . '/' . basename($photo['file_path']);
            $path = photo_full_path($target);
            if ((!is_dir(dirname($path)) && !mkdir(dirname($path), 0750, true))
                || !rename(photo_full_path($photo['file_path']), $path)) {
                throw new RuntimeException('Cannot store a pre-check photo.');
            }
            $moved[$photo['file_path']] = $path;
            $insert->execute([$id, $slot, $room, $target, $photo['width'], $photo['height'], $photo['bytes']]);
        }
        db()->commit();
    } catch (Throwable $ex) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        foreach ($moved as $source => $path) {
            @rename($path, photo_full_path($source)); // the customer can press Send again
        }
        throw $ex;
    } finally {
        db()->query("SELECT RELEASE_LOCK('ycab_pc_code')");
    }

    // Outside the lock and the transaction: the pre-check is saved whatever the photo check does.
    $outcome = $suggest['outcome'];
    try {
        precheck_ai_attach($id, $values);
        $outcome = precheck_refresh_outcome($id) ?? $outcome;
    } catch (Throwable $ex) {
        error_log("precheck_save: photo check for $code failed: " . $ex->getMessage());
    }
    return ['id' => $id, 'code' => $code, 'outcome' => $outcome];
}

/** One email per new pre-check, without customer details. A failure is only logged. */
function precheck_notify(int $id, string $code, string $outcome): void
{
    $to = (string) config('precheck_notify_email', '');
    $body = "New pre-check $code\nSuggested: " . option_label('pc_outcome', $outcome) . "\n\n"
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
    $stmt = db()->prepare('SELECT id, slot, room_no, file_path, width, height, bytes FROM precheck_photos
                            WHERE precheck_id = ? ORDER BY room_no, id');
    $stmt->execute([$id]);
    return $stmt->fetchAll();
}

/** room number => row. */
function precheck_rooms_load(int $id): array
{
    $stmt = db()->prepare('SELECT room_no, name, size, vent_point, glass_type, opening, reachable, socket_distance
                             FROM precheck_rooms WHERE precheck_id = ? ORDER BY room_no');
    $stmt->execute([$id]);
    $rooms = [];
    foreach ($stmt as $room) {
        $rooms[(int) $room['room_no']] = $room;
    }
    return $rooms;
}

/** What a draft inspection is: remote only once the office has confirmed REMOTE OK. */
function precheck_source(?string $decision): string
{
    return $decision === 'remote_ok' ? 'remote' : 'onsite';
}

/** Stores the staff decision. Returns an error message or null. */
function precheck_decide(array $row, string $decision, string $note, int $userId): ?string
{
    if (!isset(options('pc_outcome')[$decision])) {
        return 'Choose a decision.';
    }
    if ($decision !== $row['outcome'] && $note === '') {
        return 'Add a note to explain why you chose a different decision.';
    }
    if (mb_strlen($note) > 255) {
        return 'Use up to 255 characters in the note.';
    }
    db()->prepare("UPDATE prechecks SET decision = ?, decision_note = ?, decided_by = ?, decided_at = NOW(),
                          status = IF(status = 'new', 'reviewed', status) WHERE id = ?")
        ->execute([$decision, $note === '' ? null : $note, $userId, $row['id']]);
    if ($row['inspection_id'] !== null) { // a draft not yet reported follows the decision
        db()->prepare("UPDATE inspections SET source = ? WHERE id = ? AND status = 'draft'")
            ->execute([precheck_source($decision), $row['inspection_id']]);
    }
    audit('precheck_decide', $userId, 'precheck', (int) $row['id'], $decision);
    return null;
}

/**
 * Inspection form values and materials estimated from the answers.
 * [A] Estimates only (which cut, one unit per room): the engineer or office checks them.
 * @return array{0: array, 1: array} values, materials
 */
function precheck_inspection_data(array $row, array $rooms): array
{
    $known = fn (string $group, ?string $code): string => isset(options($group)[(string) $code]) ? (string) $code : '';
    $installs = ['openable' => 'glass', 'fixed' => 'glass', 'wall' => 'wall', 'grill' => 'grill', 'balcony' => 'balcony'];
    $cuts = ['openable' => ['glass', 'glass_cut'], 'fixed' => ['glass', 'glass_cut'], 'grill' => ['grill', 'grill_cut'],
        'wall' => ['core', 'core_cut']];
    $types = [];
    $cutting = [];
    $materials = [];
    $toughened = false;
    $perUnit = count($rooms) > 1;
    foreach ($rooms as $n => $room) {
        $vent = (string) $room['vent_point'];
        if (isset($installs[$vent])) {
            $types[$installs[$vent]] = true;
        }
        $unit = $perUnit ? $n : 0;
        $size = (string) $room['opening'] !== '' ? (string) $room['opening'] : 'To be measured';
        if ($room['glass_type'] === 'toughened' && in_array($vent, ['openable', 'fixed'], true)) {
            $toughened = true; // toughened glass cannot be cut, it is replaced
            $materials[$unit]['glass_replace'] = ['qty' => '1', 'size' => $size];
        } elseif (isset($cuts[$vent])) {
            [$cut, $item] = $cuts[$vent];
            $cutting[$cut] = true;
            $materials[$unit][$item] = ['qty' => '1', 'size' => options('materials')[$item]['has_size'] ? $size : ''];
        }
    }
    $outside = array_filter(explode(',', (string) $row['outside_near']), 'strlen');
    $place = array_filter([(string) $row['address'], (string) $row['tower'],
        $row['floor'] === null ? '' : 'Floor ' . $row['floor'], (string) $row['society']], 'strlen');

    $values = array_merge(inspection_to_form(null), [
        'inspection_date'    => '',
        'inspection_time'    => '',
        'client_name'        => $row['name'],
        'contact_phone'      => $row['mobile'],
        'pin'                => $row['pin'],
        'lat'                => (string) $row['lat'],
        'lng'                => (string) $row['lng'],
        'site_address'       => mb_substr(implode(', ', $place), 0, 500),
        'total_area'         => (string) $row['total_area'],
        'area_to_cover'      => (string) $row['area_to_cover'],
        'units'              => $rooms ? (string) count($rooms) : '',
        'same_for_all_units' => $perUnit ? '0' : '1',
        'building_type'      => $known('building_type', $row['building_age']),
        'building'           => $known('building', $row['building']),
        'site_type'          => $known('site_type', $row['site_status']),
        'ac_type'            => ['split' => 'normal', 'central' => 'fcu'][(string) $row['ac_type']] ?? '',
        'fresh_air'          => ['none' => 'none', 'exhaust' => 'inline_fan', 'tfa' => 'tfa'][(string) $row['fresh_air']] ?? '', // [A]
        'dampness'           => $known('dampness', $row['dampness']),
        'leakages'           => $known('leakages', $row['gaps']),
        'outside_air'        => !$outside || $outside === ['unknown'] ? '' : ($outside === ['none'] ? 'normal' : 'chemical'),
        'installation_type'  => count($types) === 1 ? array_key_first($types) : ($types ? 'other' : ''),
        'cutting'            => implode(',', array_keys($cutting)),
        'glass_replacement'  => $toughened ? '1' : '',
        'glass_type'         => $toughened ? 'toughened' : '',
    ]);
    return [$values, $materials];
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

    $rooms = precheck_rooms_load((int) $row['id']);
    [$values, $materials] = precheck_inspection_data($row, $rooms);
    try {
        [$inspectionId, $code] = inspection_create(['inspector_id' => $engineerId, 'source' => precheck_source($row['decision'])]
            + inspection_columns($values), $userId);
    } catch (Throwable $ex) {
        db()->prepare('UPDATE prechecks SET status = ? WHERE id = ?')->execute([$row['status'], $row['id']]);
        throw $ex;
    }
    db()->prepare('UPDATE prechecks SET inspection_id = ? WHERE id = ?')->execute([$inspectionId, $row['id']]);
    inspection_materials_save($inspectionId, $materials);

    $insert = db()->prepare("INSERT INTO photos (inspection_id, category, unit_no, file_path, caption, width, height, bytes, sort, uploaded_by)
                             VALUES (?, 'customer', ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach (precheck_photos_load((int) $row['id']) as $n => $photo) {
        $target = 'photos/' . $inspectionId . '/' . basename($photo['file_path']);
        $path = photo_full_path($target);
        if ((!is_dir(dirname($path)) && !@mkdir(dirname($path), 0750, true))
            || !@copy(photo_full_path($photo['file_path']), $path)) {
            error_log("precheck_convert: could not copy photo {$photo['id']}");
            continue;
        }
        $room = (int) $photo['room_no'];
        $name = (string) ($rooms[$room]['name'] ?? '');
        $caption = ($room > 0 ? "Room $room" . ($name === '' ? '' : " ($name)") . ': ' : '')
            . option_label('pc_photo_slot', $photo['slot']);
        $insert->execute([$inspectionId, count($rooms) > 1 ? $room : 0, $target, mb_substr($caption, 0, 150),
            $photo['width'], $photo['height'], $photo['bytes'], $n + 1, $userId]);
    }
    audit('precheck_convert', $userId, 'precheck', (int) $row['id'], $code);
    return $inspectionId;
}

/** Removes the pre-check, its photos and its personal link. A converted inspection keeps its own copies. */
function precheck_delete(array $row, int $userId): void
{
    $photos = precheck_photos_load((int) $row['id']);
    db()->prepare('DELETE FROM prechecks WHERE id = ?')->execute([$row['id']]); // cascades to rooms and photos
    if ($row['share_link_id'] !== null) {
        db()->prepare("DELETE FROM share_links WHERE id = ? AND purpose = 'precheck'")->execute([$row['share_link_id']]);
    }
    foreach ($photos as $photo) {
        @unlink(photo_full_path($photo['file_path']));
    }
    @rmdir(photo_full_path('photos/pc-' . (int) $row['id']));
    audit('precheck_delete', $userId, 'precheck', (int) $row['id'], $row['code']);
}
