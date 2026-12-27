<?php

declare(strict_types=1);

namespace Models;

use Core\Database;
use Helpers\JalaliDate;
use PDO;

final class Assignment
{
    private const ROW_SELECT = "SELECT a.assignment_id, a.class_id, a.title, a.description, a.due_at,
            a.status, a.created_at, a.updated_at, a.closed_at,
            DATE_FORMAT(a.due_at, '%Y-%m-%d') AS due_date_greg,
            DATE_FORMAT(a.due_at, '%H:%i') AS due_time,
            c.title AS course_title, c.user_id AS teacher_id, u.fullname AS teacher_name,
            (SELECT COUNT(*) FROM assignment_attachments aa WHERE aa.assignment_id = a.assignment_id) AS attachments_count,
            (SELECT COUNT(*) FROM class_student cs WHERE cs.class_id = a.class_id) AS total_students,
            (SELECT COUNT(*) FROM assignment_student_states st WHERE st.assignment_id = a.assignment_id AND st.status = 'submitted') AS submitted_students_count,
            (SELECT COUNT(*) FROM assignment_student_states st2 WHERE st2.assignment_id = a.assignment_id AND st2.status = 'reopened') AS reopened_students_count
        FROM assignments a
        JOIN classes c ON c.class_id = a.class_id
        JOIN users u ON u.user_id = c.user_id";

    // ------------------------------------------------------------------
    // URLs (protected download endpoints, never disk paths)
    // ------------------------------------------------------------------

    public static function attachmentFileUrl(int $attachmentId): string
    {
        return '/api/files/attachments/' . $attachmentId;
    }

    public static function submissionFileUrl(int $fileId): string
    {
        return '/api/files/submissions/' . $fileId;
    }

    // ------------------------------------------------------------------
    // Listings
    // ------------------------------------------------------------------

    public static function teacherCourses(int $teacherId): array
    {
        return Score::teacherCourses($teacherId);
    }

    public static function studentCourses(int $studentId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT c.class_id, c.title
             FROM class_student cs
             JOIN classes c ON c.class_id = cs.class_id
             WHERE cs.user_id = :student_id
             ORDER BY c.class_id DESC'
        );
        $statement->execute(['student_id' => $studentId]);

