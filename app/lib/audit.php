<?php
declare(strict_types=1);

/** Append one row to audit_log. Never pass passwords or customer data in $detail. */
function audit(string $action, ?int $userId = null, ?string $entity = null, ?int $entityId = null, ?string $detail = null): void
{
    db()->prepare('INSERT INTO audit_log (user_id, action, entity, entity_id, ip, detail) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([
            $userId,
            $action,
            $entity,
            $entityId,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $detail === null ? null : mb_strcut($detail, 0, 255, 'UTF-8'),
        ]);
}
