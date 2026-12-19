<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\HttpException;
use Core\Request;
use Core\Response;
use Helpers\OnlineClassInput;
use Helpers\Pagination;
use Helpers\Validator;
use Models\OnlineClass;
use Models\User;
use Throwable;

final class OnlineClassController
{
    // ------------------------------------------------------------------
    // Teacher panel
    // ------------------------------------------------------------------

    public static function teacherIndex(Request $request): void
    {
        $teacherId = self::userId($request);

        Response::success([
            'current_url' => OnlineClass::currentUrl($teacherId),
            'courses' => OnlineClass::teacherCourses($teacherId),
        ], 'لیست کلاس‌های آنلاین مدرس');
    }

    public static function applyLink(Request $request): void
    {
        $teacherId = self::userId($request);
        $url = OnlineClassInput::requiredUrl($request->input('url'));

        $affected = self::transaction(
            static fn (): int => OnlineClass::applyLink($teacherId, $url)
        );

        Response::success([
            'url' => $url,
            'affected_courses' => $affected,
        ], 'لینک کلاس آنلاین برای دوره‌های شما اعمال شد');
    }

    public static function disableAll(Request $request): void
    {
        $teacherId = self::userId($request);

        $disabled = self::transaction(
            static fn (): int => OnlineClass::disableAllForTeacher($teacherId)
        );

        Response::success([
            'disabled_count' => $disabled,
        ], 'تمام کلاس‌های آنلاین شما غیرفعال شدند');
    }

    public static function teacherUpdate(Request $request, string $classId): void
    {
        $teacherId = self::userId($request);
        $id = Validator::id($classId);

        self::assertOwnedByTeacher($id, $teacherId);

        $data = OnlineClassInput::settings($request->body());

        self::transaction(static function () use ($id, $teacherId, $data): void {
            OnlineClass::saveSettings($id, $teacherId, $data);
        });

        Response::success(
            OnlineClass::findForTeacher($id, $teacherId),
            'تنظیمات کلاس آنلاین ثبت شد'
        );
    }

    public static function teacherStatus(Request $request, string $classId): void
    {
        $teacherId = self::userId($request);
        $id = Validator::id($classId);

        self::assertOwnedByTeacher($id, $teacherId);

        $status = OnlineClassInput::status($request->body());
        $settings = OnlineClass::settings($id);

        if ($status === 'active' && ($settings === null || self::isBlankUrl($settings['url'] ?? null))) {
            throw new HttpException('ابتدا لینک کلاس را وارد و اعمال کنید', 422, [
                'url' => 'لینک کلاس برای این دوره ثبت نشده است',
            ]);
        }

        if ($settings !== null) {
            self::transaction(static function () use ($id, $status): void {
                OnlineClass::setStatus($id, $status);
            });
        }

        Response::success([
            'class_id' => $id,
            'oc_id' => $settings === null ? null : (int) $settings['oc_id'],
            'status' => $status,
        ], $status === 'active' ? 'کلاس آنلاین دوره فعال شد' : 'کلاس آنلاین دوره غیرفعال شد');
    }

    // ------------------------------------------------------------------
    // Student panel
    // ------------------------------------------------------------------

    public static function studentIndex(Request $request): void
    {
        $studentId = self::userId($request);

        Response::success(
            ['courses' => OnlineClass::studentCourses($studentId)],
            'لیست کلاس‌های آنلاین من'
        );
    }

    // ------------------------------------------------------------------
    // Admin panel
    // ------------------------------------------------------------------

    public static function adminIndex(Request $request): void
    {
        $page = Pagination::fromRequest($request);
        $perPage = min($page['per_page'], 100);

        $search = $request->query('search');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100, 'UTF-8') : '';

        $result = OnlineClass::adminTeachers($search, $perPage, $page['offset']);

        Response::success([
            'teachers' => $result['teachers'],
            'total' => $result['total'],
            'page' => $page['page'],
            'per_page' => $perPage,
        ], 'لیست کلاس‌های آنلاین به تفکیک مدرس');
    }

    public static function adminUpdate(Request $request, string $classId): void
    {
        $id = Validator::id($classId);
        $class = OnlineClass::findClass($id);

        if ($class === null) {
            throw new HttpException('دوره یافت نشد', 404);
        }

        $body = $request->body();
        $data = OnlineClassInput::settings($body);

        $touchUrl = array_key_exists('url', $body);
        $url = $touchUrl ? OnlineClassInput::optionalUrl($body['url']) : null;

        if ($touchUrl && $url === null && $class['status'] === 'active') {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'url' => 'برای دوره فعال، لینک کلاس را نمی‌توان خالی کرد',
            ]);
        }

        $teacherId = (int) $class['user_id'];

        self::transaction(static function () use ($id, $teacherId, $data, $touchUrl, $url): void {
            OnlineClass::saveSettings($id, $teacherId, $data, $touchUrl, $url);
        });

        Response::success(
            OnlineClass::findClass($id),
            'اطلاعات کلاس آنلاین ویرایش شد'
        );
    }

    public static function adminStatus(Request $request, string $classId): void
    {
        $id = Validator::id($classId);
        $class = OnlineClass::findClass($id);

        if ($class === null) {
            throw new HttpException('دوره یافت نشد', 404);
        }

        $status = OnlineClassInput::status($request->body());

        if ($status === 'active' && self::isBlankUrl($class['url'])) {
            throw new HttpException('ابتدا لینک کلاس را برای این دوره ثبت کنید', 422, [
                'url' => 'لینک کلاس برای این دوره ثبت نشده است',
            ]);
        }

        if ($class['oc_id'] !== null) {
            self::transaction(static function () use ($id, $status): void {
                OnlineClass::setStatus($id, $status);
            });
        }

        Response::success([
            'class_id' => $id,
            'oc_id' => $class['oc_id'],
            'user_id' => (int) $class['user_id'],
            'status' => $status,
            'url' => $class['url'],
        ], 'وضعیت کلاس آنلاین به‌روزرسانی شد');
    }

    public static function adminDisableTeacher(Request $request, string $teacherId): void
    {
        $id = Validator::id($teacherId);

        if (User::find($id, 'teacher') === null) {
            throw new HttpException('مدرس یافت نشد', 404);
        }

        $disabled = self::transaction(
            static fn (): int => OnlineClass::disableAllForTeacher($id)
        );

        Response::success([
            'teacher_id' => $id,
            'disabled_count' => $disabled,
        ], 'تمام کلاس‌های آنلاین این مدرس غیرفعال شدند');
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private static function userId(Request $request): int
    {
        return (int) $request->user['user_id'];
    }

    private static function assertOwnedByTeacher(int $classId, int $teacherId): void
    {
        if (!OnlineClass::existsForTeacher($classId, $teacherId)) {
            throw new HttpException('شما اجازه‌ی دسترسی به این دوره را ندارید', 403);
        }
    }

    private static function isBlankUrl(mixed $url): bool
    {
        return !is_string($url) || trim($url) === '';
    }

    private static function transaction(callable $work): mixed
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $result = $work();
            $pdo->commit();

            return $result;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }
}
