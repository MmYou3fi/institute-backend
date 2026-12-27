<?php

declare(strict_types=1);

namespace Helpers;

use Core\HttpException;

/**
 * Validation for the assignment endpoints. All methods are pure so they can
 * be tested without a database connection.
 */
final class AssignmentInput
{
    public const STATUSES = ['active', 'inactive'];

    public const MAX_TITLE = 180;

    public const MAX_DESCRIPTION = 10000;

    /**
     * Validates the assignment metadata and builds the Tehran DATETIME string.
     *
     * @return array{class_id:int, title:string, description:string, due_date:string,
     *               due_time:string, due_at:string}
     */
    public static function header(array $input): array
    {
        $errors = [];

        $classId = self::positiveId($input['class_id'] ?? null);

        if ($classId === null) {
            $errors['class_id'] = 'شناسه‌ی دوره الزامی است';
        }

        $title = self::requiredText(
            $input['title'] ?? null,
            self::MAX_TITLE,
            'عنوان تکلیف الزامی است',
            'عنوان تکلیف حداکثر ۱۸۰ کاراکتر باشد',
            'title',
            $errors
        );

        $description = self::requiredText(
            $input['description'] ?? null,
            self::MAX_DESCRIPTION,
            'توضیحات تکلیف الزامی است',
            'توضیحات تکلیف حداکثر ۱۰۰۰۰ کاراکتر باشد',
            'description',
            $errors
        );

        $gregorian = self::date($input['due_date'] ?? null, $errors);
        $time = self::time($input['due_time'] ?? null, $errors);

        if ($errors !== []) {
            self::fail($errors);
        }

        return [
            'class_id' => $classId,
            'title' => $title,
            'description' => $description,
            'due_date' => JalaliDate::fromGregorian($gregorian),
            'due_time' => $time,
            'due_at' => $gregorian . ' ' . $time . ':00',
        ];
    }

    /** Status accepted by PATCH .../status. */
    public static function status(array $body): string
    {
        $status = $body['status'] ?? null;

        if (!is_string($status) || !in_array($status, self::STATUSES, true)) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'status' => 'وضعیت باید active یا inactive باشد',
            ]);
        }

        return $status;
    }

    public static function positiveId(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (is_string($value)) {
            $digits = trim(Normalizer::digits($value));

            if (preg_match('/^[1-9][0-9]{0,18}$/', $digits) !== 1) {
                return null;
            }

            return (int) $digits;
        }

        return null;
    }

    public static function fail(array $errors, string $message = 'اطلاعات ارسالی نامعتبر است'): never
    {
        throw new HttpException($message, 422, $errors);
    }

    private static function requiredText(
        mixed $value,
        int $max,
        string $requiredMessage,
        string $maxMessage,
        string $key,
        array &$errors
    ): ?string {
        if (!is_string($value) && !is_int($value)) {
            $errors[$key] = $requiredMessage;

            return null;
        }

        $clean = Normalizer::text((string) $value);

        if ($clean === '') {
            $errors[$key] = $requiredMessage;

            return null;
        }

        if (mb_strlen($clean, 'UTF-8') > $max) {
            $errors[$key] = $maxMessage;

            return null;
        }

        return $clean;
    }

    private static function date(mixed $value, array &$errors): ?string
    {
        if (!is_string($value) && !is_int($value)) {
            $errors['due_date'] = 'تاریخ مهلت تحویل الزامی است (فرمت YYYY/MM/DD)';

            return null;
        }

        $text = trim(Normalizer::digits((string) $value));

        if ($text === '') {
            $errors['due_date'] = 'تاریخ مهلت تحویل الزامی است (فرمت YYYY/MM/DD)';

            return null;
        }

        $gregorian = JalaliDate::toGregorian($text);

        if ($gregorian === null) {
            $errors['due_date'] = 'تاریخ مهلت تحویل نامعتبر است (فرمت YYYY/MM/DD)';

            return null;
        }

        return $gregorian;
    }

    private static function time(mixed $value, array &$errors): ?string
    {
        $time = is_scalar($value) ? Normalizer::digits(trim((string) $value)) : '';

        if ($time === '') {
            $errors['due_time'] = 'ساعت مهلت تحویل الزامی است (فرمت HH:MM)';

            return null;
        }

        if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $time, $matches) !== 1) {
            $errors['due_time'] = 'ساعت مهلت تحویل نامعتبر است (فرمت HH:MM)';

            return null;
        }

        return sprintf('%02d:%s', (int) $matches[1], $matches[2]);
    }
}
