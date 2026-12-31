-- 1. Database
CREATE DATABASE IF NOT EXISTS institute_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE institute_db;

-- 2. users
CREATE TABLE IF NOT EXISTS users(
    user_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    national_code CHAR(10) NULL,
    password VARCHAR(255) NOT NULL,
    fullname VARCHAR(100) NOT NULL,
    phone VARCHAR(15) NULL,
    address VARCHAR(255) NULL,
    skill VARCHAR(100) NULL,
    img_url VARCHAR(255) NULL,
    role ENUM('admin' , 'teacher' , 'student') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY(user_id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_national_code (national_code),
    KEY idx_users_role (role)
) ENGINE=InnoDB;

-- 3. class_location (the place of a class, e.g. room 107)
CREATE TABLE IF NOT EXISTS class_location (
    l_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    location VARCHAR(100) NOT NULL,
    PRIMARY KEY(l_id),
    UNIQUE KEY uq_class_location_location (location)
) ENGINE=InnoDB;

-- 4. classes (user_id is the teacher)
CREATE TABLE IF NOT EXISTS classes (
    class_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(150) NOT NULL,
    class_num VARCHAR(20) NOT NULL,
    sessions SMALLINT UNSIGNED NOT NULL,
    s_date DATE NOT NULL,
    e_date DATE NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    l_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY(class_id),
    UNIQUE KEY uq_classes_number (class_num),
    KEY idx_classes_user (user_id),
    KEY idx_classes_location (l_id),
    CONSTRAINT fk_classes_user FOREIGN KEY (user_id)
    REFERENCES users (user_id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
    CONSTRAINT fk_classes_location FOREIGN KEY (l_id)
    REFERENCES class_location (l_id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
    CONSTRAINT chk_classes_dates CHECK (e_date >= s_date)
) ENGINE=InnoDB;

-- 5. class_student (user_id is the student)
CREATE TABLE IF NOT EXISTS class_student (
    c_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    class_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    PRIMARY KEY(c_id),
    UNIQUE KEY uq_class_student (class_id , user_id),
    KEY idx_class_student_user (user_id),
    CONSTRAINT fk_class_student_class FOREIGN KEY (class_id)
    REFERENCES classes (class_id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
    CONSTRAINT fk_class_student_user FOREIGN KEY (user_id)
    REFERENCES users (user_id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 6. class_time (day: 0 = saturday ... 6 = friday)
CREATE TABLE IF NOT EXISTS class_time (
    t_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    class_id INT UNSIGNED NOT NULL,
    day TINYINT UNSIGNED NOT NULL,
    s_clock TIME NOT NULL,
    e_clock TIME NOT NULL,
    PRIMARY KEY(t_id),
    KEY idx_class_time_class (class_id),
    CONSTRAINT fk_class_time_class FOREIGN KEY (class_id)
    REFERENCES classes (class_id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
    CONSTRAINT chk_class_time_day CHECK (day BETWEEN 0 AND 6),
    CONSTRAINT chk_class_time_range CHECK (e_clock > s_clock)
) ENGINE=InnoDB;

-- 7. class_session (one row per session of a class)
CREATE TABLE IF NOT EXISTS class_session (
    session_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    class_id INT UNSIGNED NOT NULL,
    session_num SMALLINT UNSIGNED NOT NULL,
    status ENUM('scheduled', 'held', 'cancelled', 'postponed') NOT NULL DEFAULT 'scheduled',
    `date` DATE NOT NULL,
    PRIMARY KEY(session_id),
    UNIQUE KEY uq_class_session_num (class_id , session_num),
    KEY idx_class_session_date (`date`),
    CONSTRAINT fk_class_session_class FOREIGN KEY (class_id)
    REFERENCES classes (class_id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 8. landing page: info (single row , admin only edits it)
CREATE TABLE IF NOT EXISTS info (
    info_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    about TEXT NULL,
    phone VARCHAR(30) NULL,
    email VARCHAR(120) NULL,
    address VARCHAR(255) NULL,
    PRIMARY KEY(info_id)
) ENGINE=InnoDB;

-- 9. landing page: slide_shows
CREATE TABLE IF NOT EXISTS slide_shows (
    slide_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(150) NOT NULL,
    description TEXT NULL,
    img_url VARCHAR(255) NULL,
    PRIMARY KEY(slide_id)
) ENGINE=InnoDB;

-- 10. landing page: new_content
CREATE TABLE IF NOT EXISTS new_content (
    content_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(150) NOT NULL,
    description TEXT NULL,
    img_url VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY(content_id)
) ENGINE=InnoDB;

-- 11. landing page: professors
CREATE TABLE IF NOT EXISTS professors (
    professor_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    skill VARCHAR(100) NULL,
    about TEXT NULL,
    img_url VARCHAR(255) NULL,
    PRIMARY KEY(professor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. landing page: statistics (e.g. number of students, years of experience)
CREATE TABLE IF NOT EXISTS statistics (
    statistic_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(150) NOT NULL,
    value VARCHAR(100) NOT NULL,
    PRIMARY KEY(statistic_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. online_class (one row per class; user_id is the teacher)
CREATE TABLE IF NOT EXISTS online_class (
    oc_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    class_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    url VARCHAR(500) NULL,
    s_time TIME NULL,
    e_time TIME NULL,
    `date` DATE NULL,
    note TEXT NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'inactive',
    create_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (oc_id),
    UNIQUE KEY uq_online_class_class (class_id),
    KEY idx_online_class_user (user_id),
    KEY idx_online_class_status (status),
    CONSTRAINT fk_online_class_class FOREIGN KEY (class_id)
    REFERENCES classes (class_id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
    CONSTRAINT fk_online_class_user FOREIGN KEY (user_id)
    REFERENCES users (user_id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. assessments (one row per assessment of a class)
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

-- 15. scors (one score row per student per assessment)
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

-- 16. exams (one row per online exam of a class)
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

-- 17. exam_questions (one row per question of an exam)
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

-- 18. exam_options (one row per option of a question)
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

-- 19. exam_attempts (versioned attempts: one latest row per student enrollment per exam)
CREATE TABLE IF NOT EXISTS exam_attempts (
    attempt_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    exam_id INT UNSIGNED NOT NULL,
    c_id INT UNSIGNED NOT NULL,
    attempt_no SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    is_latest TINYINT(1) NOT NULL DEFAULT 1,
    started_at DATETIME NOT NULL,
    submitted_at DATETIME NULL DEFAULT NULL,
    reopened_at DATETIME NULL DEFAULT NULL,
    status ENUM('in_progress', 'completed', 'exited') NOT NULL DEFAULT 'in_progress',
    retake_allowed TINYINT(1) NOT NULL DEFAULT 0,
    auto_score DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    final_score DECIMAL(6,2) NULL DEFAULT NULL,
    PRIMARY KEY (attempt_id),
    UNIQUE KEY uq_exam_attempts_exam_cid_no (exam_id, c_id, attempt_no),
    KEY idx_exam_attempts_exam_cid_latest (exam_id, c_id, is_latest),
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
    ),
    CONSTRAINT chk_exam_attempts_no CHECK (attempt_no >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 20. exam_answers (one row per answered question in an attempt)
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

-- 21. assignments (one row per assignment of a class)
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

-- 22. assignment_attachments (teacher images for an assignment)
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

-- 23. assignment_student_states (independent state per student per assignment)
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

-- 24. assignment_submissions (versioned submissions per student)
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

-- 25. assignment_submission_files (files of each submission version)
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

-- 26. backup_logs (backup and restore history)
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

-- 27. support_tickets (support tickets kept even when SMTP fails)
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

-- 28. support_ticket_attachments (files of support tickets)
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

-- 29. backup_auth_attempts (admin password re-check attempts)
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
