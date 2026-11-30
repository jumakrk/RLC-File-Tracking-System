<?php
declare(strict_types=1);

/**
 * Upgrades an existing database in place. Runs automatically on the next page load after
 * new code is uploaded, so cPanel installs without Terminal access still upgrade.
 * Fresh installs get the latest schema from database/schema.sql and skip this.
 */
const SCHEMA_VERSION = 5;

function migrate(): void
{
    $v = (int) setting('schema_version', 1);
    if ($v >= SCHEMA_VERSION) return;

    if ($v < 2) {
        // v2: email invitations, verification and password reset links.
        q('ALTER TABLE users MODIFY password_hash VARCHAR(255) NULL');
        if (!column_exists('users', 'email_verified_at')) q('ALTER TABLE users ADD email_verified_at DATETIME NULL AFTER password_hash');
        if (!column_exists('users', 'invited_by')) q('ALTER TABLE users ADD invited_by INT UNSIGNED NULL AFTER email_verified_at');
        if (!column_exists('users', 'invited_at')) q('ALTER TABLE users ADD invited_at DATETIME NULL AFTER invited_by');
        // Everyone who already has a password has effectively proved their account.
        q('UPDATE users SET email_verified_at = COALESCE(last_login_at, created_at) WHERE password_hash IS NOT NULL AND email_verified_at IS NULL');
        q("CREATE TABLE IF NOT EXISTS user_tokens (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            purpose VARCHAR(20) NOT NULL,
            token_hash CHAR(64) NOT NULL UNIQUE,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_user (user_id, purpose),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    if ($v < 3) {
        // v3: report files missing / mark them found.
        if (!column_exists('files', 'missing_since')) {
            q('ALTER TABLE files ADD missing_since DATETIME NULL AFTER due_back_at, ADD missing_reported_by INT UNSIGNED NULL AFTER missing_since, ADD missing_note VARCHAR(255) NULL AFTER missing_reported_by, ADD KEY idx_missing (missing_since)');
        }
        q("INSERT IGNORE INTO permissions (slug, name, group_name) VALUES ('files.missing', 'Report files missing and mark them found', 'Custody')");
        q("INSERT IGNORE INTO role_permissions (role_id, permission_id) SELECT r.id, p.id FROM roles r JOIN permissions p ON p.slug = 'files.missing'");
    }

    if ($v < 4) {
        // v4: firm-specific roles. "User" becomes "Advocate" (same id, so everyone keeps their access);
        // Holding Over and Pupil start with Advocate's permissions; Read Only can only look.
        q("UPDATE roles SET slug = 'advocate', name = 'Advocate', description = 'Advocates: find, scan, hand over, request and return files.' WHERE slug = 'user'");
        q("INSERT IGNORE INTO roles (slug, name, description, rank_order) VALUES
            ('holding_over', 'Holding Over', 'Holding-over advocates: same file access as advocates by default.', 6),
            ('pupil', 'Pupil', 'Pupils: find, scan, hand over, request and return files.', 7),
            ('read_only', 'Read Only', 'Can view files and see where they are. Cannot move, request or change anything.', 8)");
        q("UPDATE roles SET rank_order = 5 WHERE slug = 'advocate'");
        foreach (['holding_over', 'pupil'] as $slug) {
            q("INSERT IGNORE INTO role_permissions (role_id, permission_id)
               SELECT r.id, rp.permission_id FROM roles r
               JOIN roles a ON a.slug = 'advocate' JOIN role_permissions rp ON rp.role_id = a.id
               WHERE r.slug = ?", [$slug]);
        }
        q("INSERT IGNORE INTO role_permissions (role_id, permission_id)
           SELECT r.id, p.id FROM roles r JOIN permissions p ON p.slug IN ('dashboard.view', 'files.view', 'users.view') WHERE r.slug = 'read_only'");
    }

    if ($v < 5) {
        // v5: fields printed on the Wakili-style file label.
        if (!column_exists('files', 'authorizing_name')) q('ALTER TABLE files ADD authorizing_name VARCHAR(120) NULL AFTER assisting_name');
    }

    set_setting('schema_version', (string) SCHEMA_VERSION);
    error_log('File Tracker database migrated from v' . $v . ' to v' . SCHEMA_VERSION);
}

function column_exists(string $table, string $column): bool
{
    return (bool) val('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$table, $column]);
}
