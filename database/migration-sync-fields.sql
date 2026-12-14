-- Apply once to an existing database after taking a backup.
SET NAMES utf8mb4;

ALTER TABLE slide_shows
    ADD COLUMN alt_text VARCHAR(200) NULL AFTER description,
    ADD COLUMN badge VARCHAR(80) NULL AFTER alt_text,
    ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER img_url;

ALTER TABLE new_content
    ADD COLUMN slug VARCHAR(160) NULL AFTER content_id,
    ADD COLUMN category VARCHAR(100) NULL DEFAULT 'عمومی' AFTER title,
    ADD COLUMN excerpt TEXT NULL AFTER category,
    ADD COLUMN excerpt_mode ENUM('auto', 'manual') NOT NULL DEFAULT 'auto' AFTER excerpt,
    MODIFY COLUMN description MEDIUMTEXT NULL,
    ADD COLUMN body_json MEDIUMTEXT NULL AFTER description,
    ADD COLUMN keywords VARCHAR(500) NULL AFTER body_json,
    ADD COLUMN image_alt VARCHAR(200) NULL AFTER img_url,
    ADD COLUMN read_time_minutes SMALLINT UNSIGNED NULL AFTER image_alt,
    ADD COLUMN is_published TINYINT(1) NOT NULL DEFAULT 1 AFTER read_time_minutes,
    ADD COLUMN published_at DATETIME NULL AFTER is_published,
    ADD KEY idx_new_content_slug (slug),
    ADD KEY idx_new_content_published (is_published, created_at);

ALTER TABLE professors
    ADD COLUMN teacher_id INT UNSIGNED NULL AFTER professor_id,
    ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER img_url;
