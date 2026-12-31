<?php

declare(strict_types=1);

namespace Helpers;

use Core\HttpException;

/** Pure validation for the support ticket form (database-free). */
final class SupportInput
{
    public const STATUSES = ['pending', 'sent', 'failed'];

    /** Removes CR, LF and control characters to block header injection. */
    public static function headerValue(mixed $value): string
    {
        if (!is_scalar($value)) {
            return '';
        }

        $text = (string) $value;
        $text = str_replace(["\r", "\n", "\0"], ' ', $text);
        $text = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    /**
     * Validates and normalizes the ticket fields.
     *
     * @return array{subject: string, full_name: string, institute_name: string, email: string, message: string}
     */
    public static function validate(array $input): array
    {
        $errors = [];
        $subject = self::headerValue($input['subject'] ?? '');
        $fullName = self::headerValue($input['full_name'] ?? '');
        $institute = self::headerValue($input['institute_name'] ?? '');
        $email = self::headerValue($input['email'] ?? '');
        $message = is_scalar($input['message'] ?? null) ? (string) $input['message'] : '';
        $message = str_replace(["\r\n", "\r"], "\n", trim($message));

        $length = static fn (string $value): int => mb_strlen($value, 'UTF-8');

        if ($length($subject) < 3) {
            $errors['subject'] = 'عنوان تیکت حداقل ۳ کاراکتر باشد';
        } elseif ($length($subject) > 180) {
            $errors['subject'] = 'عنوان تیکت حداکثر ۱۸۰ کاراکتر باشد';
        }

        if ($length($fullName) < 2) {
            $errors['full_name'] = 'نام و نام خانوادگی حداقل ۲ کاراکتر باشد';
        } elseif ($length($fullName) > 120) {
            $errors['full_name'] = 'نام و نام خانوادگی حداکثر ۱۲۰ کاراکتر باشد';
        }

        if ($length($institute) < 2) {
            $errors['institute_name'] = 'نام آموزشگاه حداقل ۲ کاراکتر باشد';
        } elseif ($length($institute) > 150) {
            $errors['institute_name'] = 'نام آموزشگاه حداکثر ۱۵۰ کاراکتر باشد';
        }

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'ایمیل معتبر نیست';
        } elseif ($length($email) > 160) {
            $errors['email'] = 'ایمیل حداکثر ۱۶۰ کاراکتر باشد';
        }

        if ($length($message) < 10) {
            $errors['message'] = 'متن پیام حداقل ۱۰ کاراکتر باشد';
        } elseif ($length($message) > 5000) {
            $errors['message'] = 'متن پیام حداکثر ۵۰۰۰ کاراکتر باشد';
        } elseif (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $message) === 1) {
            $errors['message'] = 'متن پیام شامل کاراکتر غیرمجاز است';
        }

        if ($errors !== []) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, $errors);
        }

        return [
            'subject' => $subject,
            'full_name' => $fullName,
            'institute_name' => $institute,
            'email' => $email,
            'message' => $message,
        ];
    }

    public static function statusFilter(mixed $status): ?string
    {
        if ($status === null || $status === '') {
            return null;
        }

        if (!is_string($status) || !in_array($status, self::STATUSES, true)) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'status' => 'وضعیت باید pending، sent یا failed باشد',
            ]);
        }

        return $status;
    }
}
