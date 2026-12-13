<?php
declare(strict_types=1);

/* F07: stages of an inspection and their history. Codes and labels: options('status'). Needs inspections.php. */

/** Before the first report: the form and photos are editable. */
const STAGE_PRE_REPORT = ['lead', 'visit_scheduled', 'draft'];
/** Order of the stages. Moving between two stages with the same number is not a move back. */
const STAGE_RANK = ['lead' => 1, 'visit_scheduled' => 2, 'draft' => 2, 'submitted' => 3, 'quoted' => 4,
    'material_ready' => 5, 'scheduled' => 6, 'installed' => 7, 'closed' => 8];
const STAGE_NEEDS_DATE = ['visit_scheduled', 'scheduled'];
const STAGE_NEEDS_REPORT = ['quoted', 'material_ready', 'scheduled', 'installed'];
const STAGE_ENGINEER = ['visit_scheduled', 'installed'];

function stage_is_back(string $from, string $to): bool
{
    return (STAGE_RANK[$to] ?? 0) < (STAGE_RANK[$from] ?? 0);
}

/** The allowed transitions: stages this role may set by hand on this inspection. */
function stage_targets(array $row, string $role): array
{
    $targets = [];
    foreach (array_keys(options('status')) as $to) {
        if ($to === $row['status']
            || $to === 'submitted' // only "Confirm & generate" sets Inspected
            || (in_array($to, STAGE_NEEDS_REPORT, true) && (int) $row['pdf_version'] === 0)
            || ($role !== 'admin' && stage_is_back($row['status'], $to))
            || ($role === 'engineer' && !in_array($to, STAGE_ENGINEER, true))) {
            continue;
        }
        $targets[] = $to;
    }
    return $targets;
}

function stage_history_add(int $id, ?string $from, string $to, int $userId, ?string $note = null, ?string $date = null, ?string $reason = null): void
{
    db()->prepare('INSERT INTO status_history (inspection_id, from_status, to_status, user_id, note, event_date, reason) VALUES (?, ?, ?, ?, ?, ?, ?)')
        ->execute([$id, $from, $to, $userId, $note, $date, $reason]);
}

/** Newest first. */
function stage_history(int $id): array
{
    $stmt = db()->prepare('SELECT h.*, u.name FROM status_history h LEFT JOIN users u ON u.id = h.user_id
        WHERE h.inspection_id = ? ORDER BY h.at DESC, h.id DESC');
    $stmt->execute([$id]);
    return $stmt->fetchAll();
}

/**
 * $seen is the stage shown on the page the user submitted. $input has to, date, reason, note.
 * Returns what stopped the change, or null when it is saved.
 */
function stage_change(int $id, array $user, string $seen, array $input): ?string
{
    db()->beginTransaction();
    try {
        $stmt = db()->prepare('SELECT code, status, pdf_version FROM inspections WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        $to = $input['to'];
        $note = $input['note'];

        $error = match (true) {
            $row['status'] !== $seen => 'The stage was changed after you opened this page. Reload it and try again.',
            !in_array($to, stage_targets($row, $user['role']), true) => 'Choose a stage from the list.',
            stage_is_back($row['status'], $to) && $note === '' => 'Add a note to say why the stage is moving back.',
            mb_strlen($note) > 255 => 'Use up to 255 characters for the note.',
            in_array($to, STAGE_NEEDS_DATE, true) && !inspection_is_date($input['date']) => 'Enter the date for ' . option_label('status', $to) . '.',
            $to === 'closed' && !isset(options('stage_close_reason')[$input['reason']]) => 'Choose a reason for closing.',
            default => null,
        };
        if ($error !== null) {
            db()->rollBack();
            return $error;
        }

        db()->prepare('UPDATE inspections SET status = ? WHERE id = ?')->execute([$to, $id]);
        stage_history_add($id, $row['status'], $to, $user['id'], $note === '' ? null : $note,
            in_array($to, STAGE_NEEDS_DATE, true) ? $input['date'] : null, $to === 'closed' ? $input['reason'] : null);
        audit('status_change', $user['id'], 'inspection', $id, $row['code'] . ' ' . $row['status'] . ' > ' . $to);
        db()->commit();
        return null;
    } catch (Throwable $ex) {
        db()->rollBack();
        throw $ex;
    }
}
