-- 001_init: Phase 0/1 schema. Never edit after it is applied anywhere; add 002_*.sql instead.

CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  phone         VARCHAR(15)  NULL,
  role          VARCHAR(20)  NOT NULL DEFAULT 'engineer',
  password_hash VARCHAR(255) NOT NULL,
  active        TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inspections (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code               VARCHAR(20)  NULL UNIQUE,
  status             VARCHAR(20)  NOT NULL DEFAULT 'draft',
  -- 1 Client & site
  client_name        VARCHAR(120) NULL,
  persons_met        VARCHAR(200) NULL,
  contact_phone      VARCHAR(15)  NULL,
  site_address       VARCHAR(500) NULL,
  pin                CHAR(6)      NULL,
  lat                DECIMAL(9,6) NULL,
  lng                DECIMAL(9,6) NULL,
  inspected_at       DATETIME     NULL,
  -- 2 Area & units
  total_area         INT UNSIGNED NULL,
  area_to_cover      INT UNSIGNED NULL,
  units              TINYINT UNSIGNED NULL,
  -- 3 Technical assessment (codes from app/options.php)
  building_type      VARCHAR(30) NULL,
  sealing            VARCHAR(30) NULL,
  dampness           VARCHAR(30) NULL,
  leakages           VARCHAR(30) NULL,
  ac_type            VARCHAR(30) NULL,
  fresh_air          VARCHAR(30) NULL,
  site_type          VARCHAR(30) NULL,
  building           VARCHAR(30) NULL,
  outside_air        VARCHAR(30) NULL,
  -- 4 Installation
  installation_type  VARCHAR(30)  NULL,
  mounting_type      VARCHAR(30)  NULL,
  cutting            VARCHAR(200) NULL COMMENT 'comma-separated codes',
  glass_replacement  TINYINT(1)   NULL,
  glass_type         VARCHAR(30)  NULL,
  custom_grill       TINYINT(1)   NULL,
  ducting_required   TINYINT(1)   NULL,
  ducting_type       VARCHAR(30)  NULL,
  additional_requirements TEXT    NULL,
  glass_delivery_date DATE        NULL,
  units_now          TINYINT UNSIGNED NULL,
  same_for_all_units TINYINT(1)   NOT NULL DEFAULT 1,
  -- 6 Remarks / 7 Inspector / report
  remarks            TEXT         NULL,
  inspector_id       INT UNSIGNED NULL,
  pdf_path           VARCHAR(255) NULL,
  pdf_version        SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_by         INT UNSIGNED NULL,
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  submitted_at       DATETIME NULL,
  KEY idx_status (status),
  KEY idx_inspector (inspector_id),
  KEY idx_pin (pin),
  KEY idx_phone (contact_phone),
  KEY idx_created (created_at),
  CONSTRAINT fk_insp_inspector FOREIGN KEY (inspector_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inspection_materials (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  inspection_id INT UNSIGNED NOT NULL,
  unit_no       TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0 = all units',
  item_code     VARCHAR(30)  NOT NULL,
  qty           DECIMAL(8,2) NOT NULL,
  size          VARCHAR(50)  NULL,
  note          VARCHAR(200) NULL,
  KEY idx_mat_insp (inspection_id),
  CONSTRAINT fk_mat_insp FOREIGN KEY (inspection_id) REFERENCES inspections(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS photos (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  inspection_id INT UNSIGNED NOT NULL,
  category      VARCHAR(20)  NOT NULL,
  unit_no       TINYINT UNSIGNED NOT NULL DEFAULT 0,
  file_path     VARCHAR(255) NOT NULL COMMENT 'relative to storage_path',
  caption       VARCHAR(150) NULL,
  width         SMALLINT UNSIGNED NULL,
  height        SMALLINT UNSIGNED NULL,
  bytes         INT UNSIGNED NULL,
  sort          SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  uploaded_by   INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_photo_insp (inspection_id, category, sort),
  CONSTRAINT fk_photo_insp FOREIGN KEY (inspection_id) REFERENCES inspections(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS status_history (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  inspection_id INT UNSIGNED NOT NULL,
  from_status   VARCHAR(20) NULL,
  to_status     VARCHAR(20) NOT NULL,
  user_id       INT UNSIGNED NULL,
  note          VARCHAR(255) NULL,
  at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_sh_insp (inspection_id),
  CONSTRAINT fk_sh_insp FOREIGN KEY (inspection_id) REFERENCES inspections(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS share_links (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  token_hash    CHAR(64)    NOT NULL UNIQUE COMMENT 'sha256 of the token; raw token only in the URL',
  inspection_id INT UNSIGNED NOT NULL,
  purpose       VARCHAR(20) NOT NULL COMMENT 'report | customer_upload',
  expires_at    DATETIME    NOT NULL,
  created_by    INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sl_insp FOREIGN KEY (inspection_id) REFERENCES inspections(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_log (
  id        BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id   INT UNSIGNED NULL,
  action    VARCHAR(40)  NOT NULL,
  entity    VARCHAR(30)  NULL,
  entity_id INT UNSIGNED NULL,
  ip        VARCHAR(45)  NULL,
  detail    VARCHAR(255) NULL,
  at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_entity (entity, entity_id),
  KEY idx_audit_at (at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id       BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(150) NOT NULL,
  ip       VARCHAR(45)  NULL,
  at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_la_user_at (username, at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
