<?php

declare(strict_types=1);

namespace Models;

use Core\Database;
use DateTimeImmutable;
use Helpers\Schedule;

final class StudentCourse
{
    private const QUERY = "SELECT c.class_id, c.title, c.sessions, c.s_date, c.e_date,
            l.location AS classroom_name,
            u.fullname AS teacher_name,
            t.day,
            TIME_FORMAT(t.s_clock, '%H:%i') AS start_time,
            TIME_FORMAT(t.e_clock, '%H:%i') AS end_time,
            (SELECT COUNT(*) FROM class_session s WHERE s.class_id = c.class_id) AS tracked_sessions,
            (SELECT COUNT(*) FROM class_session s
             WHERE s.class_id = c.class_id AND s.status = 'held') AS held_sessions
        FROM classes c
        JOIN class_student cs ON cs.class_id = c.class_id
        JOIN users u ON u.user_id = c.user_id
        JOIN class_location l ON l.l_id = c.l_id
        LEFT JOIN class_time t ON t.class_id = c.class_id
        WHERE cs.user_id = :student_id
        ORDER BY c.class_id, t.day, t.s_clock";

    public static function forStudent(int $studentId): array
    {
        $statement = Database::connection()->prepare(self::QUERY);
        $statement->execute(['student_id' => $studentId]);

        $grouped = [];

        foreach ($statement->fetchAll() as $row) {
            $classId = (int) $row['class_id'];

            if (!isset($grouped[$classId])) {
                $grouped[$classId] = [
                    'id' => $classId,
                    'name' => $row['title'],
                    'classroomName' => $row['classroom_name'],
                    'teacherName' => $row['teacher_name'],
                    'days' => [],
                    'totalSessions' => (int) $row['sessions'],
                    'completedSessions' => 0,
                    'startDate' => $row['s_date'],
                    'endDate' => $row['e_date'],
                    'weekdays' => [],
                    'trackedSessions' => (int) $row['tracked_sessions'],
                    'heldSessions' => (int) $row['held_sessions'],
                ];
            }

            if ($row['day'] === null) {
                continue;
            }

            $day = (int) $row['day'];

            $grouped[$classId]['weekdays'][] = $day;
            $grouped[$classId]['days'][] = [
                'day' => Schedule::dayName($day),
                'startTime' => $row['start_time'],
                'endTime' => $row['end_time'],
            ];
        }

        $courses = [];

        foreach ($grouped as $course) {
            $course['completedSessions'] = $course['trackedSessions'] > 0
                ? $course['heldSessions']
                : self::completedBySchedule(
                    $course['startDate'],
                    $course['endDate'],
                    $course['weekdays'],
                    $course['totalSessions']
                );

            unset(
                $course['startDate'],
                $course['endDate'],
                $course['weekdays'],
                $course['trackedSessions'],
                $course['heldSessions']
            );

            $courses[] = $course;
        }

        return $courses;
    }

    private static function completedBySchedule(
        string $startDate,
        string $endDate,
        array $weekdays,
        int $totalSessions
    ): int {
        if ($totalSessions <= 0) {
            return 0;
        }

        $start = new DateTimeImmutable($startDate);
        $end = new DateTimeImmutable($endDate);
        $today = new DateTimeImmutable('today');

        if ($today < $start) {
            return 0;
        }

        if ($today >= $end) {
            return $totalSessions;
        }

        $completed = 0;

        foreach ($weekdays as $day) {
            // Database days: 0 = Saturday ... 6 = Friday.
            $targetWeekday = ($day + 6) % 7;
            $offset = ($targetWeekday - (int) $start->format('w') + 7) % 7;
            $date = $start->modify('+' . $offset . ' days');

            while ($date <= $today && $date <= $end) {
                $completed++;
                $date = $date->modify('+7 days');
            }
        }

        return min($totalSessions, $completed);
    }
}
