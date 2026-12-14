<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\HttpException;
use Core\Request;
use Core\Response;
use Helpers\Pagination;
use Helpers\Schedule;
use Helpers\Normalizer;
use Helpers\Upload;
use Helpers\Validator;
use Models\User;
use Models\Timetable;
use PDOException;
use Throwable;
use Helpers\Account;
use Helpers\Rules;

final class TeacherController
{
    private const ROLE = 'teacher';

    private const SEARCH_COLUMNS = ['fullname', 'national_code', 'skill'];

    private static function normalizedInput(array $body): array
    {
        foreach (['fullname', 'skill'] as $field) {
            if (isset($body[$field]) && is_string($body[$field])) {
                $body[$field] = Normalizer::text($body[$field]);
            }
        }
        if (isset($body['national_code']) && is_string($body['national_code'])) {
            $body['national_code'] = Normalizer::nationalCode($body['national_code']);
        }
        if (isset($body['phone']) && is_string($body['phone'])) {
            $body['phone'] = Normalizer::mobile($body['phone']);
        }

        return $body;
    }

    public static function index(Request $request): void
    {
        $page = Pagination::fromRequest($request);

        $search = $request->query('search');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100, 'UTF-8') : '';

        $result = User::paginate(self::ROLE, $search, self::SEARCH_COLUMNS, $page['per_page'], $page['offset']);

        Response::success([
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $page['page'],
            'per_page' => $page['per_page'],
        ], 'لیست مدرس‌ها');
    }

        public static function store(Request $request): void
    {
        $data = Validator::validate(self::normalizedInput($request->body()), Rules::TEACHER_STORE);

        $nationalCode = (string) $data['national_code'];

        Account::assertAvailable($nationalCode);

        $file = $request->file('image');
        $path = Upload::hasFile($file) ? Upload::image($file, 'users') : null;

        try {
            $id = Account::register(self::ROLE, [
                'national_code' => $nationalCode,
                'fullname' => $data['fullname'],
                'skill' => $data['skill'],
                'phone' => $data['phone'] ?? null,
                'img_url' => $path,
            ]);
        } catch (Throwable $exception) {
            Upload::delete($path);

            throw $exception;
        }

        Response::success(User::find($id, self::ROLE), 'مدرس با موفقیت ثبت شد', 201);
    }


        public static function update(Request $request, string $id): void
    {
        $teacherId = Validator::id($id);
        $teacher = self::findOrFail($teacherId);

        $data = Validator::validate(self::normalizedInput($request->body()), [
            'fullname' => ['required', 'max:100'],
            'national_code' => ['national_code'],
            'skill' => ['required', 'max:100'],
            'phone' => ['mobile'],
        ]);

        $fields = [
            'fullname' => $data['fullname'],
            'skill' => $data['skill'],
            'phone' => $data['phone'] ?? $teacher['phone'],
        ];
        $nationalCode = $data['national_code'] ?? null;
        if (is_string($nationalCode) && $nationalCode !== '') {
            Account::assertAvailableForUpdate($nationalCode, $teacherId);
            $fields['national_code'] = $nationalCode;
            if (($teacher['username'] ?? '') === '' || ($teacher['username'] ?? '') === ($teacher['national_code'] ?? '')) {
                $fields['username'] = $nationalCode;
            }
        }

        $file = $request->file('image');
        $newPath = Upload::hasFile($file) ? Upload::image($file, 'users') : null;
        $fields['img_url'] = $newPath ?? $teacher['img_url'];

        try {
            User::update($teacherId, self::ROLE, $fields);
        } catch (Throwable $exception) {
            Upload::delete($newPath);

            throw $exception;
        }

        if ($newPath !== null) {
            Upload::delete($teacher['img_url']);
        }

        Response::success(self::findOrFail($teacherId), 'اطلاعات مدرس ویرایش شد');
    }

    public static function destroy(Request $request, string $id): void
    {
        $teacherId = Validator::id($id);
        $teacher = self::findOrFail($teacherId);

        if (self::hasClasses($teacherId)) {
            throw self::hasClassesError();
        }

        try {
            User::delete($teacherId, self::ROLE);
        } catch (PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1451) {
                throw self::hasClassesError();
            }

            throw $exception;
        }

        Upload::delete($teacher['img_url']);

        Response::success(null, 'مدرس حذف شد');
    }

    private static function findOrFail(int $id): array
    {
        return User::find($id, self::ROLE) ?? throw new HttpException('مدرس یافت نشد', 404);
    }

    private static function hasClasses(int $teacherId): bool
    {
        $statement = Database::connection()->prepare('SELECT COUNT(*) FROM classes WHERE user_id = :user_id');
        $statement->execute(['user_id' => $teacherId]);

        return (int) $statement->fetchColumn() > 0;
    }

    private static function hasClassesError(): HttpException
    {
        return new HttpException('این مدرس کلاس فعال دارد', 409);
    }

        public static function resetPassword(Request $request, string $id): void
    {
        $teacherId = Validator::id($id);
        $teacher = self::findOrFail($teacherId);

        Account::resetPassword($teacher, self::ROLE);

        Response::success(null, 'رمز مدرس به کدملی او بازنشانی شد');
    }

               public static function schedule(Request $request, string $id): void
    {
        $teacherId = Validator::id($id);
        $teacher = self::findOrFail($teacherId);
        $date = Schedule::optionalDateFilter($request);

        Response::success([
            'teacher' => $teacher,
            'date' => $date,
            'days' => Schedule::groupByDay(Timetable::forTeacher($teacherId, $date)),
        ], 'برنامه‌ی مدرس');
    }

}