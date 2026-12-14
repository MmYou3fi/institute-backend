<?php

declare(strict_types=1);

namespace Models;

use Core\Database;

final class Dashboard
{
    public static function counts(?string $date): array
    {
        $params = [];

        if ($date === null) {
            $active = '(SELECT COUNT(*) FROM classes)';
        } else {
            $active = '(SELECT COUNT(*) FROM classes WHERE s_date <= :date_start AND e_date >= :date_end)';
            $params = [':date_start' => $date, ':date_end' => $date];
        }

        $statement = Database::connection()->prepare(
            "SELECT
                (SELECT COUNT(*) FROM users WHERE role = 'student') AS students,
                (SELECT COUNT(*) FROM users WHERE role = 'teacher') AS teachers,
                (SELECT COUNT(*) FROM classes) AS classes,
                " . $active . " AS active_classes,
                (SELECT COUNT(*) FROM class_location) AS locations"
        );
        $statement->execute($params);

        return array_map('intval', $statement->fetch());
    }
}