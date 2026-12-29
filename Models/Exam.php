<?php

declare(strict_types=1);

namespace Models;

use Core\Database;
use Core\HttpException;
use DateTimeImmutable;
use DateTimeZone;
use Helpers\JalaliDate;
use PDO;

final class Exam
{
    private const TIMEZONE = 'Asia/Tehran';

    private const ROW_SELECT = "SELECT e.exam_id, e.class_id, e.score_id, e.title, e.description,
            e.duration_minutes, e.total_score, e.start_at, e.end_at, e.status,
            e.created_at, e.updated_at,
            DATE_FORMAT(e.start_at, '%Y-%m-%d') AS exam_date,
            DATE_FORMAT(e.start_at, '%H:%i') AS start_time,
            DATE_FORMAT(e.end_at, '%H:%i') AS end_time,
            c.title AS course_title, c.user_id AS teacher_id, u.fullname AS teacher_name,
            (SELECT COUNT(*) FROM exam_questions q WHERE q.exam_id = e.exam_id) AS questions_count
        FROM exams e
        JOIN classes c ON c.class_id = e.class_id
        JOIN users u ON u.user_id = c.user_id";

    // ------------------------------------------------------------------
    // Time calculations (server side only, Tehran wall clock)
    // ------------------------------------------------------------------

    /**
     * remaining_seconds = MAX(0, MIN(started_at + duration_minutes, end_at) - now)
     */
    public static function remainingSeconds(
        string $startedAt,
        string $endAt,
        int $durationMinutes,
        ?DateTimeImmutable $now = null
    ): int {
        $zone = new DateTimeZone(self::TIMEZONE);
        $current = $now ?? new DateTimeImmutable('now', $zone);
        $started = new DateTimeImmutable($startedAt, $zone);
        $end = new DateTimeImmutable($endAt, $zone);
        $deadline = $started->modify('+' . max(0, $durationMinutes) . ' minutes');

        if ($deadline === false) {
            $deadline = $started;
        }

        $effective = $deadline->getTimestamp() < $end->getTimestamp() ? $deadline : $end;

        return max(0, $effective->getTimestamp() - $current->getTimestamp());
    }

    /**
     * Computes the new started_at for a reactivated attempt.
     *
     * The current remaining time is calculated first. extend_minutes is added
     * to it and the result is capped by exams.end_at. started_at is shifted so
     * that remaining_seconds becomes that value. When no extra time can be
     * granted the original started_at is returned unchanged.
     */
    public static function reactivatedStart(
        string $startedAt,
        int $durationMinutes,
        string $endAt,
        int $extendMinutes,
        ?DateTimeImmutable $now = null
    ): string {
        $zone = new DateTimeZone(self::TIMEZONE);
        $current = $now ?? new DateTimeImmutable('now', $zone);
        $started = new DateTimeImmutable($startedAt, $zone);
        $end = new DateTimeImmutable($endAt, $zone);
        $durationSeconds = max(0, $durationMinutes) * 60;

        $deadline = $started->modify('+' . max(0, $durationMinutes) . ' minutes');

        if ($deadline === false) {
            $deadline = $started;
        }

        $effective = $deadline->getTimestamp() < $end->getTimestamp() ? $deadline : $end;
        $remainingBefore = max(0, $effective->getTimestamp() - $current->getTimestamp());
        $endRemaining = max(0, $end->getTimestamp() - $current->getTimestamp());
        $wanted = $remainingBefore + max(0, $extendMinutes) * 60;
        $newRemaining = min($wanted, $endRemaining);

        if ($newRemaining <= $remainingBefore) {
            return $started->format('Y-m-d H:i:s');
        }

        $offset = $newRemaining - $durationSeconds;
        $newStart = $current->modify(sprintf('%+d seconds', $offset));

        return ($newStart === false ? $current : $newStart)->format('Y-m-d H:i:s');
    }

    // ------------------------------------------------------------------
    // Listings
    // ------------------------------------------------------------------

    public static function teacherCourses(int $teacherId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT class_id, title FROM classes WHERE user_id = :teacher_id ORDER BY class_id DESC'
        );
        $statement->execute(['teacher_id' => $teacherId]);

