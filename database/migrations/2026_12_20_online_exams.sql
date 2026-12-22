-- Online exam migration: exams + exam_questions + exam_options + exam_attempts + exam_answers
-- Safe to run on an existing database. No existing table or data is dropped or changed.

-- 1. exams
CREATE TABLE IF NOT EXISTS exams (
    exam_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    class_id INT UNSIGNED NOT NULL,
    score_id INT UNSIGNED NULL DEFAULT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NULL,
    duration_minutes SMALLINT UNSIGNED NOT NULL,
    total_score DECIMAL(6,2) NOT NULL DEFAULT 20.00,
    start_at DATETIME NOT NULL,
    end_at DATETIME NOT NULL,
    status ENUM('draft', 'published', 'closed') NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (exam_id),
    UNIQUE KEY uq_exams_score (score_id),
    KEY idx_exams_class_status (class_id, status),
    KEY idx_exams_window (start_at, end_at),
    CONSTRAINT fk_exams_class FOREIGN KEY (class_id)
        REFERENCES classes (class_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_exams_assessment FOREIGN KEY (score_id)
        REFERENCES assessments (assessment_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,
    CONSTRAINT chk_exams_duration CHECK (duration_minutes > 0),
    CONSTRAINT chk_exams_total_score CHECK (total_score > 0),
    CONSTRAINT chk_exams_time_window CHECK (end_at > start_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. exam_questions
CREATE TABLE IF NOT EXISTS exam_questions (
    question_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    exam_id INT UNSIGNED NOT NULL,
    question_text TEXT NOT NULL,
    question_type ENUM('multiple_choice', 'true_false') NOT NULL,
    score DECIMAL(6,2) NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (question_id),
    KEY idx_exam_questions_exam_order (exam_id, sort_order),
    CONSTRAINT fk_exam_questions_exam FOREIGN KEY (exam_id)
        REFERENCES exams (exam_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT chk_exam_questions_score CHECK (score > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. exam_options
CREATE TABLE IF NOT EXISTS exam_options (
    option_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    question_id INT UNSIGNED NOT NULL,
    option_text VARCHAR(500) NOT NULL,
    is_correct TINYINT(1) NOT NULL DEFAULT 0,
    sort_order TINYINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (option_id),
    KEY idx_exam_options_question_order (question_id, sort_order),
    CONSTRAINT fk_exam_options_question FOREIGN KEY (question_id)
        REFERENCES exam_questions (question_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. exam_attempts
CREATE TABLE IF NOT EXISTS exam_attempts (
    attempt_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    exam_id INT UNSIGNED NOT NULL,
    c_id INT UNSIGNED NOT NULL,
    started_at DATETIME NOT NULL,
    submitted_at DATETIME NULL DEFAULT NULL,
    status ENUM('in_progress', 'completed', 'exited') NOT NULL DEFAULT 'in_progress',
    auto_score DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    final_score DECIMAL(6,2) NULL DEFAULT NULL,
    PRIMARY KEY (attempt_id),
    UNIQUE KEY uq_exam_attempts_exam_enrollment (exam_id, c_id),
    KEY idx_exam_attempts_c_id (c_id),
    KEY idx_exam_attempts_status (exam_id, status),
    CONSTRAINT fk_exam_attempts_exam FOREIGN KEY (exam_id)
        REFERENCES exams (exam_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_exam_attempts_enrollment FOREIGN KEY (c_id)
        REFERENCES class_student (c_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT chk_exam_attempts_scores CHECK (
        auto_score >= 0 AND (final_score IS NULL OR final_score >= 0)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. exam_answers
CREATE TABLE IF NOT EXISTS exam_answers (
    answer_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    attempt_id BIGINT UNSIGNED NOT NULL,
    question_id INT UNSIGNED NOT NULL,
    selected_option_id INT UNSIGNED NULL DEFAULT NULL,
    is_correct TINYINT(1) NOT NULL DEFAULT 0,
    earned_score DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    PRIMARY KEY (answer_id),
    UNIQUE KEY uq_exam_answers_attempt_question (attempt_id, question_id),
    KEY idx_exam_answers_question (question_id),
    KEY idx_exam_answers_option (selected_option_id),
    CONSTRAINT fk_exam_answers_attempt FOREIGN KEY (attempt_id)
        REFERENCES exam_attempts (attempt_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_exam_answers_question FOREIGN KEY (question_id)
        REFERENCES exam_questions (question_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_exam_answers_option FOREIGN KEY (selected_option_id)
        REFERENCES exam_options (option_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,
    CONSTRAINT chk_exam_answers_earned CHECK (earned_score >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
