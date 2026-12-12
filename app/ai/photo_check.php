<?php
declare(strict_types=1);

/* F18: local quality check, job queue, provider calls, verdicts and summary. Needs lib/images.php. */

require_once __DIR__ . '/provider.php';

const AI_PROMPT_VERSION = 'photo_check_v1';
const AI_MIN_EDGE = 800;
const AI_MIN_BRIGHTNESS = 45;  // [A] mean grey, 0-255
const AI_MIN_SHARPNESS = 20;   // [A] variance of a Laplacian; calibrate on real photos
const AI_SEND_EDGE = 1024;
const AI_DOUBT_AT = 0.7;

/** 'too_small', 'too_dark', 'blurry' or null. No provider is involved. */
function ai_quality(string $path): ?string
{
    $image = @imagecreatefromjpeg($path);
    if (!$image) {
        return null; // let the provider or staff look at it
    }
    [$w, $h] = [imagesx($image), imagesy($image)];
    if (max($w, $h) < AI_MIN_EDGE) {
        return 'too_small';
    }
    $small = imagescale($image, (int) max(3, round($w * 500 / max($w, $h))), (int) max(3, round($h * 500 / max($w, $h))));
    [$w, $h] = [imagesx($small), imagesy($small)];
    $grey = [];
    $light = 0;
    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x++) {
            $rgb = imagecolorat($small, $x, $y);
            $value = (299 * (($rgb >> 16) & 255) + 587 * (($rgb >> 8) & 255) + 114 * ($rgb & 255)) / 1000;
            $grey[$y][$x] = $value;
            $light += $value;
        }
    }
    if ($light / ($w * $h) < AI_MIN_BRIGHTNESS) {
        return 'too_dark';
    }
    $sum = 0;
    $squares = 0;
    for ($y = 1; $y < $h - 1; $y++) {
        for ($x = 1; $x < $w - 1; $x++) {
            $edge = 4 * $grey[$y][$x] - $grey[$y - 1][$x] - $grey[$y + 1][$x] - $grey[$y][$x - 1] - $grey[$y][$x + 1];
            $sum += $edge;
            $squares += $edge * $edge;
        }
    }
    $count = ($w - 2) * ($h - 2);
    return $squares / $count - ($sum / $count) ** 2 < AI_MIN_SHARPNESS ? 'blurry' : null;
}

/** What the provider is told: the slot and these answers. Never a name, phone or address. */
function ai_context(string $slot, array $room, string $outside): array
{
    return ['slot' => $slot, 'answers' => [
        'vent_point' => (string) ($room['vent_point'] ?? ''),
        'glass_type' => (string) ($room['glass_type'] ?? ''),
        'outside_near' => $outside,
    ]];
}

function ai_file_key(string $filePath): string
{
    return pathinfo($filePath, PATHINFO_FILENAME);
}

/** The job for this photo, created when it has none. */
function ai_job(string $filePath, array $context): array
{
    $key = ai_file_key($filePath);
    db()->prepare('INSERT IGNORE INTO ai_jobs (file_key, file_path, context) VALUES (?, ?, ?)')
        ->execute([$key, $filePath, json_encode($context)]);
    $stmt = db()->prepare('SELECT * FROM ai_jobs WHERE file_key = ?');
    $stmt->execute([$key]);
    return $stmt->fetch();
}

