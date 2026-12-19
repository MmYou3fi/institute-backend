-- Score system migration: assessments + scors
-- Safe to run on an existing database. No existing table or data is dropped.

CREATE TABLE IF NOT EXISTS assessments (
    assessment_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    class_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    max_score DECIMAL(6,2) NOT NULL DEFAULT 20.00,
    `date` DATE NOT NULL,
    note TEXT NULL,
    average DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    highest_score DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    finalized_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (assessment_id),
    KEY idx_assessments_class_date (class_id, `date`),
    CONSTRAINT fk_assessments_class FOREIGN KEY (class_id)
        REFERENCES classes (class_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT chk_assessments_max_positive CHECK (max_score > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS scors (
    score_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    assessment_id INT UNSIGNED NOT NULL,
    class_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    score DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    status ENUM('initial', 'protested', 'finalized') NOT NULL DEFAULT 'initial',
    protest TEXT NULL,
    protested_at TIMESTAMP NULL DEFAULT NULL,
    finalized_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (score_id),
    UNIQUE KEY uq_scors_assessment_student (assessment_id, user_id),
    KEY idx_scors_class_user (class_id, user_id),
    KEY idx_scors_user (user_id),
    KEY idx_scors_status (status),
    CONSTRAINT fk_scors_assessment FOREIGN KEY (assessment_id)
        REFERENCES assessments (assessment_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_scors_class FOREIGN KEY (class_id)
        REFERENCES classes (class_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_scors_user FOREIGN KEY (user_id)
        REFERENCES users (user_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT chk_scors_non_negative CHECK (score >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
