<?php

declare(strict_types=1);

namespace Models;

use Core\Database;
use DateTimeImmutable;
use DateTimeZone;
use Helpers\JalaliDate;
use PDO;

final class Score
{
    // ------------------------------------------------------------------
    // Formatting helpers
    // ------------------------------------------------------------------

    public static function iso(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (new DateTimeImmutable($value, new DateTimeZone(date_default_timezone_get())))
            ->format('Y-m-d\TH:i:sP');
    }

    public static function num(mixed $value): int|float
    {
        $number = round((float) $value, 2);

        if (abs($number - round($number)) < 0.00001) {
            return (int) round($number);
        }

        return $number;
    }

    private static function decimal(float $value): string
    {
        return number_format($value, 2, '.', '');
    }

    // ------------------------------------------------------------------
    // Classes and students
    // ------------------------------------------------------------------

    public static function classRow(int $classId, bool $lock = false): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT class_id, title, user_id FROM classes WHERE class_id = :class_id'
            . ($lock ? ' FOR UPDATE' : '')
        );
        $statement->execute(['class_id' => $classId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    /** @return int[] */
    public static function classStudents(int $classId, bool $lock = false): array
    {
        $statement = Database::connection()->prepare(
            'SELECT user_id FROM class_student WHERE class_id = :class_id ORDER BY user_id'
            . ($lock ? ' FOR UPDATE' : '')
        );
        $statement->execute(['class_id' => $classId]);

        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    // ------------------------------------------------------------------
    // Assessments
    // ------------------------------------------------------------------

    public static function insertAssessment(int $classId, array $data): int
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare(
            'INSERT INTO assessments (class_id, title, max_score, `date`, note, average, highest_score)
             VALUES (:class_id, :title, :max_score, :date, :note, 0.00, 0.00)'
        );
        $statement->execute([
            'class_id' => $classId,
            'title' => $data['title'],
            'max_score' => self::decimal((float) $data['max_score']),
            'date' => $data['date'],
            'note' => $data['note'],
        ]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * @param array<int, array{user_id:int, score:float}> $scores
     */
    public static function insertScores(int $assessmentId, int $classId, array $scores): void
    {
        $statement = Database::connection()->prepare(
            "INSERT INTO scors (assessment_id, class_id, user_id, score, status)
             VALUES (:assessment_id, :class_id, :user_id, :score, 'initial')"
        );

        foreach ($scores as $row) {
            $statement->execute([
                'assessment_id' => $assessmentId,
                'class_id' => $classId,
                'user_id' => $row['user_id'],
                'score' => self::decimal((float) $row['score']),
            ]);
        }
    }

    public static function updateAssessmentFields(int $assessmentId, array $fields): void
    {
        $sets = [];
        $params = ['assessment_id' => $assessmentId];

        if (array_key_exists('title', $fields)) {
            $sets[] = 'title = :title';
            $params['title'] = $fields['title'];
        }

        if (array_key_exists('date', $fields)) {
            $sets[] = '`date` = :date';
            $params['date'] = $fields['date'];
        }

        if (array_key_exists('max_score', $fields)) {
            $sets[] = 'max_score = :max_score';
            $params['max_score'] = self::decimal((float) $fields['max_score']);
        }

        if (array_key_exists('note', $fields)) {
            $sets[] = 'note = :note';
            $params['note'] = $fields['note'];
        }

        if ($sets === []) {
            return;
        }

        $statement = Database::connection()->prepare(
            'UPDATE assessments SET ' . implode(', ', $sets) . ' WHERE assessment_id = :assessment_id'
        );
        $statement->execute($params);
    }

    public static function recalc(int $assessmentId): void
    {
        $pdo = Database::connection();

        $zero = $pdo->prepare(
            'UPDATE assessments
             SET average = 0.00, highest_score = 0.00
             WHERE assessment_id = ?
               AND NOT EXISTS (SELECT 1 FROM scors WHERE assessment_id = ?)'
        );
        $zero->execute([$assessmentId, $assessmentId]);

        $aggregate = $pdo->prepare(
            'UPDATE assessments a
             JOIN (
                 SELECT assessment_id,
                        COALESCE(ROUND(AVG(score), 2), 0.00) AS avg_score,
                        COALESCE(MAX(score), 0.00) AS max_val
                 FROM scors
                 WHERE assessment_id = ?
                 GROUP BY assessment_id
             ) agg ON agg.assessment_id = a.assessment_id
             SET a.average = agg.avg_score,
                 a.highest_score = agg.max_val
             WHERE a.assessment_id = ?'
        );
        $aggregate->execute([$assessmentId, $assessmentId]);
    }

    public static function assessmentRow(int $assessmentId, bool $lock = false): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM assessments WHERE assessment_id = :assessment_id'
            . ($lock ? ' FOR UPDATE' : '')
        );
        $statement->execute(['assessment_id' => $assessmentId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public static function assessmentWithClass(int $assessmentId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT a.*, c.title AS course_title, c.user_id AS teacher_id, u.fullname AS teacher_name
             FROM assessments a
             JOIN classes c ON c.class_id = a.class_id
             JOIN users u ON u.user_id = c.user_id
             WHERE a.assessment_id = :assessment_id'
        );
        $statement->execute(['assessment_id' => $assessmentId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public static function lockAssessment(int $assessmentId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT assessment_id, class_id FROM assessments WHERE assessment_id = :assessment_id FOR UPDATE'
        );
        $statement->execute(['assessment_id' => $assessmentId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public static function deleteAssessment(int $assessmentId): void
    {
        $statement = Database::connection()->prepare(
            'DELETE FROM assessments WHERE assessment_id = :assessment_id'
        );
        $statement->execute(['assessment_id' => $assessmentId]);
    }

    // ------------------------------------------------------------------
    // Assessment summaries
    // ------------------------------------------------------------------

    private const SUMMARY_SELECT =
        "SELECT a.assessment_id, a.class_id, a.title, a.max_score, a.`date`, a.note,
                a.average, a.highest_score, a.finalized_at, a.created_at, a.updated_at,
                (SELECT COUNT(*) FROM scors s WHERE s.assessment_id = a.assessment_id) AS total_scores,
                (SELECT COUNT(*) FROM scors s WHERE s.assessment_id = a.assessment_id AND s.status = 'finalized') AS finalized_scores,
                (SELECT COUNT(*) FROM scors s WHERE s.assessment_id = a.assessment_id AND s.status = 'protested') AS protest_count
         FROM assessments a";

    public static function summary(int $assessmentId): ?array
    {
        $statement = Database::connection()->prepare(
            self::SUMMARY_SELECT . ' WHERE a.assessment_id = :assessment_id'
        );
        $statement->execute(['assessment_id' => $assessmentId]);
        $row = $statement->fetch();

        return $row === false ? null : self::formatSummary($row);
    }

    /**
     * @param int[] $classIds
     * @return array<int, array<int, array<string, mixed>>> class_id => list of summaries
     */
    public static function summariesForClasses(array $classIds): array
    {
        $classIds = array_values(array_unique(array_map('intval', $classIds)));

        if ($classIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($classIds), '?'));
        $statement = Database::connection()->prepare(
            self::SUMMARY_SELECT
            . ' WHERE a.class_id IN (' . $placeholders . ')'
            . ' ORDER BY a.`date` DESC, a.assessment_id DESC'
        );
        $statement->execute($classIds);

        $grouped = [];

        foreach ($statement->fetchAll() as $row) {
            $grouped[(int) $row['class_id']][] = self::formatSummary($row);
        }

        return $grouped;
    }

    private static function formatSummary(array $row): array
    {
        $total = (int) $row['total_scores'];
        $finalized = (int) $row['finalized_scores'];
        $protestCount = (int) $row['protest_count'];

        if ($total > 0 && $finalized === $total) {
            $statusSummary = 'finalized';
        } elseif ($protestCount > 0) {
            $statusSummary = 'protested';
        } else {
            $statusSummary = 'initial';
        }

        return [
            'assessment_id' => (int) $row['assessment_id'],
            'title' => $row['title'],
            'date' => JalaliDate::fromGregorian($row['date']),
            'max_score' => self::num($row['max_score']),
            'average' => self::num($row['average']),
            'highest_score' => self::num($row['highest_score']),
            'note' => $row['note'],
            'protest_count' => $protestCount,
            'status_summary' => $statusSummary,
            'is_finalized' => $row['finalized_at'] !== null,
            'finalized_at' => self::iso($row['finalized_at']),
            'created_at' => self::iso($row['created_at']),
            'updated_at' => self::iso($row['updated_at']),
        ];
    }

    // ------------------------------------------------------------------
    // Score rows
    // ------------------------------------------------------------------

    public static function entries(int $assessmentId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT s.score_id, s.user_id, u.fullname, u.national_code,
                    s.score, s.status, s.protest, s.protested_at, s.finalized_at
             FROM scors s
             JOIN users u ON u.user_id = s.user_id
             WHERE s.assessment_id = :assessment_id
             ORDER BY u.fullname, s.score_id'
        );
        $statement->execute(['assessment_id' => $assessmentId]);

        return array_map(static fn (array $row): array => [
            'score_id' => (int) $row['score_id'],
            'user_id' => (int) $row['user_id'],
            'fullname' => $row['fullname'],
            'national_code' => $row['national_code'],
            'score' => self::num($row['score']),
            'status' => $row['status'],
            'protest' => $row['protest'],
            'protested_at' => self::iso($row['protested_at']),
            'finalized_at' => self::iso($row['finalized_at']),
        ], $statement->fetchAll());
    }

    /** @return array<int, array{user_id:int}> keyed by score_id */
    public static function lockScores(int $assessmentId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT score_id, user_id, score, status FROM scors
             WHERE assessment_id = :assessment_id
             ORDER BY score_id FOR UPDATE'
        );
        $statement->execute(['assessment_id' => $assessmentId]);

        $map = [];

        foreach ($statement->fetchAll() as $row) {
            $map[(int) $row['score_id']] = [
                'user_id' => (int) $row['user_id'],
                'score' => $row['score'],
                'status' => $row['status'],
            ];
        }

        return $map;
    }

    public static function scoreRow(int $scoreId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT score_id, assessment_id, class_id, user_id, status FROM scors WHERE score_id = :score_id'
        );
        $statement->execute(['score_id' => $scoreId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public static function lockScore(int $scoreId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT score_id, assessment_id, class_id, user_id, status, protest
             FROM scors WHERE score_id = :score_id FOR UPDATE'
        );
        $statement->execute(['score_id' => $scoreId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public static function setProtest(int $scoreId, string $protest): ?string
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare(
            "UPDATE scors
             SET status = 'protested', protest = :protest, protested_at = NOW()
             WHERE score_id = :score_id AND status = 'initial'"
        );
        $statement->execute(['protest' => $protest, 'score_id' => $scoreId]);

        $statement = $pdo->prepare('SELECT protested_at FROM scors WHERE score_id = :score_id');
        $statement->execute(['score_id' => $scoreId]);
        $value = $statement->fetchColumn();

        return $value === false ? null : (string) $value;
    }

    public static function updateScoreValue(int $scoreId, float $score): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE scors SET score = :score WHERE score_id = :score_id'
        );
        $statement->execute([
            'score' => self::decimal($score),
            'score_id' => $scoreId,
        ]);
    }

    public static function updateEntry(int $scoreId, ?float $score, ?string $status): void
    {
        $sets = ['score = COALESCE(:score, score)', 'status = COALESCE(:status, status)'];
        $params = [
            'score' => $score === null ? null : self::decimal($score),
            'status' => $status,
            'score_id' => $scoreId,
        ];

        if ($status === 'finalized') {
            $sets[] = 'finalized_at = COALESCE(finalized_at, NOW())';
        } elseif ($status === 'initial') {
            $sets[] = 'finalized_at = NULL';
        } elseif ($status === 'protested') {
            $sets[] = 'protested_at = COALESCE(protested_at, NOW())';
        }

        $statement = Database::connection()->prepare(
            'UPDATE scors SET ' . implode(', ', $sets) . ' WHERE score_id = :score_id'
        );
        $statement->execute($params);
    }

    /**
     * Finalizes all score rows of one assessment and the assessment row itself.
     *
     * @return array{affected:int, finalized_at:?string}
     */
    public static function finalize(int $assessmentId): array
    {
        $pdo = Database::connection();

        $scores = $pdo->prepare(
            "UPDATE scors
             SET status = 'finalized', finalized_at = COALESCE(finalized_at, NOW())
             WHERE assessment_id = :assessment_id"
        );
        $scores->execute(['assessment_id' => $assessmentId]);
        $affected = $scores->rowCount();

        $assessment = $pdo->prepare(
            'UPDATE assessments
             SET finalized_at = COALESCE(finalized_at, NOW())
             WHERE assessment_id = :assessment_id'
        );
        $assessment->execute(['assessment_id' => $assessmentId]);

        $read = $pdo->prepare('SELECT finalized_at FROM assessments WHERE assessment_id = :assessment_id');
        $read->execute(['assessment_id' => $assessmentId]);
        $value = $read->fetchColumn();

        return [
            'affected' => $affected,
            'finalized_at' => $value === false ? null : (string) $value,
        ];
    }

    /**
     * Sets assessments.finalized_at when all score rows are finalized, otherwise clears it.
     */
    public static function syncFinalized(int $assessmentId): ?string
    {
        $pdo = Database::connection();

        $count = $pdo->prepare(
            "SELECT COUNT(*) AS total, COALESCE(SUM(status = 'finalized'), 0) AS finalized
             FROM scors WHERE assessment_id = :assessment_id"
        );
        $count->execute(['assessment_id' => $assessmentId]);
        $row = $count->fetch();

        $allFinalized = (int) $row['total'] > 0 && (int) $row['finalized'] === (int) $row['total'];

        if ($allFinalized) {
            $statement = $pdo->prepare(
                'UPDATE assessments
                 SET finalized_at = COALESCE(finalized_at, NOW())
                 WHERE assessment_id = :assessment_id'
            );
        } else {
            $statement = $pdo->prepare(
                'UPDATE assessments SET finalized_at = NULL WHERE assessment_id = :assessment_id'
            );
        }

        $statement->execute(['assessment_id' => $assessmentId]);

        $read = $pdo->prepare('SELECT finalized_at FROM assessments WHERE assessment_id = :assessment_id');
        $read->execute(['assessment_id' => $assessmentId]);
        $value = $read->fetchColumn();

        return $value === false ? null : ($value === null ? null : (string) $value);
    }

    // ------------------------------------------------------------------
    // Panel listings
    // ------------------------------------------------------------------

    public static function teacherCourses(int $teacherId): array
    {
        $pdo = Database::connection();

        $classes = $pdo->prepare(
            'SELECT class_id, title FROM classes WHERE user_id = :teacher_id ORDER BY class_id DESC'
        );
        $classes->execute(['teacher_id' => $teacherId]);
        $courses = $classes->fetchAll();

        if ($courses === []) {
            return [];
        }

        $classIds = array_map(static fn (array $course): int => (int) $course['class_id'], $courses);
        $placeholders = implode(',', array_fill(0, count($classIds), '?'));

        $students = $pdo->prepare(
            'SELECT cs.class_id, u.user_id, u.fullname, u.national_code
             FROM class_student cs
             JOIN users u ON u.user_id = cs.user_id
             WHERE cs.class_id IN (' . $placeholders . ')
             ORDER BY u.fullname, u.user_id'
        );
        $students->execute($classIds);

        $studentsByClass = [];

        foreach ($students->fetchAll() as $row) {
            $studentsByClass[(int) $row['class_id']][] = [
                'user_id' => (int) $row['user_id'],
                'fullname' => $row['fullname'],
                'national_code' => $row['national_code'],
            ];
        }

        $assessments = self::summariesForClasses($classIds);

        return array_map(static function (array $course) use ($studentsByClass, $assessments): array {
            $classId = (int) $course['class_id'];

            return [
                'class_id' => $classId,
                'title' => $course['title'],
                'students' => $studentsByClass[$classId] ?? [],
                'assessments' => $assessments[$classId] ?? [],
            ];
        }, $courses);
    }

    public static function studentCourses(int $studentId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT c.class_id, c.title, t.fullname AS teacher_name,
                    s.score_id, s.assessment_id, a.title AS assessment_title, a.`date` AS assessment_date,
                    s.score, a.max_score, a.note, s.status, s.protest, s.protested_at, s.finalized_at
             FROM class_student cs
             JOIN classes c ON c.class_id = cs.class_id
             JOIN users t ON t.user_id = c.user_id
             LEFT JOIN scors s ON s.class_id = c.class_id AND s.user_id = cs.user_id
             LEFT JOIN assessments a ON a.assessment_id = s.assessment_id
             WHERE cs.user_id = :student_id
             ORDER BY c.class_id DESC, a.`date` DESC, s.score_id DESC'
        );
        $statement->execute(['student_id' => $studentId]);

        $courses = [];

        foreach ($statement->fetchAll() as $row) {
            $classId = (int) $row['class_id'];

            if (!isset($courses[$classId])) {
                $courses[$classId] = [
                    'class_id' => $classId,
                    'title' => $row['title'],
                    'teacher_name' => $row['teacher_name'],
                    'scores' => [],
                ];
            }

            if ($row['score_id'] === null) {
                continue;
            }

            $courses[$classId]['scores'][] = [
                'score_id' => (int) $row['score_id'],
                'assessment_id' => (int) $row['assessment_id'],
                'title' => $row['assessment_title'],
                'date' => JalaliDate::fromGregorian($row['assessment_date']),
                'score' => self::num($row['score']),
                'max_score' => self::num($row['max_score']),
                'note' => $row['note'],
                'status' => $row['status'],
                'can_protest' => $row['status'] === 'initial',
                'protest' => $row['protest'],
                'protested_at' => self::iso($row['protested_at']),
                'finalized_at' => self::iso($row['finalized_at']),
            ];
        }

        return array_values($courses);
    }

    public static function adminCourses(string $search, int $limit, int $offset): array
    {
        $pdo = Database::connection();

        $from = 'FROM classes c JOIN users u ON u.user_id = c.user_id';
        $where = '';
        $params = [];

        if ($search !== '') {
            $like = '%' . addcslashes($search, '\\%_') . '%';
            $where = ' WHERE (c.title LIKE :search_title OR c.class_num LIKE :search_num OR u.fullname LIKE :search_teacher)';
            $params = [
                ':search_title' => $like,
                ':search_num' => $like,
                ':search_teacher' => $like,
            ];
        }

        $count = $pdo->prepare('SELECT COUNT(*) ' . $from . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $statement = $pdo->prepare(
            'SELECT c.class_id, c.title, c.class_num, c.user_id AS teacher_id, u.fullname AS teacher_name '
            . $from . $where . ' ORDER BY c.class_id DESC LIMIT :limit OFFSET :offset'
        );

        foreach ($params as $name => $value) {
            $statement->bindValue($name, $value);
        }

        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        $courses = $statement->fetchAll();

        if ($courses === []) {
            return ['items' => [], 'total' => $total];
        }

        $classIds = array_map(static fn (array $course): int => (int) $course['class_id'], $courses);
        $assessments = self::summariesForClasses($classIds);

        $items = array_map(static fn (array $course): array => [
            'class_id' => (int) $course['class_id'],
            'title' => $course['title'],
            'class_num' => $course['class_num'],
            'teacher_id' => (int) $course['teacher_id'],
            'teacher_name' => $course['teacher_name'],
            'assessments' => $assessments[(int) $course['class_id']] ?? [],
        ], $courses);

        return ['items' => $items, 'total' => $total];
    }
}
