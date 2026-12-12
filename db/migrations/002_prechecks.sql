-- 002_prechecks: F08 public pre-check (CR-0001). Never edit after it is applied anywhere.

CREATE TABLE IF NOT EXISTS prechecks (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code               VARCHAR(20)  NOT NULL UNIQUE,
  status             VARCHAR(20)  NOT NULL DEFAULT 'new',
  name               VARCHAR(120) NOT NULL,
  mobile             VARCHAR(15)  NOT NULL,
  submitter_role     VARCHAR(20)  NULL,
  pin                CHAR(6)      NOT NULL,
  society            VARCHAR(120) NULL,
  property_type      VARCHAR(30)  NOT NULL,
  site_status        VARCHAR(30)  NULL,
  rooms              TINYINT UNSIGNED NOT NULL,
  area_band          VARCHAR(20)  NULL,
  vent_point         VARCHAR(20)  NOT NULL,
  glass_type         VARCHAR(20)  NULL,
  near_pollution     VARCHAR(10)  NULL,
  ac_type            VARCHAR(20)  NULL,
  society_permission VARCHAR(20)  NULL,
  video_link         VARCHAR(300) NULL,
  best_time          VARCHAR(60)  NULL,
  ref_code           VARCHAR(30)  NULL,
  share_link_id      INT UNSIGNED NULL,
  consent_at         DATETIME     NOT NULL,
  consent_version    VARCHAR(20)  NOT NULL,
  suggested_decision VARCHAR(20)  NOT NULL,
  suggested_reasons  TEXT         NOT NULL COMMENT 'JSON list',
  decision           VARCHAR(20)  NULL,
  decision_note      VARCHAR(255) NULL,
  decided_by         INT UNSIGNED NULL,
  decided_at         DATETIME     NULL,
  inspection_id      INT UNSIGNED NULL,
  ip_hash            CHAR(64)     NOT NULL,
  created_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_pc_status (status),
  KEY idx_pc_mobile (mobile, created_at),
  KEY idx_pc_ip (ip_hash, created_at),
  KEY idx_pc_pin (pin),
  KEY idx_pc_created (created_at),
  CONSTRAINT fk_pc_insp FOREIGN KEY (inspection_id) REFERENCES inspections(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS precheck_photos (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  precheck_id INT UNSIGNED NOT NULL,
  slot        VARCHAR(20)  NOT NULL,
  file_path   VARCHAR(255) NOT NULL COMMENT 'relative to storage_path',
  width       SMALLINT UNSIGNED NULL,
  height      SMALLINT UNSIGNED NULL,
  bytes       INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_pcp (precheck_id),
  CONSTRAINT fk_pcp FOREIGN KEY (precheck_id) REFERENCES prechecks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Personal pre-check links have no inspection yet. They carry the pre-fill and are single use.
ALTER TABLE share_links
  MODIFY inspection_id INT UNSIGNED NULL,
  ADD COLUMN prefill_name   VARCHAR(120) NULL,
  ADD COLUMN prefill_mobile VARCHAR(15)  NULL,
  ADD COLUMN used_at        DATETIME     NULL;
