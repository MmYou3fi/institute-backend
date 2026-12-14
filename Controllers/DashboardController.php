<?php

declare(strict_types=1);

namespace Controllers;

use Core\Request;
use Core\Response;
use Helpers\Schedule;
use Models\Dashboard;
use Models\Timetable;

final class DashboardController
{
    public static function show(Request $request): void
    {
        $countsDate = Schedule::dateFilter($request);
        $scheduleDate = Schedule::optionalDateFilter($request);

        Response::success([
            'date' => $scheduleDate,
            'counts' => Dashboard::counts($countsDate),
            'schedule' => Schedule::groupByDay(Timetable::forAll($scheduleDate)),
        ], 'داشبورد');
    }
}