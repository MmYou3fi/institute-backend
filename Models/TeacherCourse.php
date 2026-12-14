<?php

declare(strict_types=1);

namespace Models;

use Core\Database;
use Helpers\Schedule;

final class TeacherCourse
{
    public static function forTeacher(int $teacherId): array
    {
        ClassSession::ensureForTeacher($teacherId);

        $statement = Database::connection()->prepare(
            "SELECT c.class_id, c.title, c.class_num, c.sessions,
                    l.location AS classroom_name,
                    (SELECT COUNT(*) FROM class_student cs
                     WHERE cs.class_id = c.class_id) AS students_count,
                    (SELECT COUNT(*) FROM class_session s
                     WHERE s.class_id = c.class_id AND s.status = 'held') AS completed_sessions,
                    t.day,
                    TIME_FORMAT(t.s_clock, '%H:%i') AS start_time,
                    TIME_FORMAT(t.e_clock, '%H:%i') AS end_time
             FROM classes c
             JOIN class_location l ON l.l_id = c.l_id
             LEFT JOIN class_time t ON t.class_id = c.class_id
             WHERE c.user_id = :teacher_id
             ORDER BY c.class_id DESC, t.day, t.s_clock"
        );
        $statement->execute(['teacher_id' => $teacherId]);

        $courses = [];

        foreach ($statement->fetchAll() as $row) {
            $classId = (int) $row['class_id'];

            if (!isset($courses[$classId])) {
                $courses[$classId] = [
                    'id' => $classId,
                    'name' => $row['title'],
                    'courseCode' => $row['class_num'],
                    'classroomName' => $row['classroom_name'],
                    'days' => [],
                    'totalSessions' => (int) $row['sessions'],
                    'completedSessions' => (int) $row['completed_sessions'],
                    'studentsCount' => (int) $row['students_count'],
                ];
            }

            if ($row['day'] === null) {
                continue;
            }

            $courses[$classId]['days'][] = [
                'day' => Schedule::dayName((int) $row['day']),
                'startTime' => $row['start_time'],
                'endTime' => $row['end_time'],
            ];
        }

        return array_values($courses);
    }
}
