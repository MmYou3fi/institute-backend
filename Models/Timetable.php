<?php

declare(strict_types=1);

namespace Models;

use Core\Database;

final class Timetable
{
    private const BASE_QUERY = "SELECT c.class_id, c.title, c.class_num, c.s_date, c.e_date,
            c.user_id AS teacher_id, u.fullname AS teacher_name, l.location AS location,
            t.day,
            TIME_FORMAT(t.s_clock, '%H:%i') AS s_clock,
            TIME_FORMAT(t.e_clock, '%H:%i') AS e_clock
        FROM classes c
        JOIN users u ON u.user_id = c.user_id
        JOIN class_location l ON l.l_id = c.l_id
        JOIN class_time t ON t.class_id = c.class_id";

    public static function forStudent(int $studentId, ?string $date): array
    {
        return self::fetch(
            ' JOIN class_student cs ON cs.class_id = c.class_id',
            ['cs.user_id = :user_id'],
            [':user_id' => $studentId],
            $date
        );
    }

    public static function forTeacher(int $teacherId, ?string $date): array
    {
        return self::fetch('', ['c.user_id = :user_id'], [':user_id' => $teacherId], $date);
    }

    public static function forAll(?string $date): array
    {
        return self::fetch('', [], [], $date);
    }

    private static function fetch(string $join, array $conditions, array $params, ?string $date): array
    {
        if ($date !== null) {
            $conditions[] = 'c.s_date <= :date_start';
            $conditions[] = 'c.e_date >= :date_end';
            $params[':date_start'] = $date;
            $params[':date_end'] = $date;
        }

        $sql = self::BASE_QUERY . $join
            . ($conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions))
            . ' ORDER BY t.day, t.s_clock, c.class_id';

        $pdo = Database::connection();
        $statement = $pdo->prepare($sql);
        $statement->execute($params);

        $rows = $statement->fetchAll();
        if ($rows === []) {
            return [];
        }

        $classIds = array_values(array_unique(array_map(
            static fn (array $row): int => (int) $row['class_id'],
            $rows
        )));
        $placeholders = implode(',', array_fill(0, count($classIds), '?'));
        $countsStmt = $pdo->prepare(
            "SELECT class_id, COUNT(*) AS cnt
             FROM class_student
             WHERE class_id IN ($placeholders)
             GROUP BY class_id"
        );
        $countsStmt->execute($classIds);

        $countsByClass = [];
        foreach ($countsStmt->fetchAll() as $countRow) {
            $countsByClass[(int) $countRow['class_id']] = (int) $countRow['cnt'];
        }

        foreach ($rows as &$row) {
            $row['student_count'] = $countsByClass[(int) $row['class_id']] ?? 0;
        }
        unset($row);

        return $rows;
    }
}