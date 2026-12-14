-- Online class settings: one row per class, holding the meeting link,
-- schedule and the teacher that owns the class.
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