        return array_map(static fn (array $row): array => [
            'class_id' => (int) $row['class_id'],
            'title' => $row['title'],
        ], $statement->fetchAll());
    }

    public static function teacherExams(int $teacherId, string $search): array
    {
        $where = ' WHERE c.user_id = :teacher_id';
        $params = ['teacher_id' => $teacherId];

        if ($search !== '') {
            $like = '%' . addcslashes($search, '\\%_') . '%';
            $where .= ' AND (e.title LIKE :search_exam OR c.title LIKE :search_course)';
            $params['search_exam'] = $like;
            $params['search_course'] = $like;
        }

        $statement = Database::connection()->prepare(
            self::ROW_SELECT . $where . ' ORDER BY e.created_at DESC, e.exam_id DESC'
        );
        $statement->execute($params);

        return array_map(static fn (array $row): array => self::shape($row, false), $statement->fetchAll());
    }

    /**
     * @return array{items: array, total: int}
     */
    public static function adminExams(string $search, int $limit, int $offset): array
    {
        $pdo = Database::connection();
        $from = ' FROM exams e'
            . ' JOIN classes c ON c.class_id = e.class_id'
            . ' JOIN users u ON u.user_id = c.user_id';
        $where = '';
        $params = [];

        if ($search !== '') {
            $like = '%' . addcslashes($search, '\\%_') . '%';
            $where = ' WHERE (e.title LIKE :search_exam OR c.title LIKE :search_course OR u.fullname LIKE :search_teacher)';
            $params = [
                ':search_exam' => $like,
                ':search_course' => $like,
                ':search_teacher' => $like,
            ];
        }

        $count = $pdo->prepare('SELECT COUNT(*)' . $from . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        if ($total === 0) {
            return ['items' => [], 'total' => 0];
        }

        $statement = $pdo->prepare(
            self::ROW_SELECT . $where . ' ORDER BY e.created_at DESC, e.exam_id DESC LIMIT :limit OFFSET :offset'
        );

        foreach ($params as $name => $value) {
            $statement->bindValue($name, $value);
        }

        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => array_map(static fn (array $row): array => self::shape($row, true), $statement->fetchAll()),
            'total' => $total,
        ];
    }

    public static function row(int $examId): ?array
    {
        $statement = Database::connection()->prepare(self::ROW_SELECT . ' WHERE e.exam_id = :exam_id');
        $statement->execute(['exam_id' => $examId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public static function lock(int $examId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM exams WHERE exam_id = :exam_id FOR UPDATE'
        );
        $statement->execute(['exam_id' => $examId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public static function shape(array $row, bool $withTeacher): array
    {
        $status = (string) $row['status'];
        $data = [
            'exam_id' => (int) $row['exam_id'],
            'class_id' => (int) $row['class_id'],
            'course_title' => $row['course_title'],
        ];

        if ($withTeacher) {
            $data['teacher_id'] = (int) $row['teacher_id'];
            $data['teacher_name'] = $row['teacher_name'];
        }

        return $data + [
            'score_id' => $row['score_id'] === null ? null : (int) $row['score_id'],
            'title' => $row['title'],
            'description' => $row['description'],
            'date' => JalaliDate::fromGregorian($row['exam_date']),
            'start_time' => $row['start_time'],
            'end_time' => $row['end_time'],
            'duration_minutes' => (int) $row['duration_minutes'],
            'total_score' => Score::num($row['total_score']),
            'questions_count' => (int) $row['questions_count'],
            'status' => $status,
            'can_toggle_status' => $status !== 'closed',
            'created_at' => Score::iso($row['created_at']),
        ];
    }

    // ------------------------------------------------------------------
    // Exam CRUD
    // ------------------------------------------------------------------

    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare(
            "INSERT INTO exams (class_id, title, description, duration_minutes, total_score, start_at, end_at, status)
             VALUES (:class_id, :title, :description, :duration_minutes, :total_score, :start_at, :end_at, 'draft')"
        );
        $statement->execute([
            'class_id' => $data['class_id'],
            'title' => $data['title'],
            'description' => $data['description'],
            'duration_minutes' => $data['duration_minutes'],
            'total_score' => self::decimal((float) $data['total_score']),
            'start_at' => $data['start_at'],
            'end_at' => $data['end_at'],
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function update(int $examId, array $data): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE exams
             SET class_id = :class_id, title = :title, description = :description,
                 duration_minutes = :duration_minutes, total_score = :total_score,
                 start_at = :start_at, end_at = :end_at
             WHERE exam_id = :exam_id'
        );
        $statement->execute([
            'class_id' => $data['class_id'],
            'title' => $data['title'],
            'description' => $data['description'],
            'duration_minutes' => $data['duration_minutes'],
            'total_score' => self::decimal((float) $data['total_score']),
            'start_at' => $data['start_at'],
            'end_at' => $data['end_at'],
            'exam_id' => $examId,
        ]);
    }

    public static function deleteExam(int $examId): void
    {
        $statement = Database::connection()->prepare('DELETE FROM exams WHERE exam_id = :exam_id');
        $statement->execute(['exam_id' => $examId]);
    }

    public static function setStatus(int $examId, string $status): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE exams SET status = :status WHERE exam_id = :exam_id'
        );
        $statement->execute(['status' => $status, 'exam_id' => $examId]);
    }

    public static function questionCount(int $examId): int
    {
        $statement = Database::connection()->prepare(
            'SELECT COUNT(*) FROM exam_questions WHERE exam_id = :exam_id'
        );
        $statement->execute(['exam_id' => $examId]);

        return (int) $statement->fetchColumn();
    }

    public static function questionScoreSum(int $examId): float
    {
        $statement = Database::connection()->prepare(
            'SELECT COALESCE(SUM(score), 0) FROM exam_questions WHERE exam_id = :exam_id'
        );
        $statement->execute(['exam_id' => $examId]);

        return (float) $statement->fetchColumn();
    }

    // ------------------------------------------------------------------
    // Questions and options
    // ------------------------------------------------------------------

    public static function insertQuestion(int $examId, array $question): int
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare(
            'INSERT INTO exam_questions (exam_id, question_text, question_type, score, sort_order)
             VALUES (:exam_id, :question_text, :question_type, :score, :sort_order)'
        );
        $statement->execute([
            'exam_id' => $examId,
            'question_text' => $question['question_text'],
            'question_type' => $question['question_type'],
            'score' => self::decimal((float) $question['score']),
            'sort_order' => $question['sort_order'],
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function insertOption(int $questionId, array $option): void
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO exam_options (question_id, option_text, is_correct, sort_order)
             VALUES (:question_id, :option_text, :is_correct, :sort_order)'
        );
        $statement->execute([
            'question_id' => $questionId,
            'option_text' => $option['option_text'],
            'is_correct' => $option['is_correct'] ? 1 : 0,
            'sort_order' => $option['sort_order'],
        ]);
    }

    public static function questionsWithOptions(int $examId): array
    {
        $pdo = Database::connection();

        $questions = $pdo->prepare(
            'SELECT question_id, question_text, question_type, score, sort_order
             FROM exam_questions WHERE exam_id = :exam_id
             ORDER BY sort_order, question_id'
        );
        $questions->execute(['exam_id' => $examId]);

        $options = $pdo->prepare(
            'SELECT o.question_id, o.option_id, o.option_text, o.is_correct, o.sort_order
             FROM exam_options o
             JOIN exam_questions q ON q.question_id = o.question_id
             WHERE q.exam_id = :exam_id
             ORDER BY o.sort_order, o.option_id'
        );
        $options->execute(['exam_id' => $examId]);

        $byQuestion = [];

        foreach ($options->fetchAll() as $option) {
            $byQuestion[(int) $option['question_id']][] = [
                'option_id' => (int) $option['option_id'],
                'option_text' => $option['option_text'],
                'is_correct' => (int) $option['is_correct'] === 1,
                'sort_order' => (int) $option['sort_order'],
            ];
        }

        return array_map(static fn (array $row): array => [
            'question_id' => (int) $row['question_id'],
            'question_text' => $row['question_text'],
            'question_type' => $row['question_type'],
            'score' => Score::num($row['score']),
            'sort_order' => (int) $row['sort_order'],
            'options' => $byQuestion[(int) $row['question_id']] ?? [],
        ], $questions->fetchAll());
    }

    /**
     * Full sync of questions and options. Existing ids are kept with UPDATE.
     * Removing a question or option that has a saved answer is rejected with 409.
     *
     * @param array<int, array<string, mixed>> $questions validated questions
     */
    public static function syncQuestions(int $examId, array $questions): void
    {
        $pdo = Database::connection();

        $existingQuestionsStmt = $pdo->prepare(
            'SELECT question_id FROM exam_questions WHERE exam_id = :exam_id FOR UPDATE'
        );
        $existingQuestionsStmt->execute(['exam_id' => $examId]);
        $existingQuestions = array_map('intval', $existingQuestionsStmt->fetchAll(PDO::FETCH_COLUMN));
        $questionSet = array_fill_keys($existingQuestions, true);

        $existingOptionsStmt = $pdo->prepare(
            'SELECT o.option_id, o.question_id
             FROM exam_options o
             JOIN exam_questions q ON q.question_id = o.question_id
             WHERE q.exam_id = :exam_id FOR UPDATE'
        );
        $existingOptionsStmt->execute(['exam_id' => $examId]);

        $optionQuestion = [];
        $questionOptions = [];

        foreach ($existingOptionsStmt->fetchAll() as $row) {
            $optionId = (int) $row['option_id'];
            $questionId = (int) $row['question_id'];
            $optionQuestion[$optionId] = $questionId;
            $questionOptions[$questionId][] = $optionId;
        }

        $answeredQuestionsStmt = $pdo->prepare(
            'SELECT DISTINCT a.question_id
             FROM exam_answers a
             JOIN exam_attempts t ON t.attempt_id = a.attempt_id
             WHERE t.exam_id = :exam_id'
        );
        $answeredQuestionsStmt->execute(['exam_id' => $examId]);
        $answeredQuestions = array_fill_keys(
            array_map('intval', $answeredQuestionsStmt->fetchAll(PDO::FETCH_COLUMN)),
            true
        );

        $answeredOptionsStmt = $pdo->prepare(
            'SELECT DISTINCT a.selected_option_id
             FROM exam_answers a
             JOIN exam_attempts t ON t.attempt_id = a.attempt_id
             WHERE t.exam_id = :exam_id AND a.selected_option_id IS NOT NULL'
        );
        $answeredOptionsStmt->execute(['exam_id' => $examId]);
        $answeredOptions = array_fill_keys(
            array_map('intval', $answeredOptionsStmt->fetchAll(PDO::FETCH_COLUMN)),
            true
        );

        $errors = [];
        $keptQuestions = [];
        $keptOptions = [];

        foreach ($questions as $index => $question) {
            $questionId = $question['question_id'] ?? null;

            if ($questionId !== null) {
                if (!isset($questionSet[$questionId])) {
                    $errors['questions.' . $index . '.question_id'] = 'شناسه سوال متعلق به این آزمون نیست';
                } else {
                    $keptQuestions[$questionId] = true;
                }
            }

            foreach ($question['options'] as $optionIndex => $option) {
                $optionId = $option['option_id'] ?? null;

                if ($optionId === null) {
                    continue;
                }

                if (
                    !isset($optionQuestion[$optionId])
                    || $questionId === null
                    || $optionQuestion[$optionId] !== $questionId
                ) {
                    $errors['questions.' . $index . '.options.' . $optionIndex . '.option_id']
                        = 'شناسه گزینه متعلق به این سوال نیست';
                } else {
                    $keptOptions[$optionId] = true;
                }
            }
        }

        if ($errors !== []) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, $errors);
        }

        $conflict = false;

        foreach ($existingQuestions as $questionId) {
            if (!isset($keptQuestions[$questionId]) && isset($answeredQuestions[$questionId])) {
                $conflict = true;
                break;
            }
        }

        if (!$conflict) {
            foreach ($optionQuestion as $optionId => $questionId) {
                if (
                    isset($keptQuestions[$questionId])
                    && !isset($keptOptions[$optionId])
                    && isset($answeredOptions[$optionId])
                ) {
                    $conflict = true;
                    break;
                }
            }
        }

        if ($conflict) {
            throw new HttpException(
                'حذف سوال یا گزینه‌ای که پاسخ ثبت‌شده دارد مجاز نیست',
                409,
                ['questions' => 'سوال یا گزینه دارای پاسخ ثبت‌شده قابل حذف نیست']
            );
        }

        $updateQuestion = $pdo->prepare(
            'UPDATE exam_questions
             SET question_text = :question_text, question_type = :question_type,
                 score = :score, sort_order = :sort_order
             WHERE question_id = :question_id'
        );
        $updateOption = $pdo->prepare(
            'UPDATE exam_options
             SET option_text = :option_text, is_correct = :is_correct, sort_order = :sort_order
             WHERE option_id = :option_id'
        );

        foreach ($questions as $question) {
            $questionId = $question['question_id'] ?? null;

            if ($questionId !== null) {
                $updateQuestion->execute([
                    'question_text' => $question['question_text'],
                    'question_type' => $question['question_type'],
                    'score' => self::decimal((float) $question['score']),
                    'sort_order' => $question['sort_order'],
                    'question_id' => $questionId,
                ]);
            } else {
                $questionId = self::insertQuestion($examId, $question);
            }

            $submittedOptionIds = [];

            foreach ($question['options'] as $option) {
                $optionId = $option['option_id'] ?? null;

                if ($optionId !== null) {
                    $submittedOptionIds[$optionId] = true;
                    $updateOption->execute([
                        'option_text' => $option['option_text'],
                        'is_correct' => $option['is_correct'] ? 1 : 0,
                        'sort_order' => $option['sort_order'],
                        'option_id' => $optionId,
                    ]);
                } else {
                    self::insertOption($questionId, $option);
                }
            }

            $removedOptions = [];

            foreach ($questionOptions[$questionId] ?? [] as $existingOptionId) {
                if (!isset($submittedOptionIds[$existingOptionId])) {
                    $removedOptions[] = $existingOptionId;
                }
            }

            if ($removedOptions !== []) {
                $placeholders = implode(',', array_fill(0, count($removedOptions), '?'));
                $delete = $pdo->prepare('DELETE FROM exam_options WHERE option_id IN (' . $placeholders . ')');
                $delete->execute($removedOptions);
            }
        }

        $removedQuestions = array_values(array_filter(
            $existingQuestions,
            static fn (int $questionId): bool => !isset($keptQuestions[$questionId])
        ));

        if ($removedQuestions !== []) {
            $placeholders = implode(',', array_fill(0, count($removedQuestions), '?'));
            $delete = $pdo->prepare('DELETE FROM exam_questions WHERE question_id IN (' . $placeholders . ')');
            $delete->execute($removedQuestions);
        }
    }

    // ------------------------------------------------------------------
    // Close exam and transfer scores
    // ------------------------------------------------------------------

    public static function completeInProgressAttempts(int $examId, string $now): void
    {
        $statement = Database::connection()->prepare(
            "UPDATE exam_attempts
             SET status = 'completed', submitted_at = :now, final_score = COALESCE(final_score, auto_score)
             WHERE exam_id = :exam_id AND status = 'in_progress' AND is_latest = 1"
        );
        $statement->execute(['now' => $now, 'exam_id' => $examId]);
    }

    /**
     * @return array<int, array{user_id: int, score: float}>
     */
    public static function scoresForClass(int $examId, int $classId, float $maxScore): array
    {
        $statement = Database::connection()->prepare(
            'SELECT cs.user_id, COALESCE(ea.final_score, ea.auto_score, 0.00) AS earned
             FROM class_student cs
             LEFT JOIN exam_attempts ea ON ea.c_id = cs.c_id AND ea.exam_id = :exam_id AND ea.is_latest = 1
             WHERE cs.class_id = :class_id
             ORDER BY cs.user_id'
        );
        $statement->execute(['exam_id' => $examId, 'class_id' => $classId]);

        return array_map(static function (array $row) use ($maxScore): array {
            $score = (float) $row['earned'];

            if ($score > $maxScore) {
                $score = $maxScore;
            }

            if ($score < 0) {
                $score = 0.0;
            }

            return [
                'user_id' => (int) $row['user_id'],
                'score' => round($score, 2),
            ];
        }, $statement->fetchAll());
    }

    public static function markClosed(int $examId, int $assessmentId): void
    {
        $statement = Database::connection()->prepare(
            "UPDATE exams SET status = 'closed', score_id = :score_id WHERE exam_id = :exam_id"
        );
        $statement->execute(['score_id' => $assessmentId, 'exam_id' => $examId]);
    }

    // ------------------------------------------------------------------
    // Student listing and attempts
    // ------------------------------------------------------------------

    public static function studentExams(int $studentId, string $search, string $now): array
    {
        $where = " WHERE cs.user_id = :student_id AND e.status IN ('published', 'closed')";
        $params = ['student_id' => $studentId];

        if ($search !== '') {
            $like = '%' . addcslashes($search, '\\%_') . '%';
            $where .= ' AND (e.title LIKE :search_exam OR c.title LIKE :search_course)';
            $params['search_exam'] = $like;
            $params['search_course'] = $like;
        }

        $statement = Database::connection()->prepare(
            "SELECT e.exam_id, e.class_id, e.title, e.description, e.duration_minutes,
                    e.start_at, e.end_at, e.status,
                    DATE_FORMAT(e.start_at, '%Y-%m-%d') AS exam_date,
                    DATE_FORMAT(e.start_at, '%H:%i') AS start_time,
                    DATE_FORMAT(e.end_at, '%H:%i') AS end_time,
                    c.title AS course_title,
                    ea.status AS attempt_status, ea.retake_allowed AS attempt_retake_allowed
             FROM class_student cs
             JOIN classes c ON c.class_id = cs.class_id
             JOIN exams e ON e.class_id = c.class_id
             LEFT JOIN exam_attempts ea
                ON ea.exam_id = e.exam_id AND ea.c_id = cs.c_id AND ea.is_latest = 1"
            . $where
            . ' ORDER BY e.start_at DESC, e.exam_id DESC'
        );
        $statement->execute($params);

        return array_map(static function (array $row) use ($now): array {
            $examStatus = (string) $row['status'];
            $attemptStatus = $row['attempt_status'] === null ? 'not_started' : (string) $row['attempt_status'];
            $retakeAllowed = (int) ($row['attempt_retake_allowed'] ?? 0) === 1
                && in_array($attemptStatus, ['completed', 'exited'], true);
            $canEnter = $examStatus === 'published'
                && $now >= (string) $row['start_at']
                && $now <= (string) $row['end_at']
                && (
                    in_array($attemptStatus, ['not_started', 'in_progress'], true)
                    || $retakeAllowed
                );

            return [
                'exam_id' => (int) $row['exam_id'],
                'class_id' => (int) $row['class_id'],
                'course_title' => $row['course_title'],
                'title' => $row['title'],
                'description' => $row['description'],
                'date' => JalaliDate::fromGregorian($row['exam_date']),
                'start_time' => $row['start_time'],
                'end_time' => $row['end_time'],
                'duration_minutes' => (int) $row['duration_minutes'],
                'exam_status' => $examStatus,
                'attempt_status' => $attemptStatus,
                'can_enter' => $canEnter,
                'button_label' => $attemptStatus === 'in_progress'
                    ? 'ادامه / ورود به آزمون'
                    : ($retakeAllowed ? 'شرکت مجدد در آزمون' : 'ورود به آزمون'),
            ];
        }, $statement->fetchAll());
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

    public static function enrollmentRow(int $cId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT cs.c_id, cs.user_id, cs.class_id, u.fullname, u.national_code
             FROM class_student cs
             JOIN users u ON u.user_id = cs.user_id
             WHERE cs.c_id = :c_id'
        );
        $statement->execute(['c_id' => $cId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public static function attemptForUpdate(int $examId, int $cId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM exam_attempts
             WHERE exam_id = :exam_id AND c_id = :c_id AND is_latest = 1
             FOR UPDATE'
        );
        $statement->execute(['exam_id' => $examId, 'c_id' => $cId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public static function lockAttempt(int $examId, int $attemptId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM exam_attempts WHERE attempt_id = :attempt_id AND exam_id = :exam_id FOR UPDATE'
        );
        $statement->execute(['attempt_id' => $attemptId, 'exam_id' => $examId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public static function createAttempt(int $examId, int $cId, string $now, int $attemptNo = 1): int
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare(
            "INSERT INTO exam_attempts
                (exam_id, c_id, attempt_no, is_latest, started_at, status, retake_allowed, auto_score)
             VALUES (:exam_id, :c_id, :attempt_no, 1, :started_at, 'in_progress', 0, 0.00)"
        );
        $statement->execute([
            'exam_id' => $examId,
            'c_id' => $cId,
            'attempt_no' => max(1, $attemptNo),
            'started_at' => $now,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function completeAttempt(int $attemptId, string $now): void
    {
        $statement = Database::connection()->prepare(
            "UPDATE exam_attempts
             SET status = 'completed', submitted_at = :now, final_score = COALESCE(final_score, auto_score)
             WHERE attempt_id = :attempt_id"
        );
        $statement->execute(['now' => $now, 'attempt_id' => $attemptId]);
    }

    public static function exitAttempt(int $attemptId): void
    {
        $statement = Database::connection()->prepare(
            "UPDATE exam_attempts SET status = 'exited'
             WHERE attempt_id = :attempt_id AND status = 'in_progress'"
        );
        $statement->execute(['attempt_id' => $attemptId]);
    }

    /**
     * Allows one new attempt without touching status, scores or answers.
     */
    public static function allowRetake(int $attemptId, string $now): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE exam_attempts SET retake_allowed = 1, reopened_at = :now WHERE attempt_id = :attempt_id'
        );
        $statement->execute(['now' => $now, 'attempt_id' => $attemptId]);
    }

    /**
     * Moves the previous attempt out of the latest slot before a new one starts.
     */
    public static function archiveAttempt(int $attemptId): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE exam_attempts SET is_latest = 0, retake_allowed = 0 WHERE attempt_id = :attempt_id'
        );
        $statement->execute(['attempt_id' => $attemptId]);
    }

    // ------------------------------------------------------------------
    // Answers
    // ------------------------------------------------------------------

    public static function questionForExam(int $examId, int $questionId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT question_id, score FROM exam_questions
             WHERE exam_id = :exam_id AND question_id = :question_id'
        );
        $statement->execute(['exam_id' => $examId, 'question_id' => $questionId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public static function optionForQuestion(int $questionId, int $optionId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT option_id, is_correct FROM exam_options
             WHERE question_id = :question_id AND option_id = :option_id'
        );
        $statement->execute(['question_id' => $questionId, 'option_id' => $optionId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public static function upsertAnswer(
        int $attemptId,
        int $questionId,
        int $optionId,
        bool $isCorrect,
        float $earned
    ): void {
        $statement = Database::connection()->prepare(
            'INSERT INTO exam_answers (attempt_id, question_id, selected_option_id, is_correct, earned_score)
             VALUES (:attempt_id, :question_id, :selected_option_id, :is_correct, :earned_score)
             ON DUPLICATE KEY UPDATE
                selected_option_id = VALUES(selected_option_id),
                is_correct = VALUES(is_correct),
                earned_score = VALUES(earned_score)'
        );
        $statement->execute([
            'attempt_id' => $attemptId,
            'question_id' => $questionId,
            'selected_option_id' => $optionId,
            'is_correct' => $isCorrect ? 1 : 0,
            'earned_score' => self::decimal($earned),
        ]);
    }

    public static function recalcAutoScore(int $attemptId): float
    {
        $pdo = Database::connection();
        $sum = $pdo->prepare(
            'SELECT COALESCE(ROUND(SUM(earned_score), 2), 0.00) FROM exam_answers WHERE attempt_id = :attempt_id'
        );
        $sum->execute(['attempt_id' => $attemptId]);
        $value = round((float) $sum->fetchColumn(), 2);

        $update = $pdo->prepare(
            'UPDATE exam_attempts SET auto_score = :auto_score WHERE attempt_id = :attempt_id'
        );
        $update->execute([
            'auto_score' => self::decimal($value),
            'attempt_id' => $attemptId,
        ]);

        return $value;
    }

    /**
     * @return array<int, ?int> question_id => selected_option_id
     */
    public static function selectedOptions(int $attemptId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT question_id, selected_option_id FROM exam_answers WHERE attempt_id = :attempt_id'
        );
        $statement->execute(['attempt_id' => $attemptId]);

        $map = [];

        foreach ($statement->fetchAll() as $row) {
            $map[(int) $row['question_id']] = $row['selected_option_id'] === null
                ? null
                : (int) $row['selected_option_id'];
        }

        return $map;
    }

    /**
     * Questions and options for the student session.
     * Never selects is_correct or earned_score.
     *
     * @param array<int, ?int> $selected
     * @return array<int, array<string, mixed>>
     */
    public static function studentQuestions(int $examId, array $selected): array
    {
        $pdo = Database::connection();

        $questions = $pdo->prepare(
            'SELECT question_id, question_text, question_type, score, sort_order
             FROM exam_questions WHERE exam_id = :exam_id
             ORDER BY sort_order, question_id'
        );
        $questions->execute(['exam_id' => $examId]);

        $options = $pdo->prepare(
            'SELECT o.question_id, o.option_id, o.option_text, o.sort_order
             FROM exam_options o
             JOIN exam_questions q ON q.question_id = o.question_id
             WHERE q.exam_id = :exam_id
             ORDER BY o.sort_order, o.option_id'
        );
        $options->execute(['exam_id' => $examId]);

        $byQuestion = [];

        foreach ($options->fetchAll() as $option) {
            $byQuestion[(int) $option['question_id']][] = [
                'option_id' => (int) $option['option_id'],
                'option_text' => $option['option_text'],
                'sort_order' => (int) $option['sort_order'],
            ];
        }

        return array_map(static fn (array $row): array => [
            'question_id' => (int) $row['question_id'],
            'question_text' => $row['question_text'],
            'question_type' => $row['question_type'],
            'score' => Score::num($row['score']),
            'sort_order' => (int) $row['sort_order'],
            'selected_option_id' => $selected[(int) $row['question_id']] ?? null,
            'options' => $byQuestion[(int) $row['question_id']] ?? [],
        ], $questions->fetchAll());
    }

    // ------------------------------------------------------------------
    // Attempt history (teacher/admin answer review)
    // ------------------------------------------------------------------

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function attemptRows(int $examId, int $cId, bool $includeExited): array
    {
        $where = ' WHERE exam_id = :exam_id AND c_id = :c_id';

        if (!$includeExited) {
            $where .= " AND status = 'completed'";
        }

        $statement = Database::connection()->prepare(
            'SELECT attempt_id, attempt_no, is_latest, status, started_at, submitted_at, auto_score, final_score
             FROM exam_attempts' . $where . ' ORDER BY attempt_no DESC, attempt_id DESC'
        );
        $statement->execute(['exam_id' => $examId, 'c_id' => $cId]);

        return $statement->fetchAll();
    }

    /**
     * @param array<int, int> $attemptIds
     * @return array<int, array<int, array<string, mixed>>> attempt_id => question_id => row
     */
    public static function attemptAnswers(array $attemptIds): array
    {
        if ($attemptIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($attemptIds), '?'));
        $statement = Database::connection()->prepare(
            'SELECT attempt_id, question_id, selected_option_id, is_correct, earned_score
             FROM exam_answers WHERE attempt_id IN (' . $placeholders . ')'
        );
        $statement->execute(array_values($attemptIds));

        $map = [];

        foreach ($statement->fetchAll() as $row) {
            $map[(int) $row['attempt_id']][(int) $row['question_id']] = $row;
        }

        return $map;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function attemptHistory(int $examId, int $cId, bool $includeExited): array
    {
        $attempts = self::attemptRows($examId, $cId, $includeExited);

        if ($attempts === []) {
            return [];
        }

        $questions = self::questionsWithOptions($examId);
        $answers = self::attemptAnswers(array_map(
            static fn (array $attempt): int => (int) $attempt['attempt_id'],
            $attempts
        ));

        return self::shapeAttemptHistory($attempts, $questions, $answers);
    }

    /**
     * Builds each attempt with all exam questions. Pure function for tests.
     *
     * @param array<int, array<string, mixed>> $attempts
     * @param array<int, array<string, mixed>> $questions questionsWithOptions() shape
     * @param array<int, array<int, array<string, mixed>>> $answers attempt_id => question_id => row
     * @return array<int, array<string, mixed>>
     */
    public static function shapeAttemptHistory(array $attempts, array $questions, array $answers): array
    {
        return array_map(static function (array $attempt) use ($questions, $answers): array {
            $attemptId = (int) $attempt['attempt_id'];
            $attemptAnswers = $answers[$attemptId] ?? [];
            $items = [];
            $correctCount = 0;
            $wrongCount = 0;
            $unansweredCount = 0;

            foreach ($questions as $question) {
                $questionId = (int) $question['question_id'];
                $answer = $attemptAnswers[$questionId] ?? null;
                $selected = $answer === null || $answer['selected_option_id'] === null
                    ? null
                    : (int) $answer['selected_option_id'];
                $correctOptionId = null;
                $options = [];

                foreach ($question['options'] as $option) {
                    $optionId = (int) $option['option_id'];
                    $optionIsCorrect = (int) $option['is_correct'] === 1;

                    if ($optionIsCorrect && $correctOptionId === null) {
                        $correctOptionId = $optionId;
                    }

                    $options[] = [
                        'option_id' => $optionId,
                        'option_text' => $option['option_text'],
                        'is_correct' => $optionIsCorrect,
                        'is_selected' => $selected !== null && $selected === $optionId,
                    ];
                }

                if ($selected === null) {
                    $resultStatus = 'unanswered';
                    $isCorrect = false;
                    $earned = 0.0;
                    $unansweredCount++;
                } else {
                    $isCorrect = $answer !== null && (int) $answer['is_correct'] === 1;
                    $resultStatus = $isCorrect ? 'correct' : 'wrong';
                    $earned = $isCorrect ? (float) Score::num($answer['earned_score'] ?? $question['score']) : 0.0;

                    if ($isCorrect) {
                        $correctCount++;
                    } else {
                        $wrongCount++;
                    }
                }

                $items[] = [
                    'question_id' => $questionId,
                    'sort_order' => (int) $question['sort_order'],
                    'question_type' => $question['question_type'],
                    'question_text' => $question['question_text'],
                    'question_score' => Score::num($question['score']),
                    'selected_option_id' => $selected,
                    'correct_option_id' => $correctOptionId,
                    'result_status' => $resultStatus,
                    'is_correct' => $isCorrect,
                    'earned_score' => Score::num($earned),
                    'options' => $options,
                ];
            }

            return [
                'attempt_id' => $attemptId,
                'attempt_no' => (int) $attempt['attempt_no'],
                'is_latest' => (int) $attempt['is_latest'] === 1,
                'status' => (string) $attempt['status'],
                'started_at' => Score::iso($attempt['started_at']),
                'submitted_at' => Score::iso($attempt['submitted_at']),
                'auto_score' => Score::num($attempt['auto_score']),
                'final_score' => $attempt['final_score'] === null
                    ? null
                    : Score::num($attempt['final_score']),
                'summary' => [
                    'total_questions' => count($questions),
                    'correct_count' => $correctCount,
                    'wrong_count' => $wrongCount,
                    'unanswered_count' => $unansweredCount,
                ],
                'answers' => $items,
            ];
        }, $attempts);
    }

    // ------------------------------------------------------------------
    // Status view and helpers
    // ------------------------------------------------------------------

    public static function statusView(array $row): array
    {
        $pdo = Database::connection();
        $examId = (int) $row['exam_id'];

        $students = $pdo->prepare(
            "SELECT cs.c_id, cs.user_id, u.fullname, u.national_code,
                    ea.attempt_id, ea.attempt_no, ea.status, ea.auto_score, ea.final_score,
                    ea.started_at, ea.submitted_at, ea.retake_allowed, ea.reopened_at,
                    (SELECT COUNT(*) FROM exam_attempts x
                      WHERE x.exam_id = :count_exam_a AND x.c_id = cs.c_id) AS attempts_count,
                    (SELECT COUNT(*) FROM exam_attempts y
                      WHERE y.exam_id = :count_exam_b AND y.c_id = cs.c_id
                        AND y.status = 'completed') AS completed_attempts_count
             FROM class_student cs
             JOIN users u ON u.user_id = cs.user_id
             LEFT JOIN exam_attempts ea
                ON ea.c_id = cs.c_id AND ea.exam_id = :latest_exam AND ea.is_latest = 1
             WHERE cs.class_id = :class_id
             ORDER BY u.fullname, cs.c_id"
        );
        $students->execute([
            'count_exam_a' => $examId,
            'count_exam_b' => $examId,
            'latest_exam' => $examId,
            'class_id' => (int) $row['class_id'],
        ]);

        $examClosed = (string) $row['status'] === 'closed';
        $list = [];
        $participants = 0;
        $completedLatest = 0;
        $scoreSum = 0.0;

        foreach ($students->fetchAll() as $student) {
            $hasAttempt = $student['attempt_id'] !== null;
            $status = $hasAttempt ? (string) $student['status'] : 'not_started';
            $attemptsCount = (int) $student['attempts_count'];
            $completedCount = (int) $student['completed_attempts_count'];
            $retakeAllowed = $hasAttempt && (int) $student['retake_allowed'] === 1;

            if ($hasAttempt) {
                $participants++;

                if ($status === 'completed') {
                    $completedLatest++;
                    $scoreSum += (float) ($student['final_score'] ?? $student['auto_score'] ?? 0);
                }
            }

            $list[] = [
                'c_id' => (int) $student['c_id'],
                'user_id' => (int) $student['user_id'],
                'fullname' => $student['fullname'],
                'national_code' => $student['national_code'],
                'attempt_id' => $hasAttempt ? (int) $student['attempt_id'] : null,
                'latest_attempt_id' => $hasAttempt ? (int) $student['attempt_id'] : null,
                'latest_attempt_no' => $hasAttempt ? (int) $student['attempt_no'] : null,
                'attempts_count' => $attemptsCount,
                'completed_attempts_count' => $completedCount,
                'status' => $status,
                'auto_score' => $hasAttempt ? Score::num($student['auto_score']) : null,
                'final_score' => $hasAttempt && $student['final_score'] !== null
                    ? Score::num($student['final_score'])
                    : null,
                'started_at' => $hasAttempt ? Score::iso($student['started_at']) : null,
                'submitted_at' => $hasAttempt ? Score::iso($student['submitted_at']) : null,
                'retake_allowed' => $retakeAllowed,
                'reopened_at' => $hasAttempt ? Score::iso($student['reopened_at']) : null,
                'can_view_answers' => $completedCount > 0,
                'can_reactivate' => !$examClosed
                    && $hasAttempt
                    && in_array($status, ['exited', 'completed'], true)
                    && !$retakeAllowed,
            ];
        }

        return [
            'exam_id' => $examId,
            'title' => $row['title'],
            'course_title' => $row['course_title'],
            'teacher_name' => $row['teacher_name'],
            'total_score' => Score::num($row['total_score']),
            'status' => (string) $row['status'],
            'average_score' => $completedLatest > 0 ? Score::num(round($scoreSum / $completedLatest, 2)) : 0,
            'participants_count' => $participants,
            'total_students_count' => count($list),
            'students' => $list,
        ];
    }

    private static function decimal(float $value): string
    {
        return number_format($value, 2, '.', '');
    }
}
