<?php

declare(strict_types=1);

namespace Controllers;

use Core\HttpException;
use Core\Request;
use Core\Response;
use Helpers\JalaliDate;
use Helpers\Validator;
use Models\ClassSession;
use Models\TeacherCourse;

final class TeacherCourseController
{
    public static function overview(Request $request): void
    {
        $teacherId = (int) $request->user['user_id'];

        Response::success([
            'teacher' => [
                'id' => $teacherId,
                'name' => $request->user['fullname'],
                'specialty' => $request->user['skill'] ?? null,
            ],
            'courses' => TeacherCourse::forTeacher($teacherId),
        ], 'دوره‌های من');
    }

    public static function sessions(Request $request): void
    {
        $teacherId = (int) $request->user['user_id'];

        $courseId = $request->query('course_id');
        $courseId = $courseId === null || $courseId === ''
            ? null
            : Validator::id((string) $courseId);

        Response::success(
            ClassSession::forTeacher($teacherId, $courseId),
            'جلسات دوره‌ها'
        );
    }

    public static function registerSession(Request $request, string $courseId, string $sessionId): void
    {
        $teacherId = (int) $request->user['user_id'];
        $course = Validator::id($courseId);
        $session = Validator::id($sessionId);

        $current = ClassSession::findForTeacher($teacherId, $course, $session);

        if ($current === null) {
            throw new HttpException('جلسه یافت نشد', 404);
        }

        if ($current['status'] === 'cancelled') {
            throw new HttpException('جلسه لغو شده قابل ثبت نیست', 422);
        }

        $data = Validator::validate($request->body(), [
            'date' => ['required', 'max:20'],
        ]);

        $date = JalaliDate::toGregorian((string) $data['date']);

        if ($date === null) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'date' => 'تاریخ شمسی نامعتبر است (فرمت YYYY/MM/DD)',
            ]);
        }

        if ($date > date('Y-m-d')) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'date' => 'تاریخ برگزاری نمی‌تواند در آینده باشد',
            ]);
        }

        ClassSession::register($session, $date);

        Response::success(
            ClassSession::findForTeacher($teacherId, $course, $session),
            'تاریخ برگزاری جلسه ثبت شد'
        );
    }
}
