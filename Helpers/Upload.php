<?php

declare(strict_types=1);

namespace Helpers;

use Core\HttpException;
use finfo;
use InvalidArgumentException;
use RuntimeException;

final class Upload
{
    private const MAX_SIZE = 2 * 1024 * 1024;

    private const FOLDERS = ['slides', 'contents', 'users', 'professors'];
    
    private const ALLOWED_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const ERROR_MESSAGES = [
        UPLOAD_ERR_INI_SIZE => 'حجم فایل بیشتر از حد مجاز سرور است',
        UPLOAD_ERR_FORM_SIZE => 'حجم فایل بیشتر از حد مجاز است',
        UPLOAD_ERR_PARTIAL => 'فایل به‌صورت ناقص آپلود شد',
        UPLOAD_ERR_NO_FILE => 'فایلی ارسال نشده است',
        UPLOAD_ERR_NO_TMP_DIR => 'پوشه‌ی موقت آپلود روی سرور وجود ندارد',
        UPLOAD_ERR_CANT_WRITE => 'ذخیره‌ی فایل روی سرور ممکن نشد',
        UPLOAD_ERR_EXTENSION => 'آپلود توسط یک افزونه‌ی PHP متوقف شد',
    ];

    public static function hasFile(?array $file): bool
    {
        return $file !== null
            && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    public static function image(array $file, string $folder): string
    {
        if (!in_array($folder, self::FOLDERS, true)) {
            throw new InvalidArgumentException('Unknown upload folder: ' . $folder);
        }

        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($error !== UPLOAD_ERR_OK) {
            $message = is_int($error)
                ? (self::ERROR_MESSAGES[$error] ?? 'آپلود فایل با خطا مواجه شد')
                : 'آپلود فایل با خطا مواجه شد';

            throw self::invalid($message);
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');

        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            throw self::invalid('فایل ارسال‌شده معتبر نیست');
        }

        if ((int) filesize($tmpName) > self::MAX_SIZE) {
            throw self::invalid('حجم تصویر نباید بیشتر از ۲ مگابایت باشد');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmpName);

        if ($mime === false || !isset(self::ALLOWED_TYPES[$mime])) {
            throw self::invalid('فقط تصویر jpg، png یا webp مجاز است');
        }

        $directory = self::root() . '/' . $folder;

        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Cannot create upload directory: ' . $directory);
        }

        $name = bin2hex(random_bytes(16)) . '.' . self::ALLOWED_TYPES[$mime];

        if (!move_uploaded_file($tmpName, $directory . '/' . $name)) {
            throw new RuntimeException('Cannot move uploaded file to: ' . $directory);
        }

        return '/uploads/' . $folder . '/' . $name;
    }

    public static function normalizeUrl(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || str_contains($trimmed, '..') || str_contains($trimmed, '\\')) {
            return null;
        }

        $path = parse_url($trimmed, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            return null;
        }

        $normalized = '/' . ltrim($path, '/');
        if (preg_match('#^/uploads/(?:slides|contents|users|professors)/[a-zA-Z0-9._-]+$#', $normalized) !== 1) {
            return null;
        }

        return $normalized;
    }

    public static function publicPath(mixed $url): ?string
    {
        if (!is_string($url) || trim($url) === '') {
            return null;
        }

        $trimmed = trim($url);

        return str_starts_with($trimmed, 'uploads/') ? '/' . $trimmed : $trimmed;
    }

    public static function delete(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        $relative = ltrim($path, '/');
        if (!str_starts_with($relative, 'uploads/')) {
            return;
        }

        $root = realpath(self::root());
        $file = realpath(self::diskPath($relative));

        if ($root === false || $file === false) {
            return;
        }

        if (!str_starts_with($file, $root . DIRECTORY_SEPARATOR)) {
            return;
        }

        if (is_file($file) && !unlink($file)) {
            throw new RuntimeException('حذف فایل ناموفق بود');
        }
    }

    public static function diskPath(string $path): string
    {
        return self::publicBase() . '/' . ltrim($path, '/');
    }

    public static function publicBase(): string
    {
        if (defined('PUBLIC_PATH') && is_string(PUBLIC_PATH) && PUBLIC_PATH !== '') {
            return rtrim(PUBLIC_PATH, '/\\');
        }

        $publicDir = BASE_PATH . '/public';

        return is_dir($publicDir) ? $publicDir : BASE_PATH;
    }

    private static function root(): string
    {
        return self::publicBase() . '/uploads';
    }

    private static function invalid(string $message): HttpException
    {
        return new HttpException('اطلاعات ارسالی نامعتبر است', 422, ['image' => $message]);
    }
}