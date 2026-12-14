<?php

declare(strict_types=1);

namespace Models;

use Core\Database;
use Helpers\JalaliDate;
use Helpers\Schedule;
use PDO;
use Throwable;

final class ClassSession
{
    public static function sync(int $classId, int $sessions): void
    {
        if ($sessions < 1) {
            return;
        }

        $pdo = Database::connection();

        $existing = $pdo->prepare('SELECT session_num FROM class_session WHERE class_id = :class_id');
        $existing->execute(['class_id' => $classId]);
        $numbers = array_map('intval', $existing->fetchAll(PDO::FETCH_COLUMN));

        $missing = [];

        for ($number = 1; $number <= $sessions; $number++) {
            if (!in_array($number, $numbers, true)) {
                $missing[] = $number;
            }
        }

        if ($missing !== []) {
            $rows = implode(',', array_fill(0, count($missing), "(?, ?, 'scheduled', NULL)"));
            $params = [];

            foreach ($missing as $number) {
                $params[] = $classId;
                $params[] = $number;
            }

            $insert = $pdo->prepare(
                'INSERT IGNORE INTO class_session (class_id, session_num, status, `date`) VALUES ' . $rows
            );
            $insert->execute($params);
        }

        $delete = $pdo->prepare(
            'DELETE FROM class_session WHERE class_id = :class_id AND session_num > :sessions'
        );
        $delete->execute(['class_id' => $classId, 'sessions' => $sessions]);
    }

    public static function ensureForTeacher(int $teacherId): void
    {
        $statement = Database::connection()->prepare(
            'SELECT class_id, sessions FROM classes WHERE user_id = :teacher_id'
        );
        $statement->execute(['teacher_id' => $teacherId]);

        foreach ($statement->fetchAll() as $class) {
            self::sync((int) $class['class_id'], (int) $class['sessions']);
        }
    }

    public static function forTeacher(int $teacherId, ?int $courseId = null): array
    {
        self::ensureForTeacher($teacherId);

        return self::fetch($teacherId, $courseId, null);
    }

    public static function forClass(int $classId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT sessions FROM classes WHERE class_id = :class_id'
        );
        $statement->execute(['class_id' => $classId]);
        $sessions = $statement->fetchColumn();

        if ($sessions === false) {
            return [];
        }

        self::sync($classId, (int) $sessions);

        return self::fetch(null, $classId, null);
    }

    public static function findForTeacher(int $teacherId, int $courseId, int $sessionId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT sessions FROM classes WHERE class_id = :class_id AND user_id = :teacher_id'
        );
        $statement->execute(['class_id' => $courseId, 'teacher_id' => $teacherId]);
        $sessions = $statement->fetchColumn();

        if ($sessions === false) {
            return null;
        }

        self::sync($courseId, (int) $sessions);

        return self::fetch($teacherId, $courseId, $sessionId)[0] ?? null;
    }

    public static function register(int $sessionId, string $date): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $update = $pdo->prepare(
                "UPDATE class_session SET `date` = :date, status = 'held'
                 WHERE session_id = :session_id AND status <> 'cancelled'"
            );
            $update->execute(['date' => $date, 'session_id' => $sessionId]);

            $class = $pdo->prepare('SELECT class_id FROM class_session WHERE session_id = :session_id');
            $class->execute(['session_id' => $sessionId]);
            $classId = (int) $class->fetchColumn();

            $remaining = $pdo->prepare(
                "SELECT COUNT(*) FROM class_session
                 WHERE class_id = :class_id AND status IN ('scheduled', 'postponed')"
            );
            $remaining->execute(['class_id' => $classId]);

            if ((int) $remaining->fetchColumn() === 0) {
                $last = $pdo->prepare(
                    "SELECT MAX(`date`) FROM class_session
                     WHERE class_id = :class_id AND status = 'held'"
                );
                $last->execute(['class_id' => $classId]);
                $endDate = $last->fetchColumn();

                $course = $pdo->prepare(
                    'UPDATE classes SET e_date = :e_date WHERE class_id = :class_id'
                );
                $course->execute([
                    'e_date' => $endDate === false || $endDate === null ? $date : $endDate,
                    'class_id' => $classId,
                ]);
            }

            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }

    private static function fetch(?int $teacherId, ?int $courseId, ?int $sessionId): array
    {
        $sql = "SELECT s.session_id, s.class_id, s.session_num, s.`date`, s.status,
                       t.day,
                       TIME_FORMAT(t.s_clock, '%H:%i') AS start_time,
                       TIME_FORMAT(t.e_clock, '%H:%i') AS end_time
                FROM class_session s
                JOIN classes c ON c.class_id = s.class_id
                LEFT JOIN class_time t ON t.class_id = c.class_id";
        $conditions = [];
        $params = [];

        if ($teacherId !== null) {
            $conditions[] = 'c.user_id = :teacher_id';
            $params[':teacher_id'] = $teacherId;
        }

        if ($courseId !== null) {
            $conditions[] = 's.class_id = :class_id';
            $params[':class_id'] = $courseId;
        }

        if ($sessionId !== null) {
            $conditions[] = 's.session_id = :session_id';
            $params[':session_id'] = $sessionId;
        }

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY s.class_id, s.session_num, t.day, t.s_clock';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        $grouped = [];

        foreach ($statement->fetchAll() as $row) {
            $id = (int) $row['session_id'];

            if (!isset($grouped[$id])) {
                $grouped[$id] = [
                    'id' => $id,
                    'courseId' => (int) $row['class_id'],
                    'sessionNumber' => (int) $row['session_num'],
                    'date' => $row['date'] === null ? null : JalaliDate::fromGregorian($row['date']),
                    'dateRaw' => $row['date'],
                    'status' => self::apiStatus($row['status']),
                    'times' => [],
                ];
            }

            if ($row['day'] === null) {
                continue;
            }

            $grouped[$id]['times'][] = [
                'day' => (int) $row['day'],
                'startTime' => $row['start_time'],
                'endTime' => $row['end_time'],
            ];
        }

        $sessions = [];

        foreach ($grouped as $session) {
            $slot = self::pickTime($session['times'], $session['dateRaw']);

            $sessions[] = [
                'id' => $session['id'],
                'courseId' => $session['courseId'],
                'sessionNumber' => $session['sessionNumber'],
                'date' => $session['date'],
                'startTime' => $slot['startTime'] ?? null,
                'endTime' => $slot['endTime'] ?? null,
                'status' => $session['status'],
            ];
        }

        return $sessions;
    }

    private static function pickTime(array $times, ?string $date): ?array
    {
        if ($times === []) {
            return null;
        }

        if ($date !== null) {
            $day = Schedule::dayFromDate($date);

            foreach ($times as $time) {
                if ($time['day'] === $day) {
                    return $time;
                }
            }
        }

        return $times[0];
    }

    private static function apiStatus(string $status): string
    {
        return match ($status) {
            'held' => 'completed',
            'cancelled' => 'cancelled',
            default => 'scheduled',
        };
    }
}