/** False when the daily cap or the per-minute rate is reached; the job then waits. */
function ai_within_limits(): bool
{
    $row = db()->query("SELECT COUNT(*) AS day, COALESCE(SUM(created_at > NOW() - INTERVAL 1 MINUTE), 0) AS minute
                          FROM ai_checks WHERE provider <> 'local' AND created_at >= CURDATE()")->fetch();
    $running = (int) db()->query("SELECT COUNT(*) FROM ai_jobs WHERE status = 'running'")->fetchColumn();
    return (int) $row['day'] + $running < (int) config('ai.daily_cap', 300)
        && (int) $row['minute'] + $running < (int) config('ai.per_minute', 15);
}

/** The reply as a clean array, or null when it does not follow the schema. */
function ai_parse(string $raw): ?array
{
    $d = json_decode($raw, true);
    $number = fn (mixed $x): bool => (is_int($x) || is_float($x)) && $x >= 0 && $x <= 1;
    if (!is_array($d) || !in_array($d['slot_match'] ?? null, ['yes', 'no', 'unsure'], true) || !is_bool($d['usable'] ?? null)
        || !is_array($d['issues'] ?? null) || !is_array($d['observed'] ?? null) || !is_array($d['contradictions'] ?? null)
        || !$number($d['confidence'] ?? null) || !is_string($d['client_tip'] ?? null)) {
        return null;
    }
    $issues = array_values(array_filter($d['issues'], fn (mixed $i): bool => is_string($i) && isset(options('ai_issue')[$i])));
    $contradictions = [];
    foreach ($d['contradictions'] as $c) {
        if (!is_array($c) || !is_string($c['field'] ?? null) || !is_string($c['answer'] ?? null)
            || !is_string($c['observed'] ?? null) || !$number($c['confidence'] ?? null)) {
            return null;
        }
        $contradictions[] = ['field' => mb_substr($c['field'], 0, 30), 'answer' => mb_substr($c['answer'], 0, 30),
            'observed' => mb_substr($c['observed'], 0, 30), 'confidence' => (float) $c['confidence']];
    }
    return ['slot_match' => $d['slot_match'], 'usable' => $d['usable'], 'issues' => $issues, 'observed' => $d['observed'],
        'contradictions' => $contradictions, 'confidence' => (float) $d['confidence'], 'client_tip' => mb_substr($d['client_tip'], 0, 200)];
}

function ai_verdict(array $data): string
{
    if (!$data['usable'] || $data['slot_match'] === 'no') {
        return 'retake';
    }
    return array_filter($data['contradictions'], fn (array $c): bool => $c['confidence'] >= AI_DOUBT_AT) ? 'doubt' : 'ok';
}

function ai_store(array $job, string $provider, string $model, string $verdict, ?array $data, int $latency, ?string $raw): void
{
    $json = fn (string $field): ?string => isset($data[$field]) ? (json_encode($data[$field]) ?: null) : null;
    db()->prepare('INSERT INTO ai_checks (file_key, precheck_id, photo_id, provider, model, prompt_version, verdict, slot_match,
                       issues, observed, contradictions, confidence, client_tip, latency_ms, raw)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$job['file_key'], $job['precheck_id'], $job['photo_id'], $provider, mb_substr($model, 0, 80), AI_PROMPT_VERSION,
            $verdict, $data['slot_match'] ?? null, $json('issues'), $json('observed'), $json('contradictions'),
            $data['confidence'] ?? null, $data['client_tip'] ?? null, $latency,
            $raw === null ? null : mb_strcut($raw, 0, 20000)]);
}

function ai_job_status(int $id, string $status): void
{
    db()->prepare('UPDATE ai_jobs SET status = ?, run_after = NOW() WHERE id = ?')->execute([$status, $id]);
}

/** JPEG no longer than AI_SEND_EDGE. */
function ai_image(string $path): string
{
    $image = @imagecreatefromjpeg($path);
    if (!$image || max(imagesx($image), imagesy($image)) <= AI_SEND_EDGE) {
        return (string) file_get_contents($path);
    }
    $scale = AI_SEND_EDGE / max(imagesx($image), imagesy($image));
    ob_start();
    imagejpeg(imagescale($image, (int) round(imagesx($image) * $scale), (int) round(imagesy($image) * $scale)), null, 80);
    return (string) ob_get_clean();
}

/**
 * Checks one queued job: local quality first, then the provider (one retry). $inline is the
 * customer's request: a timeout there leaves the job for the worker.
 */
