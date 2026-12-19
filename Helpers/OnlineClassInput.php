<?php

declare(strict_types=1);

namespace Helpers;

use Core\HttpException;

/**
 * Validation for the online class endpoints. Every method collects field
 * errors and throws a single 422 HttpException so the response matches the
 * project's error shape.
 */
final class OnlineClassInput
{
    private const MAX_URL = 500;

    private const MAX_NOTE = 2000;

    /**
     * @return array{s_time: string, e_time: string, date: string, note: ?string}
     */
    public static function settings(array $body): array
    {
        $errors = [];

        $sTime = self::time($body['s_time'] ?? null, 's_time', $errors);
        $eTime = self::time($body['e_time'] ?? null, 'e_time', $errors);
        $date = self::date($body['date'] ?? null, $errors);
        $note = self::note($body['note'] ?? null, $errors);

        if ($sTime !== null && $eTime !== null && $eTime <= $sTime) {
            $errors['e_time'] = 'ساعت پایان باید بعد از ساعت شروع باشد';
        }

        if ($errors !== []) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, $errors);
        }

        return [
            's_time' => $sTime,
            'e_time' => $eTime,
            'date' => $date,
            'note' => $note,
        ];
    }

    public static function requiredUrl(mixed $value): string
    {
        $url = self::url($value, 'لینک واردشده معتبر نیست');

        if ($url === null) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'url' => 'لینک کلاس الزامی است',
            ]);
        }

        return $url;
    }

    public static function optionalUrl(mixed $value): ?string
    {
        return self::url($value, 'لینک واردشده معتبر نیست');
    }

    public static function status(array $body): string
    {
        $status = $body['status'] ?? null;

        if (!in_array($status, ['active', 'inactive'], true)) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'status' => 'وضعیت باید active یا inactive باشد',
            ]);
        }

        return $status;
    }

    private static function url(mixed $value, string $message): ?string
    {
        if ($value === null) {
            return null;
        }

        if (!is_string($value)) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'url' => $message,
            ]);
        }

        $url = trim($value);

        if ($url === '') {
            return null;
        }

        if (
            mb_strlen($url, 'UTF-8') > self::MAX_URL
            || preg_match('#^https?://#i', $url) !== 1
            || filter_var($url, FILTER_VALIDATE_URL) === false
        ) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'url' => $message,
            ]);
        }

        return $url;
    }

    private static function time(mixed $value, string $field, array &$errors): ?string
    {
        $time = is_scalar($value) ? Normalizer::digits(trim((string) $value)) : '';

        if ($time === '') {
            $errors[$field] = 'این فیلد الزامی است';

            return null;
        }

        if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $time, $matches) !== 1) {
            $errors[$field] = 'ساعت نامعتبر است (فرمت HH:MM)';

            return null;
        }

        return sprintf('%02d:%s', (int) $matches[1], $matches[2]);
    }

    private static function date(mixed $value, array &$errors): ?string
    {
        $date = is_scalar($value) ? trim((string) $value) : '';

        if ($date === '') {
            $errors['date'] = 'این فیلد الزامی است';

            return null;
        }

        $gregorian = JalaliDate::toGregorian($date);

        if ($gregorian === null) {
            $errors['date'] = 'تاریخ شمسی نامعتبر است (فرمت YYYY/MM/DD)';

            return null;
        }

        return $gregorian;
    }

    private static function note(mixed $value, array &$errors): ?string
    {
        if ($value === null) {
            return null;
        }

        if (!is_scalar($value)) {
            $errors['note'] = 'مقدار نامعتبر است';

            return null;
        }

        $note = trim((string) $value);

        if ($note === '') {
            return null;
        }

        if (mb_strlen($note, 'UTF-8') > self::MAX_NOTE) {
            $errors['note'] = 'یادداشت حداکثر می‌تواند ۲۰۰۰ کاراکتر باشد';

            return null;
        }

        return $note;
    }
}
