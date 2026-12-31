-- Backup & Support migration: backup_logs + support_tickets
--   + support_ticket_attachments + backup_auth_attempts
-- Safe to run on an existing database. No existing table or data is dropped or changed.
-- NOT executed by the implementation; run it manually after approval.

-- 1. Backup and restore history (backup_logs)
CREATE TABLE IF NOT EXISTS backup_logs (
    log_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    backup_code CHAR(6) NOT NULL,
    type ENUM('backup', 'restore') NOT NULL,
    admin_user_id INT UNSIGNED NOT NULL,
    status ENUM('success', 'failed') NOT NULL,
    tables_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    total_rows BIGINT UNSIGNED NOT NULL DEFAULT 0,
    file_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
    file_name VARCHAR(255) NULL DEFAULT NULL,
    manifest_sha256 CHAR(64) NULL DEFAULT NULL,
    error_summary TEXT NULL,
    details_json MEDIUMTEXT NULL,
    ip_address VARCHAR(45) NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (log_id),
    UNIQUE KEY uq_backup_logs_code (backup_code),
    KEY idx_backup_logs_type_status (type, status),
    KEY idx_backup_logs_created_at (created_at),
    CONSTRAINT fk_backup_logs_admin FOREIGN KEY (admin_user_id)
        REFERENCES users (user_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT chk_backup_code_6digits CHECK (backup_code REGEXP '^[0-9]{6}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Support tickets (message is kept even when SMTP fails)
CREATE TABLE IF NOT EXISTS support_tickets (
    ticket_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ticket_code CHAR(6) NOT NULL,
    admin_user_id INT UNSIGNED NOT NULL,
    subject VARCHAR(180) NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    institute_name VARCHAR(150) NOT NULL,
    email VARCHAR(160) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('pending', 'sent', 'failed') NOT NULL DEFAULT 'pending',
    smtp_error TEXT NULL,
    sent_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ticket_id),
    UNIQUE KEY uq_support_tickets_code (ticket_code),
    KEY idx_support_tickets_status_created (status, created_at),
    CONSTRAINT fk_support_tickets_admin FOREIGN KEY (admin_user_id)
        REFERENCES users (user_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Attachments of support tickets
CREATE TABLE IF NOT EXISTS support_ticket_attachments (
    attachment_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ticket_id BIGINT UNSIGNED NOT NULL,
    file_url VARCHAR(500) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_size BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (attachment_id),
    KEY idx_ticket_attachments_ticket (ticket_id),
    CONSTRAINT fk_ticket_attachments_ticket FOREIGN KEY (ticket_id)
        REFERENCES support_tickets (ticket_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Failed admin password checks for sensitive backup/restore operations
CREATE TABLE IF NOT EXISTS backup_auth_attempts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    admin_user_id INT UNSIGNED NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    action ENUM('backup', 'restore') NOT NULL,
    succeeded TINYINT(1) NOT NULL DEFAULT 0,
    attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_backup_auth_lookup (admin_user_id, attempted_at),
    CONSTRAINT fk_backup_auth_admin FOREIGN KEY (admin_user_id)
        REFERENCES users (user_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