function ai_run(array $job, AiProvider $provider, int $timeout, bool $inline): void
{
    $claim = db()->prepare("UPDATE ai_jobs SET status = 'running', attempts = attempts + 1, run_after = NOW()
                             WHERE id = ? AND status = 'queued'");
    $claim->execute([$job['id']]);
    if ($claim->rowCount() !== 1) {
        return;
    }
    $path = photo_full_path($job['file_path']);
    if (!is_file($path)) { // removed or replaced by the customer
        db()->prepare('DELETE FROM ai_jobs WHERE id = ?')->execute([$job['id']]);
        return;
    }
    $issue = ai_quality($path);
    if ($issue !== null) {
        ai_store($job, 'local', 'gd', 'retake', ['issues' => [$issue], 'client_tip' => options('ai_issue')[$issue]], 0, null);
        ai_job_status((int) $job['id'], 'done');
        return;
    }
    ai_job_status((int) $job['id'], 'queued'); // so this job does not count against its own limit
    if (!ai_within_limits()) {
        return;
    }
    ai_job_status((int) $job['id'], 'running');

    $request = json_decode((string) $job['context'], true) ?: [];
    $jpeg = ai_image($path);
    if (config('app_env') === 'local') {
        error_log('ai payload: ' . json_encode($request + ['image' => strlen($jpeg) . ' bytes']));
    }
    for ($try = 1; $try <= 2; $try++) {
        $start = microtime(true);
        $raw = null;
        $data = null;
        try {
            $raw = $provider->analyze($jpeg, $request, (int) $job['id'], $timeout);
            $data = ai_parse($raw);
        } catch (AiTimeout $ex) {
            error_log('ai_run: timeout, job ' . $job['id']);
            if ($inline) {
                ai_store($job, $provider->name(), $provider->model(), 'error', null, (int) (1000 * (microtime(true) - $start)), null);
                ai_job_status((int) $job['id'], 'queued');
                return;
            }
        } catch (Throwable $ex) {
            error_log('ai_run: job ' . $job['id'] . ': ' . $ex->getMessage());
        }
        ai_store($job, $provider->name(), $provider->model(), $data === null ? 'error' : ai_verdict($data), $data,
            (int) (1000 * (microtime(true) - $start)), $raw);
        if ($data !== null) {
            break;
        }
    }
    ai_job_status((int) $job['id'], $data === null ? 'failed' : 'done');
}

/** file_key => latest result; a job still waiting has verdict 'pending'. */
function ai_results(array $fileKeys): array
{
    if (!$fileKeys) {
        return [];
    }
    $in = implode(',', array_fill(0, count($fileKeys), '?'));
    $results = [];
    $stmt = db()->prepare("SELECT * FROM ai_checks WHERE file_key IN ($in) ORDER BY id");
    $stmt->execute($fileKeys);
    foreach ($stmt as $row) {
        $results[$row['file_key']] = $row;
    }
    $stmt = db()->prepare("SELECT file_key FROM ai_jobs WHERE file_key IN ($in) AND status IN ('queued', 'running')");
    $stmt->execute($fileKeys);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $key) {
        $results[$key] = ['verdict' => 'pending'] + ($results[$key] ?? []);
    }
    return $results;
}

/**
 * Sufficient = every required slot has an ok photo and no photo is in doubt.
 * @param array $photos precheck_photos rows
 * @return array{status: string, reasons: list<string>} status: sufficient|insufficient|unavailable|pending
 */
function ai_summary(array $photos, int $rooms): array
{
    $results = ai_results(array_map(fn (array $p): string => ai_file_key($p['file_path']), $photos));
    $bad = [];
    $waiting = [];
    $found = [];
    foreach ($photos as $photo) {
        $result = $results[ai_file_key($photo['file_path'])] ?? ['verdict' => 'pending'];
        $verdict = $result['verdict'];
        $room = (int) $photo['room_no'];
        $required = $room >= 1 && $room <= $rooms && in_array($photo['slot'], PC_ROOM_SLOTS_REQUIRED, true);
        if ($required) {
            $found["{$photo['slot']}:$room"] = true;
        }
        $label = ($room > 0 ? "Room $room photo: " : 'Photo: ') . option_label('pc_photo_slot', $photo['slot']);
        if ($verdict === 'doubt' || ($verdict === 'retake' && $required)) {
            $issues = json_decode((string) ($result['issues'] ?? ''), true) ?: [];
            $bad[] = "$label — " . ($verdict === 'doubt' ? option_label('ai_verdict', 'doubt')
                : 'retake: ' . str_replace('_', ' ', implode(', ', $issues) ?: 'wrong subject'));
        } elseif ($required && $verdict !== 'ok') {
            $waiting[$verdict] = true;
        }
    }
    if ($bad) {
        return ['status' => 'insufficient', 'reasons' => $bad];
    }
    if (isset($waiting['error'])) {
        return ['status' => 'unavailable', 'reasons' => ['The automatic photo check failed, so please look at the photos.']];
    }
    if ($waiting || count($found) < $rooms * count(PC_ROOM_SLOTS_REQUIRED)) {
        return ['status' => 'pending', 'reasons' => ['The automatic photo check has not finished yet.']];
    }
    return ['status' => 'sufficient', 'reasons' => []];
}

/** For F11: per provider, checks on decided pre-checks and how many staff did not mark wrong. */
function ai_agreement(): array
{
    return db()->query('SELECT a.provider, COUNT(*) AS checks, ROUND(100 * SUM(1 - a.staff_flag_wrong) / COUNT(*)) AS agreement_pct
                          FROM ai_checks a JOIN prechecks p ON p.id = a.precheck_id
                         WHERE p.decision IS NOT NULL AND a.verdict <> \'error\' GROUP BY a.provider')->fetchAll();
}
