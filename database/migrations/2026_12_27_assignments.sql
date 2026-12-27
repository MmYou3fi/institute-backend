-- Assignments migration: assignments + assignment_attachments + assignment_student_states
--   + assignment_submissions + assignment_submission_files
-- Safe to run on an existing database. No existing table or data is dropped or changed.

-- 1. assignments
CREATE TABLE IF NOT EXISTS assignments (
    assignment_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    class_id INT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    description TEXT NOT NULL,
    due_at DATETIME NOT NULL,
    status ENUM('active', 'inactive', 'closed') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    closed_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (assignment_id),
    KEY idx_assignments_class_status (class_id, status),
    KEY idx_assignments_due_at (due_at),
    CONSTRAINT fk_assignments_class FOREIGN KEY (class_id)
        REFERENCES classes (class_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. assignment_attachments
CREATE TABLE IF NOT EXISTS assignment_attachments (
    attachment_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    assignment_id INT UNSIGNED NOT NULL,
    file_url VARCHAR(500) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_size BIGINT UNSIGNED NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (attachment_id),
    KEY idx_assignment_attachments_order (assignment_id, sort_order),
    CONSTRAINT fk_assignment_attachments_assignment FOREIGN KEY (assignment_id)
        REFERENCES assignments (assignment_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. assignment_student_states
CREATE TABLE IF NOT EXISTS assignment_student_states (
    state_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    assignment_id INT UNSIGNED NOT NULL,
    c_id INT UNSIGNED NOT NULL,
    status ENUM('pending', 'submitted', 'reopened') NOT NULL DEFAULT 'pending',
    reopened_at DATETIME NULL DEFAULT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (state_id),
    UNIQUE KEY uq_assignment_student_state (assignment_id, c_id),
    KEY idx_assignment_student_state_status (assignment_id, status),
    KEY idx_assignment_student_state_cid (c_id),
    CONSTRAINT fk_assignment_states_assignment FOREIGN KEY (assignment_id)
        REFERENCES assignments (assignment_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_assignment_states_enrollment FOREIGN KEY (c_id)
        REFERENCES class_student (c_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. assignment_submissions
CREATE TABLE IF NOT EXISTS assignment_submissions (
    submission_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    assignment_id INT UNSIGNED NOT NULL,
    c_id INT UNSIGNED NOT NULL,
    version_num SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (submission_id),
    UNIQUE KEY uq_assignment_submission_version (assignment_id, c_id, version_num),
    KEY idx_assignment_submissions_lookup (assignment_id, c_id, submitted_at),
    CONSTRAINT fk_assignment_submissions_assignment FOREIGN KEY (assignment_id)
        REFERENCES assignments (assignment_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_assignment_submissions_enrollment FOREIGN KEY (c_id)
        REFERENCES class_student (c_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. assignment_submission_files
CREATE TABLE IF NOT EXISTS assignment_submission_files (
    file_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    submission_id BIGINT UNSIGNED NOT NULL,
    file_url VARCHAR(500) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_size BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (file_id),
    KEY idx_submission_files_submission (submission_id),
    CONSTRAINT fk_submission_files_submission FOREIGN KEY (submission_id)
        REFERENCES assignment_submissions (submission_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
