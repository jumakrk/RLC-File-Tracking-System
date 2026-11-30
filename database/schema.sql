-- RLC Advocates LLP File Tracker schema
-- MySQL 5.7+/8.0 or MariaDB 10.3+ (standard on cPanel). Charset utf8mb4.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS roles (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug          VARCHAR(40)  NOT NULL UNIQUE,
  name          VARCHAR(80)  NOT NULL,
  description   VARCHAR(255) NULL,
  rank_order    TINYINT UNSIGNED NOT NULL DEFAULT 50,
  is_system     TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permissions (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug        VARCHAR(60)  NOT NULL UNIQUE,
  name        VARCHAR(120) NOT NULL,
  group_name  VARCHAR(60)  NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
  role_id       INT UNSIGNED NOT NULL,
  permission_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name            VARCHAR(120) NOT NULL,
  email           VARCHAR(160) NOT NULL UNIQUE,
  phone           VARCHAR(40)  NULL,
  extension       VARCHAR(20)  NULL,
  department      VARCHAR(80)  NULL,
  desk_location   VARCHAR(120) NULL COMMENT 'Where to physically find this person, e.g. 5th Floor, Litigation wing',
  role_id         INT UNSIGNED NOT NULL,
  password_hash   VARCHAR(255) NULL COMMENT 'NULL until the person accepts their invitation',
  email_verified_at DATETIME NULL,
  invited_by      INT UNSIGNED NULL,
  invited_at      DATETIME NULL,
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  must_change_pw  TINYINT(1) NOT NULL DEFAULT 0,
  theme           VARCHAR(10)  NOT NULL DEFAULT 'system',
  last_login_at   DATETIME NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NULL,
  FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS locations (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name      VARCHAR(120) NOT NULL UNIQUE,
  is_registry TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS files (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  file_no           VARCHAR(80)  NOT NULL,
  file_no_norm      VARCHAR(80)  NOT NULL,
  volume            SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  title             VARCHAR(255) NOT NULL,
  client_name       VARCHAR(255) NULL,
  practice_area     VARCHAR(120) NULL,
  advocate_name     VARCHAR(120) NULL,
  advocate_id       INT UNSIGNED NULL,
  status            ENUM('open','dormant','closed','archived') NOT NULL DEFAULT 'open',
  home_location     VARCHAR(120) NULL COMMENT 'Shelf / cabinet the file lives in when not out',
  current_holder_id INT UNSIGNED NULL COMMENT 'NULL means the file is at current_location',
  current_location  VARCHAR(120) NULL,
  checked_out_at    DATETIME NULL,
  due_back_at       DATETIME NULL,
  missing_since     DATETIME NULL COMMENT 'Set when reported lost/missing',
  missing_reported_by INT UNSIGNED NULL,
  missing_note      VARCHAR(255) NULL,
  qr_token          CHAR(24) NOT NULL UNIQUE,
  label_printed_at  DATETIME NULL,
  is_confidential   TINYINT(1) NOT NULL DEFAULT 0,
  assisting_name    VARCHAR(120) NULL,
  authorizing_name  VARCHAR(120) NULL COMMENT 'Authorizing / approval partner, printed on the label',
  latest_progress   TEXT NULL COMMENT 'Most recent progress entry from Wakili',
  wakili_ref        VARCHAR(80) NULL COMMENT 'Wakili internal file_id',
  wakili_status     VARCHAR(60) NULL COMMENT 'Raw Wakili status, e.g. In Abeyance',
  wakili_synced_at  DATETIME NULL,
  opened_on         DATE NULL,
  closed_on         DATE NULL,
  notes             TEXT NULL,
  created_by        INT UNSIGNED NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NULL,
  UNIQUE KEY uq_file_volume (file_no, volume),
  KEY idx_norm (file_no_norm),
  KEY idx_holder (current_holder_id),
  KEY idx_status (status),
  KEY idx_missing (missing_since),
  KEY idx_client (client_name(60)),
  FOREIGN KEY (current_holder_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (advocate_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS file_movements (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  file_id       INT UNSIGNED NOT NULL,
  action        VARCHAR(30) NOT NULL COMMENT 'created, scan_take, transfer, return, take, undo, status',
  from_user_id  INT UNSIGNED NULL,
  to_user_id    INT UNSIGNED NULL,
  location      VARCHAR(120) NULL,
  by_user_id    INT UNSIGNED NULL,
  method        VARCHAR(10) NOT NULL DEFAULT 'manual' COMMENT 'qr, manual, system',
  note          VARCHAR(255) NULL,
  ip            VARCHAR(45) NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_file (file_id, created_at),
  KEY idx_created (created_at),
  FOREIGN KEY (file_id) REFERENCES files(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS file_requests (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  file_id       INT UNSIGNED NOT NULL,
  requested_by  INT UNSIGNED NOT NULL,
  needed_by     DATE NULL,
  note          VARCHAR(255) NULL,
  status        ENUM('pending','fulfilled','cancelled') NOT NULL DEFAULT 'pending',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  closed_at     DATETIME NULL,
  KEY idx_status (status),
  FOREIGN KEY (file_id) REFERENCES files(id) ON DELETE CASCADE,
  FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS file_watchers (
  user_id INT UNSIGNED NOT NULL,
  file_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, file_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (file_id) REFERENCES files(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  type        VARCHAR(30) NOT NULL,
  title       VARCHAR(160) NOT NULL,
  body        VARCHAR(255) NULL,
  link        VARCHAR(255) NULL,
  read_at     DATETIME NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_user (user_id, read_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_log (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NULL,
  action      VARCHAR(60) NOT NULL,
  entity      VARCHAR(30) NULL,
  entity_id   INT UNSIGNED NULL,
  details     TEXT NULL,
  ip          VARCHAR(45) NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_tokens (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  purpose     VARCHAR(20) NOT NULL COMMENT 'invite, reset, setup',
  token_hash  CHAR(64) NOT NULL UNIQUE COMMENT 'SHA-256 of the emailed token; the token itself is never stored',
  expires_at  DATETIME NOT NULL,
  used_at     DATETIME NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_user (user_id, purpose),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email       VARCHAR(160) NOT NULL,
  ip          VARCHAR(45) NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ip (ip, created_at),
  KEY idx_email (email, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  skey    VARCHAR(60) PRIMARY KEY,
  svalue  TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sync_runs (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  source      VARCHAR(20) NOT NULL COMMENT 'csv or wakili',
  started_at  DATETIME NOT NULL,
  finished_at DATETIME NULL,
  created     INT UNSIGNED NOT NULL DEFAULT 0,
  updated     INT UNSIGNED NOT NULL DEFAULT 0,
  skipped     INT UNSIGNED NOT NULL DEFAULT 0,
  status      VARCHAR(20) NOT NULL DEFAULT 'running',
  message     TEXT NULL,
  user_id     INT UNSIGNED NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------
-- Seed: roles
-- ---------------------------------------------------------------
INSERT IGNORE INTO roles (slug, name, description, rank_order) VALUES
 ('super_admin','Super Admin','Full access. Only role that can change roles and permissions.',1),
 ('admin','Admin','Runs the system day to day. Everything except roles and permissions.',2),
 ('registrar','Registrar','Owns the file registry: opens, labels, issues and receives files.',3),
 ('secretary','Secretary','Moves files for advocates, prints labels, raises requests.',4),
 ('advocate','Advocate','Advocates: find, scan, hand over, request and return files.',5),
 ('holding_over','Holding Over','Holding-over advocates: same file access as advocates by default.',6),
 ('pupil','Pupil','Pupils: find, scan, hand over, request and return files.',7),
 ('read_only','Read Only','Can view files and see where they are. Cannot move, request or change anything.',8);

-- ---------------------------------------------------------------
-- Seed: permissions
-- ---------------------------------------------------------------
INSERT IGNORE INTO permissions (slug, name, group_name) VALUES
 ('dashboard.view','View dashboard','General'),
 ('files.view','View and search files','Files'),
 ('files.view_confidential','View files marked confidential','Files'),
 ('files.create','Open new file records','Files'),
 ('files.edit','Edit file details','Files'),
 ('files.delete','Delete file records','Files'),
 ('files.status','Close, archive or reopen files','Files'),
 ('custody.scan','Take custody by scanning a QR label','Custody'),
 ('custody.transfer','Hand files over to another person','Custody'),
 ('custody.return','Return files to the registry','Custody'),
 ('custody.override','Move any file regardless of who holds it','Custody'),
 ('files.missing','Report files missing and mark them found','Custody'),
 ('custody.desk_mode','Registry desk mode (bulk check-in / issue)','Custody'),
 ('requests.create','Request a file','Requests'),
 ('requests.manage','Manage all file requests','Requests'),
 ('labels.print','Print QR file labels','Labels'),
 ('movements.view_all','View all movement history','Reports'),
 ('reports.view','View reports and export data','Reports'),
 ('audit.view','View the audit log','Reports'),
 ('users.view','View staff directory','People'),
 ('users.manage','Create, edit and deactivate users','People'),
 ('import.run','Import files from Wakili CSV/Excel export','Integration'),
 ('sync.manage','Configure and run Wakili sync','Integration'),
 ('settings.manage','Manage settings and locations','System');

-- super_admin: everything (also enforced in code)
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p WHERE r.slug = 'super_admin';

-- admin: everything (roles/permissions screen is hard-locked to super_admin in code)
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p WHERE r.slug = 'admin';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.slug IN (
 'dashboard.view','files.view','files.view_confidential','files.create','files.edit','files.status',
 'custody.scan','custody.transfer','custody.return','custody.override','custody.desk_mode','files.missing',
 'requests.create','requests.manage','labels.print','movements.view_all','reports.view','users.view','import.run'
) WHERE r.slug = 'registrar';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.slug IN (
 'dashboard.view','files.view','custody.scan','custody.transfer','custody.return','files.missing',
 'requests.create','labels.print','movements.view_all','users.view'
) WHERE r.slug = 'secretary';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.slug IN (
 'dashboard.view','files.view','custody.scan','custody.transfer','custody.return','files.missing','requests.create','users.view'
) WHERE r.slug IN ('advocate','holding_over','pupil');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.slug IN (
 'dashboard.view','files.view','users.view'
) WHERE r.slug = 'read_only';

INSERT IGNORE INTO locations (name, is_registry) VALUES
 ('Main Registry', 1), ('Archive Room', 0), ('Strong Room', 0), ('Off-site Storage', 0), ('At Court', 0);

INSERT IGNORE INTO settings (skey, svalue) VALUES
 ('overdue_days','7'),
 ('undo_window_minutes','5'),
 ('practice_areas','Banking and Finance\nCorporate and Commercial\nProperty and Conveyancing\nDispute Resolution\nArbitration\nSuccession and Trusts\nEstate Planning\nEmployment\nTechnology\nAviation\nIntellectual Property'),
 ('wakili_sync_enabled','0'),
 ('schema_version','5'),
 ('wakili_last_sync',NULL);