        return array_map(static fn (array $row): array => [
            'class_id' => (int) $row['class_id'],
            'title' => $row['title'],
        ], $statement->fetchAll());
    }

    public static function teacherAssignments(int $teacherId, ?int $classId, string $search): array
    {
        $where = ' WHERE c.user_id = :teacher_id';
        $params = ['teacher_id' => $teacherId];

        if ($classId !== null) {
            $where .= ' AND a.class_id = :class_id';
            $params['class_id'] = $classId;
        }

        if ($search !== '') {
            $like = '%' . addcslashes($search, '\\%_') . '%';
            $where .= ' AND (a.title LIKE :search_title OR c.title LIKE :search_course)';
            $params['search_title'] = $like;
            $params['search_course'] = $like;
        }

        $statement = Database::connection()->prepare(
            self::ROW_SELECT . $where . ' ORDER BY a.created_at DESC, a.assignment_id DESC'
        );
        $statement->execute($params);

        return array_map(static fn (array $row): array => self::shape($row, false), $statement->fetchAll());
    }

    public static function adminAssignments(?int $classId, string $search): array
    {
        $where = '';
        $params = [];

        if ($classId !== null) {
            $where .= ($where === '' ? ' WHERE ' : ' AND ') . 'a.class_id = :class_id';
            $params['class_id'] = $classId;
        }

        if ($search !== '') {
            $like = '%' . addcslashes($search, '\\%_') . '%';
            $where .= ($where === '' ? ' WHERE ' : ' AND ')
                . ' (a.title LIKE :search_title OR c.title LIKE :search_course OR u.fullname LIKE :search_teacher)';
            $params['search_title'] = $like;
            $params['search_course'] = $like;
            $params['search_teacher'] = $like;
        }

        $statement = Database::connection()->prepare(
            self::ROW_SELECT . $where . ' ORDER BY a.created_at DESC, a.assignment_id DESC'
        );
        $statement->execute($params);

        return array_map(static fn (array $row): array => self::shape($row, true), $statement->fetchAll());
    }

    public static function row(int $assignmentId): ?array
    {
        $statement = Database::connection()->prepare(self::ROW_SELECT . ' WHERE a.assignment_id = :assignment_id');
        $statement->execute(['assignment_id' => $assignmentId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public static function lock(int $assignmentId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM assignments WHERE assignment_id = :assignment_id FOR UPDATE'
        );
        $statement->execute(['assignment_id' => $assignmentId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public static function shape(array $row, bool $withTeacher): array
    {
        $status = (string) $row['status'];
        $canManage = $status !== 'closed';
        $data = [
            'assignment_id' => (int) $row['assignment_id'],
            'class_id' => (int) $row['class_id'],
            'course_title' => $row['course_title'],
        ];

        if ($withTeacher) {
            $data['teacher_id'] = (int) $row['teacher_id'];
            $data['teacher_name'] = $row['teacher_name'];
        }

        return $data + [
            'title' => $row['title'],
            'description' => $row['description'],
            'due_date' => JalaliDate::fromGregorian($row['due_date_greg']),
            'due_time' => $row['due_time'],
            'due_at' => Score::iso($row['due_at']),
            'status' => $status,
            'attachments_count' => (int) $row['attachments_count'],
            'total_students' => (int) $row['total_students'],
            'submitted_students_count' => (int) $row['submitted_students_count'],
            'reopened_students_count' => (int) $row['reopened_students_count'],
            'can_edit' => $canManage,
            'can_toggle_status' => $canManage,
            'can_close' => $canManage,
            'can_delete' => $canManage,
            'can_view_status' => true,
            'created_at' => Score::iso($row['created_at']),
            'closed_at' => Score::iso($row['closed_at']),
        ];
    }

    public static function detail(array $row, bool $withTeacher): array
    {
        return self::shape($row, $withTeacher) + [
            'attachments' => self::attachments((int) $row['assignment_id']),
        ];
    }

    // ------------------------------------------------------------------
    // Attachments
    // ------------------------------------------------------------------

    public static function attachments(int $assignmentId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT attachment_id, file_name, mime_type, file_size, sort_order, created_at
             FROM assignment_attachments
             WHERE assignment_id = :assignment_id
             ORDER BY sort_order, attachment_id'
        );
        $statement->execute(['assignment_id' => $assignmentId]);

        return array_map(static fn (array $row): array => self::shapeAttachment($row), $statement->fetchAll());
    }

    /**
     * @param int[] $assignmentIds
     * @return array<int, array<int, array<string, mixed>>> assignment_id => attachments
     */
    public static function attachmentsByAssignment(array $assignmentIds): array
    {
        $assignmentIds = array_values(array_unique(array_map('intval', $assignmentIds)));

        if ($assignmentIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($assignmentIds), '?'));
        $statement = Database::connection()->prepare(
            'SELECT assignment_id, attachment_id, file_name, mime_type, file_size, sort_order, created_at
             FROM assignment_attachments
             WHERE assignment_id IN (' . $placeholders . ')
             ORDER BY sort_order, attachment_id'
        );
        $statement->execute($assignmentIds);

        $grouped = [];

        foreach ($statement->fetchAll() as $row) {
            $grouped[(int) $row['assignment_id']][] = self::shapeAttachment($row);
        }

        return $grouped;
    }

    public static function attachmentCount(int $assignmentId): int
    {
        $statement = Database::connection()->prepare(
            'SELECT COUNT(*) FROM assignment_attachments WHERE assignment_id = :assignment_id'
        );
        $statement->execute(['assignment_id' => $assignmentId]);

        return (int) $statement->fetchColumn();
    }

    public static function nextSortOrder(int $assignmentId): int
    {
        $statement = Database::connection()->prepare(
            'SELECT COALESCE(MAX(sort_order), 0) + 1 FROM assignment_attachments WHERE assignment_id = :assignment_id'
        );
        $statement->execute(['assignment_id' => $assignmentId]);

        return (int) $statement->fetchColumn();
    }

    public static function insertAttachment(int $assignmentId, array $file, int $sortOrder): int
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare(
            'INSERT INTO assignment_attachments (assignment_id, file_url, file_name, mime_type, file_size, sort_order)
             VALUES (:assignment_id, :file_url, :file_name, :mime_type, :file_size, :sort_order)'
        );
        $statement->execute([
            'assignment_id' => $assignmentId,
            'file_url' => $file['file_url'],
            'file_name' => $file['file_name'],
            'mime_type' => $file['mime_type'],
            'file_size' => $file['file_size'],
            'sort_order' => $sortOrder,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function attachmentRow(int $assignmentId, int $attachmentId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT attachment_id, assignment_id, file_url, file_name, mime_type, file_size, sort_order, created_at
             FROM assignment_attachments
             WHERE attachment_id = :attachment_id AND assignment_id = :assignment_id'
        );
        $statement->execute(['attachment_id' => $attachmentId, 'assignment_id' => $assignmentId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public static function deleteAttachment(int $attachmentId): void
    {
        $statement = Database::connection()->prepare(
            'DELETE FROM assignment_attachments WHERE attachment_id = :attachment_id'
        );
        $statement->execute(['attachment_id' => $attachmentId]);
    }

    // ------------------------------------------------------------------
    // CRUD
    // ------------------------------------------------------------------

    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare(
            "INSERT INTO assignments (class_id, title, description, due_at, status)
             VALUES (:class_id, :title, :description, :due_at, 'active')"
        );
        $statement->execute([
            'class_id' => $data['class_id'],
            'title' => $data['title'],
            'description' => $data['description'],
            'due_at' => $data['due_at'],
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function update(int $assignmentId, array $data): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE assignments
             SET class_id = :class_id, title = :title, description = :description, due_at = :due_at
             WHERE assignment_id = :assignment_id'
        );
        $statement->execute([
            'class_id' => $data['class_id'],
            'title' => $data['title'],
            'description' => $data['description'],
            'due_at' => $data['due_at'],
            'assignment_id' => $assignmentId,
        ]);
    }

    public static function deleteAssignment(int $assignmentId): void
    {
        $statement = Database::connection()->prepare(
            'DELETE FROM assignments WHERE assignment_id = :assignment_id'
        );
        $statement->execute(['assignment_id' => $assignmentId]);
    }

    public static function setStatus(int $assignmentId, string $status): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE assignments SET status = :status WHERE assignment_id = :assignment_id'
        );
        $statement->execute(['status' => $status, 'assignment_id' => $assignmentId]);
    }

    public static function close(int $assignmentId, string $now): void
    {
        $statement = Database::connection()->prepare(
            "UPDATE assignments SET status = 'closed', closed_at = :closed_at WHERE assignment_id = :assignment_id"
        );
        $statement->execute(['closed_at' => $now, 'assignment_id' => $assignmentId]);
    }

    public static function submissionCountForAssignment(int $assignmentId): int
    {
        $statement = Database::connection()->prepare(
            'SELECT COUNT(*) FROM assignment_submissions WHERE assignment_id = :assignment_id'
        );
        $statement->execute(['assignment_id' => $assignmentId]);

        return (int) $statement->fetchColumn();
    }

    /** @return array<int, string> stored private file paths of an assignment */
    public static function storedFilesForAssignment(int $assignmentId): array
    {
        $pdo = Database::connection();

        $attachments = $pdo->prepare(
            'SELECT file_url FROM assignment_attachments WHERE assignment_id = :assignment_id'
        );
        $attachments->execute(['assignment_id' => $assignmentId]);

        $submissions = $pdo->prepare(
            'SELECT f.file_url
             FROM assignment_submission_files f
             JOIN assignment_submissions s ON s.submission_id = f.submission_id
             WHERE s.assignment_id = :assignment_id'
        );
        $submissions->execute(['assignment_id' => $assignmentId]);

        return array_merge(
            array_map('strval', $attachments->fetchAll(PDO::FETCH_COLUMN)),
            array_map('strval', $submissions->fetchAll(PDO::FETCH_COLUMN))
        );
    }

    // ------------------------------------------------------------------
    // Status view (teacher/admin)
    // ------------------------------------------------------------------

    public static function statusView(array $row): array
    {
        $assignmentId = (int) $row['assignment_id'];
        $closed = (string) $row['status'] === 'closed';

        $statement = Database::connection()->prepare(
            "SELECT cs.c_id, cs.user_id, u.fullname, u.national_code,
                    st.status AS state_status, st.reopened_at,
                    (SELECT COUNT(*) FROM assignment_submissions s1
                     WHERE s1.assignment_id = :assignment_id_versions AND s1.c_id = cs.c_id) AS versions_count,
                    (SELECT MAX(s2.submitted_at) FROM assignment_submissions s2
                     WHERE s2.assignment_id = :assignment_id_last AND s2.c_id = cs.c_id) AS last_submitted_at
             FROM class_student cs
             JOIN users u ON u.user_id = cs.user_id
             LEFT JOIN assignment_student_states st
                    ON st.assignment_id = :assignment_id_state AND st.c_id = cs.c_id
             WHERE cs.class_id = :class_id
             ORDER BY u.fullname, cs.c_id"
        );
        $statement->execute([
            'assignment_id_versions' => $assignmentId,
            'assignment_id_last' => $assignmentId,
            'assignment_id_state' => $assignmentId,
            'class_id' => (int) $row['class_id'],
        ]);

        $students = [];
        $submittedCount = 0;
        $reopenedCount = 0;

        foreach ($statement->fetchAll() as $student) {
            $versions = (int) $student['versions_count'];
            $status = $student['state_status'] === null ? 'pending' : (string) $student['state_status'];

            if ($status === 'reopened') {
                $reopenedCount++;
            } elseif ($status === 'submitted') {
                $submittedCount++;
            }

            $students[] = [
                'c_id' => (int) $student['c_id'],
                'user_id' => (int) $student['user_id'],
                'fullname' => $student['fullname'],
                'national_code' => $student['national_code'],
                'status' => $status,
                'versions_count' => $versions,
                'last_submitted_at' => $student['last_submitted_at'] === null
                    ? null
                    : Score::iso((string) $student['last_submitted_at']),
                'reopened_at' => $student['reopened_at'] === null
                    ? null
                    : Score::iso((string) $student['reopened_at']),
                'can_view_submission' => $versions > 0,
                'can_reopen' => !$closed && $status === 'submitted' && $versions > 0,
            ];
        }

        $total = count($students);

        return [
            'assignment' => [
                'assignment_id' => $assignmentId,
                'title' => $row['title'],
                'course_title' => $row['course_title'],
                'due_date' => JalaliDate::fromGregorian($row['due_date_greg']),
                'due_time' => $row['due_time'],
                'status' => (string) $row['status'],
            ],
            'summary' => [
                'total_students' => $total,
                'submitted_count' => $submittedCount,
                'reopened_count' => $reopenedCount,
                'pending_count' => max(0, $total - $submittedCount - $reopenedCount),
            ],
            'students' => $students,
        ];
    }

    // ------------------------------------------------------------------
    // Student listing and submissions
    // ------------------------------------------------------------------

    public static function studentAssignments(int $studentId, ?int $classId, string $search, string $now): array
    {
        $where = " WHERE cs.user_id = :student_id AND a.status IN ('active', 'inactive')";
        $params = ['student_id' => $studentId];

        if ($classId !== null) {
            $where .= ' AND a.class_id = :class_id';
            $params['class_id'] = $classId;
        }

        if ($search !== '') {
            $like = '%' . addcslashes($search, '\\%_') . '%';
            $where .= ' AND (a.title LIKE :search_title OR c.title LIKE :search_course)';
            $params['search_title'] = $like;
            $params['search_course'] = $like;
        }

        $statement = Database::connection()->prepare(
            "SELECT a.assignment_id, a.class_id, c.title AS course_title, a.title, a.description,
                    a.due_at, a.status,
                    DATE_FORMAT(a.due_at, '%Y-%m-%d') AS due_date_greg,
                    DATE_FORMAT(a.due_at, '%H:%i') AS due_time,
                    cs.c_id,
                    st.status AS state_status,
                    (SELECT COUNT(*) FROM assignment_submissions s1
                     WHERE s1.assignment_id = a.assignment_id AND s1.c_id = cs.c_id) AS versions_count,
                    (SELECT MAX(s2.submitted_at) FROM assignment_submissions s2
                     WHERE s2.assignment_id = a.assignment_id AND s2.c_id = cs.c_id) AS last_submitted_at
             FROM class_student cs
             JOIN classes c ON c.class_id = cs.class_id
             JOIN assignments a ON a.class_id = cs.class_id
             LEFT JOIN assignment_student_states st
                    ON st.assignment_id = a.assignment_id AND st.c_id = cs.c_id"
            . $where
            . ' ORDER BY a.due_at DESC, a.assignment_id DESC'
        );
        $statement->execute($params);

        $rows = $statement->fetchAll();
        $attachments = self::attachmentsByAssignment(
            array_map(static fn (array $row): int => (int) $row['assignment_id'], $rows)
        );

        return array_map(static function (array $row) use ($attachments, $now): array {
            $status = (string) $row['status'];
            $myStatus = $row['state_status'] === null ? 'pending' : (string) $row['state_status'];
            $versions = (int) $row['versions_count'];
            $expired = $now > (string) $row['due_at'];
            $assignmentId = (int) $row['assignment_id'];

            return [
                'assignment_id' => $assignmentId,
                'class_id' => (int) $row['class_id'],
                'course_title' => $row['course_title'],
                'title' => $row['title'],
                'description' => $row['description'],
                'due_date' => JalaliDate::fromGregorian($row['due_date_greg']),
                'due_time' => $row['due_time'],
                'due_at' => Score::iso($row['due_at']),
                'status' => $status,
                'is_expired' => $expired,
                'my_status' => $myStatus,
                'versions_count' => $versions,
                'last_submitted_at' => $row['last_submitted_at'] === null
                    ? null
                    : Score::iso((string) $row['last_submitted_at']),
                'can_submit' => $status === 'active'
                    && !$expired
                    && in_array($myStatus, ['pending', 'reopened'], true),
                'can_view_my_submissions' => $versions > 0,
                'attachments' => $attachments[$assignmentId] ?? [],
            ];
        }, $rows);
    }

    public static function findEnrollment(int $classId, int $studentId): ?int
    {
        $statement = Database::connection()->prepare(
            'SELECT c_id FROM class_student WHERE class_id = :class_id AND user_id = :user_id'
        );
        $statement->execute(['class_id' => $classId, 'user_id' => $studentId]);
        $value = $statement->fetchColumn();

        return $value === false ? null : (int) $value;
    }

    public static function enrollment(int $cId, int $classId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT cs.c_id, cs.class_id, cs.user_id, u.fullname
             FROM class_student cs
             JOIN users u ON u.user_id = cs.user_id
             WHERE cs.c_id = :c_id AND cs.class_id = :class_id'
        );
        $statement->execute(['c_id' => $cId, 'class_id' => $classId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public static function stateFor(int $assignmentId, int $cId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT state_id, status, reopened_at, updated_at
             FROM assignment_student_states
             WHERE assignment_id = :assignment_id AND c_id = :c_id'
        );
        $statement->execute(['assignment_id' => $assignmentId, 'c_id' => $cId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public static function lockState(int $assignmentId, int $cId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT state_id, status, reopened_at, updated_at
             FROM assignment_student_states
             WHERE assignment_id = :assignment_id AND c_id = :c_id
             FOR UPDATE'
        );
        $statement->execute(['assignment_id' => $assignmentId, 'c_id' => $cId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public static function markSubmitted(int $assignmentId, int $cId, string $now): void
    {
        $statement = Database::connection()->prepare(
            "INSERT INTO assignment_student_states (assignment_id, c_id, status, updated_at)
             VALUES (:assignment_id, :c_id, 'submitted', :updated_at)
             ON DUPLICATE KEY UPDATE status = 'submitted', updated_at = :updated_at_again"
        );
        $statement->execute([
            'assignment_id' => $assignmentId,
            'c_id' => $cId,
            'updated_at' => $now,
            'updated_at_again' => $now,
        ]);
    }

    /**
     * Marks the student state as reopened. A repeated call keeps the existing
     * reopened_at value unchanged.
     */
    public static function reopenState(int $assignmentId, int $cId, string $now): string
    {
        $state = self::lockState($assignmentId, $cId);

        if (
            $state !== null
            && (string) $state['status'] === 'reopened'
            && $state['reopened_at'] !== null
        ) {
            return (string) $state['reopened_at'];
        }

        if ($state === null) {
            $statement = Database::connection()->prepare(
                "INSERT INTO assignment_student_states (assignment_id, c_id, status, reopened_at, updated_at)
                 VALUES (:assignment_id, :c_id, 'reopened', :reopened_at, :updated_at)"
            );
            $statement->execute([
                'assignment_id' => $assignmentId,
                'c_id' => $cId,
                'reopened_at' => $now,
                'updated_at' => $now,
            ]);

            return $now;
        }

        $statement = Database::connection()->prepare(
            "UPDATE assignment_student_states
             SET status = 'reopened', reopened_at = :reopened_at, updated_at = :updated_at
             WHERE assignment_id = :assignment_id AND c_id = :c_id"
        );
        $statement->execute([
            'reopened_at' => $now,
            'updated_at' => $now,
            'assignment_id' => $assignmentId,
            'c_id' => $cId,
        ]);

        return $now;
    }

    public static function submissionCountForStudent(int $assignmentId, int $cId): int
    {
        $statement = Database::connection()->prepare(
            'SELECT COUNT(*) FROM assignment_submissions
             WHERE assignment_id = :assignment_id AND c_id = :c_id'
        );
        $statement->execute(['assignment_id' => $assignmentId, 'c_id' => $cId]);

        return (int) $statement->fetchColumn();
    }

    public static function maxVersion(int $assignmentId, int $cId): int
    {
        $statement = Database::connection()->prepare(
            'SELECT COALESCE(MAX(version_num), 0) FROM assignment_submissions
             WHERE assignment_id = :assignment_id AND c_id = :c_id'
        );
        $statement->execute(['assignment_id' => $assignmentId, 'c_id' => $cId]);

        return (int) $statement->fetchColumn();
    }

    public static function insertSubmission(int $assignmentId, int $cId, int $version, string $now): int
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare(
            'INSERT INTO assignment_submissions (assignment_id, c_id, version_num, submitted_at)
             VALUES (:assignment_id, :c_id, :version_num, :submitted_at)'
        );
        $statement->execute([
            'assignment_id' => $assignmentId,
            'c_id' => $cId,
            'version_num' => $version,
            'submitted_at' => $now,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function insertSubmissionFile(int $submissionId, array $file): int
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare(
            'INSERT INTO assignment_submission_files (submission_id, file_url, file_name, mime_type, file_size)
             VALUES (:submission_id, :file_url, :file_name, :mime_type, :file_size)'
        );
        $statement->execute([
            'submission_id' => $submissionId,
            'file_url' => $file['file_url'],
            'file_name' => $file['file_name'],
            'mime_type' => $file['mime_type'],
            'file_size' => $file['file_size'],
        ]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * All preserved versions of one student, newest first.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function versions(int $assignmentId, int $cId): array
    {
        $pdo = Database::connection();

        $submissions = $pdo->prepare(
            'SELECT submission_id, version_num, submitted_at
             FROM assignment_submissions
             WHERE assignment_id = :assignment_id AND c_id = :c_id
             ORDER BY version_num DESC, submission_id DESC'
        );
        $submissions->execute(['assignment_id' => $assignmentId, 'c_id' => $cId]);
        $rows = $submissions->fetchAll();

        if ($rows === []) {
            return [];
        }

        $files = $pdo->prepare(
            'SELECT f.file_id, f.submission_id, f.file_name, f.mime_type, f.file_size, f.created_at
             FROM assignment_submission_files f
             JOIN assignment_submissions s ON s.submission_id = f.submission_id
             WHERE s.assignment_id = :assignment_id AND s.c_id = :c_id
             ORDER BY f.file_id'
        );
        $files->execute(['assignment_id' => $assignmentId, 'c_id' => $cId]);

        $bySubmission = [];

        foreach ($files->fetchAll() as $file) {
            $fileId = (int) $file['file_id'];
            $bySubmission[(int) $file['submission_id']][] = [
                'file_id' => $fileId,
                'file_url' => self::submissionFileUrl($fileId),
                'file_name' => $file['file_name'],
                'mime_type' => $file['mime_type'],
                'file_size' => (int) $file['file_size'],
                'created_at' => Score::iso($file['created_at']),
            ];
        }

        $latest = (int) $rows[0]['version_num'];

        return array_map(static fn (array $row): array => [
            'submission_id' => (int) $row['submission_id'],
            'version_num' => (int) $row['version_num'],
            'submitted_at' => Score::iso($row['submitted_at']),
            'is_latest' => (int) $row['version_num'] === $latest,
            'files' => $bySubmission[(int) $row['submission_id']] ?? [],
        ], $rows);
    }

    // ------------------------------------------------------------------
    // Protected download lookups
    // ------------------------------------------------------------------

    public static function submissionFileRow(int $fileId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT f.file_id, f.submission_id, f.file_url, f.file_name, f.mime_type, f.file_size,
                    s.assignment_id, s.c_id,
                    a.class_id, a.status AS assignment_status,
                    c.user_id AS teacher_id, cs.user_id AS student_user_id
             FROM assignment_submission_files f
             JOIN assignment_submissions s ON s.submission_id = f.submission_id
             JOIN assignments a ON a.assignment_id = s.assignment_id
             JOIN classes c ON c.class_id = a.class_id
             JOIN class_student cs ON cs.c_id = s.c_id
             WHERE f.file_id = :file_id'
        );
        $statement->execute(['file_id' => $fileId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public static function attachmentFileRow(int $attachmentId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT aa.attachment_id, aa.file_url, aa.file_name, aa.mime_type, aa.file_size,
                    a.assignment_id, a.class_id, a.status AS assignment_status,
                    c.user_id AS teacher_id
             FROM assignment_attachments aa
             JOIN assignments a ON a.assignment_id = aa.assignment_id
             JOIN classes c ON c.class_id = a.class_id
             WHERE aa.attachment_id = :attachment_id'
        );
        $statement->execute(['attachment_id' => $attachmentId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    private static function shapeAttachment(array $row): array
    {
        $attachmentId = (int) $row['attachment_id'];

        return [
            'attachment_id' => $attachmentId,
            'file_url' => self::attachmentFileUrl($attachmentId),
            'file_name' => $row['file_name'],
            'mime_type' => $row['mime_type'],
            'file_size' => (int) $row['file_size'],
            'sort_order' => (int) $row['sort_order'],
        ];
    }
}
