-- 005_status_tracking (F07): date and close reason on history rows; back-fill existing inspections.

ALTER TABLE status_history
  ADD COLUMN event_date DATE NULL,
  ADD COLUMN reason VARCHAR(20) NULL;

INSERT INTO status_history (inspection_id, from_status, to_status, user_id, at)
SELECT i.id, NULL, 'draft', i.created_by, i.created_at FROM inspections i
 WHERE NOT EXISTS (SELECT 1 FROM status_history h WHERE h.inspection_id = i.id);

INSERT INTO status_history (inspection_id, from_status, to_status, user_id, at)
SELECT i.id, 'draft', 'submitted',
       (SELECT a.user_id FROM audit_log a
         WHERE a.action = 'finalise' AND a.entity = 'inspection' AND a.entity_id = i.id ORDER BY a.id LIMIT 1),
       i.submitted_at
  FROM inspections i
 WHERE i.submitted_at IS NOT NULL
   AND NOT EXISTS (SELECT 1 FROM status_history h WHERE h.inspection_id = i.id AND h.to_status = 'submitted');
