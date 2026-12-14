<?php

declare(strict_types=1);

namespace Models;

use Core\Database;
use Helpers\JalaliDate;
use Helpers\Schedule;
use PDO;

final class OnlineClass
{
    private const COURSE_SELECT = "SELECT c.class_id, c.title,
            oc.oc_id, oc.url,
            TIME_FORMAT(oc.s_time, '%H:%i') AS s_time,
            TIME_FORMAT(oc.e_time, '%H:%i') AS e_time,
            oc.`date` AS class_date,
            oc.note,
            IF(oc.oc_id IS NULL, 'inactive', oc.status) AS status
        FROM classes c
        LEFT JOIN online_class oc ON oc.class_id = c.class_id";

    /**
     * All classes of a teacher together with their online settings.
     */
    public static function teacherCourses(int $teacherId): array
    {
        $statement = Database::connection()->prepare(
            self::COURSE_SELECT . ' WHERE c.user_id = :teacher_id ORDER BY c.class_id'
        );
        $statement->execute(['teacher_id' => $teacherId]);

        return array_map(
            static fn (array $row): array => self::courseShape($row),
            $statement->fetchAll()
        );
    }

    public static function currentUrl(int $teacherId): ?string
    {
        $statement = Database::connection()->prepare(
            'SELECT url FROM online_class
             WHERE user_id = :teacher_id AND url IS NOT NULL AND url <> \'\'
             ORDER BY oc_id LIMIT 1'
        );
        $statement->execute(['teacher_id' => $teacherId]);

        $url = $statement->fetchColumn();

        return is_string($url) && $url !== '' ? $url : null;
    }

    public static function findForTeacher(int $classId, int $teacherId): ?array
    {
        $statement = Database::connection()->prepare(
            self::COURSE_SELECT . ' WHERE c.class_id = :class_id AND c.user_id = :teacher_id'
        );
        $statement->execute(['class_id' => $classId, 'teacher_id' => $teacherId]);
        $row = $statement->fetch();

        return $row === false ? null : self::courseShape($row);
    }

