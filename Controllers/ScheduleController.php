<?php

declare(strict_types=1);

namespace Controllers;

use Core\Request;
use Core\Response;
use Helpers\Schedule;
use Models\StudentCourse;
use Models\Timetable;

final class ScheduleController
{
    public static function student(Request $request): void
    {
        $date = Schedule::optionalDateFilter($request);
        $rows = Timetable::forStudent((int) $request->user['user_id'], $date);

        Response::success([
            'date' => $date,
            'days' => Schedule::groupByDay($rows),
        ], 'برنامه‌ی هفتگی من');
    }

    public static function courses(Request $request): void
    {
        $courses = StudentCourse::forStudent((int) $request->user['user_id']);

        Response::success(['courses' => $courses], 'دوره‌های من');
    }

        public static function teacher(Request $request): void
    {
        $date = Schedule::optionalDateFilter($request);
        $rows = Timetable::forTeacher((int) $request->user['user_id'], $date);

        Response::success([
            'date' => $date,
            'days' => Schedule::groupByDay($rows),
        ], 'برنامه‌ی هفتگی من');
    }

        public static function admin(Request $request): void
    {
        $date = Schedule::optionalDateFilter($request);

        Response::success([
            'date' => $date,
            'days' => Schedule::groupByDay(Timetable::forAll($date)),
        ], 'برنامه‌ی هفتگی آموزشگاه');
    }
}