-- Online exam v1.1: versioned attempts and answer review.
-- No new table is created. Only exam_attempts gets four columns and a new unique key.
-- NOT executed by the implementation; run it manually after approval.
-- Existing rows stay valid: attempt_no = 1, is_latest = 1, retake_allowed = 0, reopened_at = NULL.
-- exam_answers and all other exam tables stay unchanged.

-- 1. Add versioning columns and the retake permission column.
ALTER TABLE exam_attempts
    ADD COLUMN attempt_no SMALLINT UNSIGNED NOT NULL DEFAULT 1 AFTER c_id,
    ADD COLUMN is_latest TINYINT(1) NOT NULL DEFAULT 1 AFTER attempt_no,
    ADD COLUMN retake_allowed TINYINT(1) NOT NULL DEFAULT 0 AFTER status,
    ADD COLUMN reopened_at DATETIME NULL DEFAULT NULL AFTER submitted_at;

-- 2. Replace UNIQUE (exam_id, c_id) with UNIQUE (exam_id, c_id, attempt_no)
--    and add the lookup index for the latest attempt.
ALTER TABLE exam_attempts
    ADD KEY idx_exam_attempts_exam_cid_latest (exam_id, c_id, is_latest),
    DROP INDEX uq_exam_attempts_exam_enrollment,
    ADD UNIQUE KEY uq_exam_attempts_exam_cid_no (exam_id, c_id, attempt_no);

-- 3. attempt_no starts from 1.
ALTER TABLE exam_attempts
    ADD CONSTRAINT chk_exam_attempts_no CHECK (attempt_no >= 1);

-- Check after running: the result must be empty (one latest attempt per student and exam).
-- SELECT exam_id, c_id, COUNT(*) AS total_rows, SUM(is_latest) AS latest_count
-- FROM exam_attempts
-- GROUP BY exam_id, c_id
-- HAVING latest_count <> 1;
