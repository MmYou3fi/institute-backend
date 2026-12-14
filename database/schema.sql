-- EIM schema; select the target database in the hosting control panel first.
SET NAMES utf8mb4;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. class_location (the place of a class, e.g. room 107)
CREATE TABLE IF NOT EXISTS class_location (
    l_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    location VARCHAR(100) NOT NULL,
    PRIMARY KEY(l_id),
    UNIQUE KEY uq_class_location_location (location)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. class_session (one row per session of a class)
CREATE TABLE IF NOT EXISTS class_session (
    session_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    class_id INT UNSIGNED NOT NULL,
    session_num SMALLINT UNSIGNED NOT NULL,
    status ENUM('scheduled', 'held', 'cancelled', 'postponed') NOT NULL DEFAULT 'scheduled',
    `date` DATE NULL,
    PRIMARY KEY(session_id),
    UNIQUE KEY uq_class_session_num (class_id , session_num),
    KEY idx_class_session_date (`date`),
    CONSTRAINT fk_class_session_class FOREIGN KEY (class_id)
    REFERENCES classes (class_id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. landing page: info (single row , admin only edits it)
CREATE TABLE IF NOT EXISTS info (
    info_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    about TEXT NULL,
    phone VARCHAR(30) NULL,
    email VARCHAR(120) NULL,
    address VARCHAR(255) NULL,
    PRIMARY KEY(info_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. landing page: slide_shows
CREATE TABLE IF NOT EXISTS slide_shows (
    slide_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(150) NOT NULL,
    description TEXT NULL,
    alt_text VARCHAR(200) NULL,
    badge VARCHAR(80) NULL,
    img_url VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY(slide_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. landing page: new_content
CREATE TABLE IF NOT EXISTS new_content (
    content_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug VARCHAR(160) NULL,
    title VARCHAR(150) NOT NULL,
    category VARCHAR(100) NULL DEFAULT 'عمومی',
    excerpt TEXT NULL,
    excerpt_mode ENUM('auto', 'manual') NOT NULL DEFAULT 'auto',
    description MEDIUMTEXT NULL,
    body_json MEDIUMTEXT NULL,
    keywords VARCHAR(500) NULL,
    img_url VARCHAR(255) NULL,
    image_alt VARCHAR(200) NULL,
    read_time_minutes SMALLINT UNSIGNED NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    published_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (content_id),
    KEY idx_new_content_slug (slug),
    KEY idx_new_content_published (is_published, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. landing page: professors
CREATE TABLE IF NOT EXISTS professors (
    professor_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    teacher_id INT UNSIGNED NULL,
    name VARCHAR(100) NOT NULL,
    skill VARCHAR(100) NULL,
    about TEXT NULL,
    img_url VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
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