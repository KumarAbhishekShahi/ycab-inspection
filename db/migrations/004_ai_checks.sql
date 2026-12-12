-- 004_ai_checks: F18 AI photo check. Never edit after it is applied anywhere.
-- file_key = the photo's random file name: it exists before the pre-check does.

CREATE TABLE IF NOT EXISTS ai_jobs (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  file_key    CHAR(32)     NOT NULL,
  file_path   VARCHAR(255) NOT NULL COMMENT 'relative to storage_path',
  context     TEXT         NOT NULL COMMENT 'JSON: slot and the answers sent to the provider',
  precheck_id INT UNSIGNED NULL,
  photo_id    INT UNSIGNED NULL,
  status      VARCHAR(10)  NOT NULL DEFAULT 'queued',
  attempts    TINYINT UNSIGNED NOT NULL DEFAULT 0,
  run_after   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_aij_key (file_key),
  KEY idx_aij_status (status, run_after),
  KEY idx_aij_pc (precheck_id),
  CONSTRAINT fk_aij_pc FOREIGN KEY (precheck_id) REFERENCES prechecks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_checks (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  file_key        CHAR(32)    NOT NULL,
  precheck_id     INT UNSIGNED NULL,
  photo_id        INT UNSIGNED NULL,
  provider        VARCHAR(30) NOT NULL,
  model           VARCHAR(80) NOT NULL,
  prompt_version  VARCHAR(30) NOT NULL,
  verdict         VARCHAR(10) NOT NULL,
  slot_match      VARCHAR(10) NULL,
  issues          TEXT        NULL COMMENT 'JSON',
  observed        TEXT        NULL COMMENT 'JSON',
  contradictions  TEXT        NULL COMMENT 'JSON',
  confidence      DECIMAL(3,2) NULL,
  client_tip      VARCHAR(200) NULL,
  latency_ms      INT UNSIGNED NOT NULL DEFAULT 0,
  raw             MEDIUMTEXT  NULL COMMENT 'cleared after 90 days',
  staff_flag_wrong TINYINT(1) NOT NULL DEFAULT 0,
  created_at      DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_aic_key (file_key, id),
  KEY idx_aic_pc (precheck_id),
  KEY idx_aic_created (created_at),
  CONSTRAINT fk_aic_pc FOREIGN KEY (precheck_id) REFERENCES prechecks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