    public static function existsForTeacher(int $classId, int $teacherId): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT COUNT(*) FROM classes WHERE class_id = :class_id AND user_id = :teacher_id'
        );
        $statement->execute(['class_id' => $classId, 'teacher_id' => $teacherId]);

        return (int) $statement->fetchColumn() > 0;
    }

    /**
     * Applies a link to every class of the teacher without touching status,
     * schedule or note of existing rows.
     */
    public static function applyLink(int $teacherId, string $url): int
    {
        $pdo = Database::connection();

        $classes = $pdo->prepare(
            'SELECT class_id FROM classes WHERE user_id = :teacher_id ORDER BY class_id'
        );
        $classes->execute(['teacher_id' => $teacherId]);
        $classIds = array_map('intval', $classes->fetchAll(PDO::FETCH_COLUMN));

        if ($classIds === []) {
            return 0;
        }

        $upsert = $pdo->prepare(
            'INSERT INTO online_class (class_id, user_id, url)
             VALUES (:class_id, :user_id, :url)
             ON DUPLICATE KEY UPDATE url = VALUES(url), user_id = VALUES(user_id)'
        );

        foreach ($classIds as $classId) {
            $upsert->execute([
                'class_id' => $classId,
                'user_id' => $teacherId,
                'url' => $url,
            ]);
        }

        return count($classIds);
    }

    public static function disableAllForTeacher(int $teacherId): int
    {
        $statement = Database::connection()->prepare(
            "UPDATE online_class SET status = 'inactive'
             WHERE user_id = :teacher_id AND status = 'active'"
        );
        $statement->execute(['teacher_id' => $teacherId]);

        return $statement->rowCount();
    }

    public static function settings(int $classId): ?array
    {
        $statement = Database::connection()->prepare(
            "SELECT oc_id, class_id, user_id, url, status,
                    TIME_FORMAT(s_time, '%H:%i') AS s_time,
                    TIME_FORMAT(e_time, '%H:%i') AS e_time,
                    `date` AS class_date, note
             FROM online_class WHERE class_id = :class_id"
        );
        $statement->execute(['class_id' => $classId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Creates or updates the settings of one class. The link is written only
     * when $touchUrl is true so a teacher never loses an existing link.
     */
    public static function saveSettings(
        int $classId,
        int $teacherId,
        array $data,
        bool $touchUrl = false,
        ?string $url = null
    ): void {
        $pdo = Database::connection();

        if ($touchUrl) {
            $statement = $pdo->prepare(
                'INSERT INTO online_class (class_id, user_id, url, s_time, e_time, `date`, note)
                 VALUES (:class_id, :user_id, :url, :s_time, :e_time, :date, :note)
                 ON DUPLICATE KEY UPDATE
                    user_id = VALUES(user_id),
                    url = VALUES(url),
                    s_time = VALUES(s_time),
                    e_time = VALUES(e_time),
                    `date` = VALUES(`date`),
                    note = VALUES(note)'
            );
        } else {
            $statement = $pdo->prepare(
                'INSERT INTO online_class (class_id, user_id, s_time, e_time, `date`, note)
                 VALUES (:class_id, :user_id, :s_time, :e_time, :date, :note)
                 ON DUPLICATE KEY UPDATE
                    user_id = VALUES(user_id),
                    s_time = VALUES(s_time),
                    e_time = VALUES(e_time),
                    `date` = VALUES(`date`),
                    note = VALUES(note)'
            );
        }

        $params = [
            'class_id' => $classId,
            'user_id' => $teacherId,
            's_time' => $data['s_time'],
            'e_time' => $data['e_time'],
            'date' => $data['date'],
            'note' => $data['note'],
        ];

        if ($touchUrl) {
            $params['url'] = $url;
        }

        $statement->execute($params);
    }

    public static function setStatus(int $classId, string $status): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE online_class SET status = :status WHERE class_id = :class_id'
        );
        $statement->execute(['status' => $status, 'class_id' => $classId]);
    }

    /**
     * Keeps online_class.user_id in step with classes.user_id.
     */
    public static function syncTeacher(int $classId, int $teacherId): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE online_class SET user_id = :teacher_id WHERE class_id = :class_id'
        );
        $statement->execute(['teacher_id' => $teacherId, 'class_id' => $classId]);
    }

    /**
     * Online classes of a student. A link is hidden while the class is inactive.
     */
    public static function studentCourses(int $studentId): array
    {
        $statement = Database::connection()->prepare(
            "SELECT c.class_id, c.title,
                    COALESCE(oc.user_id, c.user_id) AS teacher_id,
                    u.fullname AS teacher_name,
                    oc.`date` AS class_date,
                    TIME_FORMAT(oc.s_time, '%H:%i') AS s_time,
                    TIME_FORMAT(oc.e_time, '%H:%i') AS e_time,
                    oc.note,
                    oc.url,
                    IF(oc.oc_id IS NULL, 'inactive', oc.status) AS status
             FROM class_student cs
             JOIN classes c ON c.class_id = cs.class_id
             LEFT JOIN online_class oc ON oc.class_id = c.class_id
             JOIN users u ON u.user_id = COALESCE(oc.user_id, c.user_id)
             WHERE cs.user_id = :student_id
             ORDER BY c.class_id"
        );
        $statement->execute(['student_id' => $studentId]);

        $courses = [];

        foreach ($statement->fetchAll() as $row) {
            $date = is_string($row['class_date']) ? $row['class_date'] : null;
            $status = (string) $row['status'];
            $url = is_string($row['url']) && $row['url'] !== '' ? $row['url'] : null;

            $courses[] = [
                'class_id' => (int) $row['class_id'],
                'title' => $row['title'],
                'teacher_id' => (int) $row['teacher_id'],
                'teacher_name' => $row['teacher_name'],
                'date' => JalaliDate::fromGregorian($date),
                'day_name' => $date === null ? null : Schedule::dayName(Schedule::dayFromDate($date)),
                's_time' => $row['s_time'],
                'e_time' => $row['e_time'],
                'note' => $row['note'],
                'status' => $status,
                'url' => $status === 'active' ? $url : null,
            ];
        }

        return $courses;
    }

    /**
     * One class with its teacher and online settings (admin panel).
     */
    public static function findClass(int $classId): ?array
    {
        $statement = Database::connection()->prepare(
            "SELECT c.class_id, c.title, c.user_id AS teacher_id,
                    u.fullname AS teacher_name,
                    oc.oc_id, oc.url,
                    TIME_FORMAT(oc.s_time, '%H:%i') AS s_time,
                    TIME_FORMAT(oc.e_time, '%H:%i') AS e_time,
                    oc.`date` AS class_date,
                    oc.note,
                    IF(oc.oc_id IS NULL, 'inactive', oc.status) AS status
             FROM classes c
             JOIN users u ON u.user_id = c.user_id
             LEFT JOIN online_class oc ON oc.class_id = c.class_id
             WHERE c.class_id = :class_id"
        );
        $statement->execute(['class_id' => $classId]);
        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        $date = is_string($row['class_date']) ? $row['class_date'] : null;
        $url = is_string($row['url']) && $row['url'] !== '' ? $row['url'] : null;

        return [
            'class_id' => (int) $row['class_id'],
            'oc_id' => $row['oc_id'] === null ? null : (int) $row['oc_id'],
            'user_id' => (int) $row['teacher_id'],
            'teacher_name' => $row['teacher_name'],
            'title' => $row['title'],
            'url' => $url,
            'date' => JalaliDate::fromGregorian($date),
            'day_name' => $date === null ? null : Schedule::dayName(Schedule::dayFromDate($date)),
            's_time' => $row['s_time'],
            'e_time' => $row['e_time'],
            'note' => $row['note'],
            'status' => (string) $row['status'],
        ];
    }

    /**
     * Classes grouped by teacher, paginated by teacher card.
     *
     * @return array{teachers: array, total: int}
     */
    public static function adminTeachers(string $search, int $limit, int $offset): array
    {
        $pdo = Database::connection();

        $where = "u.role = 'teacher'
                  AND EXISTS (SELECT 1 FROM classes c WHERE c.user_id = u.user_id)";
        $params = [];

        if ($search !== '') {
            $like = '%' . addcslashes($search, '\\%_') . '%';

            $where .= ' AND (u.fullname LIKE :search_teacher'
                . ' OR EXISTS (SELECT 1 FROM classes sc WHERE sc.user_id = u.user_id'
                . ' AND (sc.title LIKE :search_title OR sc.class_num LIKE :search_num)))';
            $params = [
                ':search_teacher' => $like,
                ':search_title' => $like,
                ':search_num' => $like,
            ];
        }

        $count = $pdo->prepare('SELECT COUNT(*) FROM users u WHERE ' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        if ($total === 0) {
            return ['teachers' => [], 'total' => 0];
        }

        $idsStmt = $pdo->prepare(
            'SELECT u.user_id FROM users u WHERE ' . $where
            . ' ORDER BY u.fullname, u.user_id LIMIT :limit OFFSET :offset'
        );

        foreach ($params as $name => $value) {
            $idsStmt->bindValue($name, $value);
        }

        $idsStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $idsStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $idsStmt->execute();

        $ids = array_map('intval', $idsStmt->fetchAll(PDO::FETCH_COLUMN));

        if ($ids === []) {
            return ['teachers' => [], 'total' => $total];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $courses = $pdo->prepare(
            "SELECT u.user_id AS teacher_id, u.fullname AS teacher_name, u.skill AS teacher_skill,
                    c.class_id, c.title,
                    oc.oc_id, oc.url,
                    TIME_FORMAT(oc.s_time, '%H:%i') AS s_time,
                    TIME_FORMAT(oc.e_time, '%H:%i') AS e_time,
                    oc.`date` AS class_date,
                    oc.note,
                    IF(oc.oc_id IS NULL, 'inactive', oc.status) AS status
             FROM users u
             JOIN classes c ON c.user_id = u.user_id
             LEFT JOIN online_class oc ON oc.class_id = c.class_id
             WHERE u.user_id IN ($placeholders)
             ORDER BY u.fullname, u.user_id, c.class_id"
        );
        $courses->execute($ids);

        $teachers = [];

        foreach ($courses->fetchAll() as $row) {
            $teacherId = (int) $row['teacher_id'];

            if (!isset($teachers[$teacherId])) {
                $teachers[$teacherId] = [
                    'teacher_id' => $teacherId,
                    'teacher_name' => $row['teacher_name'],
                    'teacher_skill' => $row['teacher_skill'],
                    'total_courses' => 0,
                    'active_courses' => 0,
                    'inactive_courses' => 0,
                    'courses' => [],
                ];
            }

            $date = is_string($row['class_date']) ? $row['class_date'] : null;
            $status = (string) $row['status'];
            $url = is_string($row['url']) && $row['url'] !== '' ? $row['url'] : null;

            $teachers[$teacherId]['courses'][] = [
                'class_id' => (int) $row['class_id'],
                'oc_id' => $row['oc_id'] === null ? null : (int) $row['oc_id'],
                'user_id' => $teacherId,
                'title' => $row['title'],
                'url' => $url,
                'date' => JalaliDate::fromGregorian($date),
                'day_name' => $date === null ? null : Schedule::dayName(Schedule::dayFromDate($date)),
                's_time' => $row['s_time'],
                'e_time' => $row['e_time'],
                'note' => $row['note'],
                'status' => $status,
            ];

            $teachers[$teacherId]['total_courses']++;

            if ($status === 'active') {
                $teachers[$teacherId]['active_courses']++;
            } else {
                $teachers[$teacherId]['inactive_courses']++;
            }
        }

        return ['teachers' => array_values($teachers), 'total' => $total];
    }

    private static function courseShape(array $row): array
    {
        $date = is_string($row['class_date']) ? $row['class_date'] : null;
        $url = is_string($row['url']) && $row['url'] !== '' ? $row['url'] : null;

        return [
            'class_id' => (int) $row['class_id'],
            'oc_id' => $row['oc_id'] === null ? null : (int) $row['oc_id'],
            'title' => $row['title'],
            'url' => $url,
            's_time' => $row['s_time'],
            'e_time' => $row['e_time'],
            'date' => JalaliDate::fromGregorian($date),
            'note' => $row['note'],
            'status' => (string) $row['status'],
        ];
    }
}
