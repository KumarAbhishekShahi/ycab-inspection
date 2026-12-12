-- 003_selfsurvey: CR-0002 remote self-survey (F08). Never edit after it is applied anywhere.

ALTER TABLE prechecks
  MODIFY property_type      VARCHAR(30) NULL,
  MODIFY rooms              TINYINT UNSIGNED NULL,
  MODIFY vent_point         VARCHAR(20) NULL,
  MODIFY suggested_decision VARCHAR(20) NULL,
  MODIFY suggested_reasons  TEXT NULL,
  MODIFY decision           VARCHAR(30) NULL,
  ADD COLUMN client_prefers_visit TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN completeness_pct     TINYINT UNSIGNED NULL,
  ADD COLUMN outcome              VARCHAR(30) NULL,
  ADD COLUMN outcome_reasons      TEXT NULL COMMENT 'JSON list',
  ADD COLUMN email                VARCHAR(190) NULL,
  ADD COLUMN visit_slots          VARCHAR(120) NULL,
  ADD COLUMN address              VARCHAR(300) NULL,
  ADD COLUMN lat                  DECIMAL(9,6) NULL,
  ADD COLUMN lng                  DECIMAL(9,6) NULL,
  ADD COLUMN tower                VARCHAR(40) NULL,
  ADD COLUMN floor                TINYINT UNSIGNED NULL,
  ADD COLUMN building_age         VARCHAR(20) NULL,
  ADD COLUMN building             VARCHAR(20) NULL,
  ADD COLUMN total_area           INT UNSIGNED NULL,
  ADD COLUMN area_to_cover        INT UNSIGNED NULL,
  ADD COLUMN fresh_air            VARCHAR(20) NULL,
  ADD COLUMN dampness             VARCHAR(20) NULL,
  ADD COLUMN gaps                 VARCHAR(20) NULL,
  ADD COLUMN outside_near         VARCHAR(80) NULL;

-- Rows collected under CR-0001 keep a suggestion in the new terms.
UPDATE prechecks SET
  outcome = CASE suggested_decision WHEN 'site_visit' THEN 'visit_technical' ELSE 'staff_review' END,
  outcome_reasons = suggested_reasons,
  decision = CASE decision WHEN 'site_visit' THEN 'visit_technical' WHEN 'video_call' THEN 'staff_review'
                           WHEN 'remote_quote' THEN 'remote_ok' ELSE decision END;

CREATE TABLE IF NOT EXISTS precheck_rooms (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  precheck_id     INT UNSIGNED NOT NULL,
  room_no         TINYINT UNSIGNED NOT NULL,
  name            VARCHAR(60)  NULL,
  size            VARCHAR(40)  NULL,
  vent_point      VARCHAR(20)  NULL,
  glass_type      VARCHAR(20)  NULL,
  opening         VARCHAR(40)  NULL,
  reachable       VARCHAR(10)  NULL,
  socket_distance VARCHAR(10)  NULL,
  UNIQUE KEY uq_pcr (precheck_id, room_no),
  CONSTRAINT fk_pcr FOREIGN KEY (precheck_id) REFERENCES prechecks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO precheck_rooms (precheck_id, room_no, vent_point, glass_type)
  SELECT id, 1, vent_point, glass_type FROM prechecks WHERE vent_point IS NOT NULL;

ALTER TABLE precheck_photos
  ADD COLUMN room_no TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0 = whole property';

UPDATE precheck_photos SET room_no = 1 WHERE slot IN ('window_inside', 'outside_view', 'socket');

-- Personal links keep unfinished answers so they can be resumed.
ALTER TABLE share_links
  ADD COLUMN draft MEDIUMTEXT NULL COMMENT 'JSON';

ALTER TABLE inspections
  ADD COLUMN source VARCHAR(10) NOT NULL DEFAULT 'onsite';
