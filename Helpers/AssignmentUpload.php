<?php

declare(strict_types=1);

namespace Helpers;

use Core\HttpException;
use finfo;
use RuntimeException;

/**
 * Private storage and validation helper for the assignments feature.
 * Files are stored outside the public web root. Only metadata is kept in the
 * database; file_url points to a protected download endpoint in API responses.
 */
final class AssignmentUpload
{
    public const KIND_ATTACHMENT = 'attachment';

    public const KIND_SUBMISSION = 'submission';

    public const MAX_ATTACHMENTS = 10;

    public const MAX_SUBMISSION_FILES = 5;

    private const PRIVATE_PREFIX = 'storage/assignments/';

    private const MB = 1048576;

    /** mime => [extension, max bytes] */
    private const TYPES = [
        self::KIND_ATTACHMENT => [
            'image/jpeg' => ['ext' => 'jpg', 'max' => 5 * self::MB],
            'image/png' => ['ext' => 'png', 'max' => 5 * self::MB],
            'image/webp' => ['ext' => 'webp', 'max' => 5 * self::MB],
        ],
        self::KIND_SUBMISSION => [
            'application/pdf' => ['ext' => 'pdf', 'max' => 15 * self::MB],
            'image/jpeg' => ['ext' => 'jpg', 'max' => 5 * self::MB],
            'image/png' => ['ext' => 'png', 'max' => 5 * self::MB],
            'image/webp' => ['ext' => 'webp', 'max' => 5 * self::MB],
            'video/mp4' => ['ext' => 'mp4', 'max' => 50 * self::MB],
            'video/webm' => ['ext' => 'webm', 'max' => 50 * self::MB],
            'video/quicktime' => ['ext' => 'mov', 'max' => 50 * self::MB],
        ],
    ];

    private const MIME_MESSAGES = [
        self::KIND_ATTACHMENT => 'فقط تصویر jpg، png یا webp مجاز است',
        self::KIND_SUBMISSION => 'فقط فایل pdf، تصویر jpg/png/webp یا ویدیوی mp4/webm/mov مجاز است',
    ];

    private const UPLOAD_ERRORS = [
        UPLOAD_ERR_PARTIAL => 'فایل به‌صورت ناقص آپلود شد',
        UPLOAD_ERR_NO_FILE => 'فایلی ارسال نشده است',
        UPLOAD_ERR_NO_TMP_DIR => 'پوشه‌ی موقت آپلود روی سرور وجود ندارد',
        UPLOAD_ERR_CANT_WRITE => 'ذخیره‌ی فایل روی سرور ممکن نشد',
        UPLOAD_ERR_EXTENSION => 'آپلود توسط یک افزونه‌ی PHP متوقف شد',
    ];

    // ------------------------------------------------------------------
    // Pure validation helpers
    // ------------------------------------------------------------------

    public static function maxCount(string $kind): int
    {
        return $kind === self::KIND_ATTACHMENT ? self::MAX_ATTACHMENTS : self::MAX_SUBMISSION_FILES;
    }

    public static function field(string $kind): string
    {
        return $kind === self::KIND_ATTACHMENT ? 'attachments' : 'files';
    }

    public static function isAllowed(string $kind, string $mime): bool
    {
        return isset(self::TYPES[$kind][$mime]);
    }

    public static function extension(string $kind, string $mime): ?string
    {
        return self::TYPES[$kind][$mime]['ext'] ?? null;
    }

    public static function maxBytes(string $kind, string $mime): ?int
    {
        return self::TYPES[$kind][$mime]['max'] ?? null;
    }

    public static function assertMime(string $kind, string $mime): void
    {
        if (!self::isAllowed($kind, $mime)) {
            throw new HttpException('فرمت فایل مجاز نیست', 415, [
                self::field($kind) => self::MIME_MESSAGES[$kind] ?? 'فرمت فایل مجاز نیست',
            ]);
        }
    }

    public static function assertSize(string $kind, string $mime, int $size): void
    {
        $max = self::maxBytes($kind, $mime);

        if ($max === null || $size <= $max) {
            return;
        }

        $limit = intdiv($max, self::MB);
        $label = $kind === self::KIND_ATTACHMENT
            ? 'حجم تصویر پیوست نباید بیشتر از ' . $limit . ' مگابایت باشد'
            : 'حجم این فایل نباید بیشتر از ' . $limit . ' مگابایت باشد';

        throw new HttpException('حجم فایل بیشتر از حد مجاز است', 413, [
            self::field($kind) => $label,
        ]);
    }

    /**
     * Normalizes $_FILES entries (single file or name[] arrays) into a list.
     * Entries without a file (UPLOAD_ERR_NO_FILE) are skipped.
     *
     * @return array<int, array{name:string, type:string, tmp_name:string, error:int, size:int}>
     */
    public static function normalize(?array $raw): array
    {
        if ($raw === null) {
            return [];
        }

        $names = $raw['name'] ?? null;

        if (!is_array($names)) {
            $file = [
                'name' => (string) ($raw['name'] ?? ''),
                'type' => (string) ($raw['type'] ?? ''),
                'tmp_name' => (string) ($raw['tmp_name'] ?? ''),
                'error' => (int) ($raw['error'] ?? UPLOAD_ERR_NO_FILE),
                'size' => (int) ($raw['size'] ?? 0),
            ];

            return $file['error'] === UPLOAD_ERR_NO_FILE ? [] : [$file];
        }

        $list = [];

        foreach (array_keys($names) as $index) {
            $error = (int) ($raw['error'][$index] ?? UPLOAD_ERR_NO_FILE);

            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $list[] = [
                'name' => (string) ($names[$index] ?? ''),
                'type' => (string) ($raw['type'][$index] ?? ''),
                'tmp_name' => (string) ($raw['tmp_name'][$index] ?? ''),
                'error' => $error,
                'size' => (int) ($raw['size'][$index] ?? 0),
            ];
        }

        return $list;
    }

    /**
     * Returns the normalized files of one request field and enforces the
     * minimum count. Throws 422 when a required field has no file.
     *
     * @return array<int, array{name:string, type:string, tmp_name:string, error:int, size:int}>
     */
    public static function files(?array $raw, string $kind, bool $required): array
    {
        $files = self::normalize($raw);
        $field = self::field($kind);

        if ($files === [] && $required) {
            $message = $kind === self::KIND_ATTACHMENT
                ? 'حداقل یک تصویر پیوست الزامی است'
                : 'حداقل یک فایل برای ارسال الزامی است';

            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [$field => $message]);
        }

        return $files;
    }

    public static function assertCount(int $count, string $kind, int $existing = 0): void
    {
        if ($existing + $count > self::maxCount($kind)) {
            $max = self::maxCount($kind);
            $message = $kind === self::KIND_ATTACHMENT
                ? 'تعداد تصاویر پیوست حداکثر ' . $max . ' عدد است'
                : 'تعداد فایل‌های هر ارسال حداکثر ' . $max . ' عدد است';

            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                self::field($kind) => $message,
            ]);
        }
    }

    public static function sanitizeName(string $name, string $ext): string
    {
        $name = str_replace('\\', '/', $name);
        $parts = explode('/', $name);
        $name = (string) end($parts);
        $name = preg_replace('/[\x00-\x1F\x7F"<>|:*?\/\\\\]+/u', '_', $name) ?? '';
        $name = trim($name, " .\t\n\r\0\x0B");

        if ($name === '') {
            $name = 'file';
        }

        if (mb_strlen($name, 'UTF-8') > 200) {
            $name = mb_substr($name, 0, 200, 'UTF-8');
        }

        $suffix = '.' . $ext;
        $lower = mb_strtolower($name, 'UTF-8');

        if (!str_ends_with($lower, $suffix)) {
            $name = preg_replace('/\.[A-Za-z0-9]{1,5}$/', '', $name) ?? $name;
            $name .= $suffix;
        }

        return $name;
    }

    /** ASCII-safe file name for the Content-Disposition header. */
    public static function headerFilename(string $name): string
    {
        $name = trim($name);
        $extension = '';
        $dot = strrpos($name, '.');

        if ($dot !== false) {
            $candidate = strtolower(substr($name, $dot + 1));

            if (preg_match('/^[a-z0-9]{1,5}$/', $candidate) === 1) {
                $extension = $candidate;
            }
        }

        $base = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name) ?? '';
        $base = trim($base, '._-');

        if (strlen($base) > 80) {
            $base = substr($base, 0, 80);
        }

        if ($base === '' || ($extension !== '' && strtolower($base) === $extension)) {
            $base = 'file';
        }

        return $extension === '' ? $base : $base . '.' . $extension;
    }

    // ------------------------------------------------------------------
    // Storage (private folder outside public)
    // ------------------------------------------------------------------

    /**
     * Validates and stores files under storage/assignments/{scope}.
     * Returns metadata rows ready for the database. On any error all files
     * already moved by this call are deleted.
     *
     * @param array<int, array{name:string, type:string, tmp_name:string, error:int, size:int}> $files
     * @return array<int, array{file_url:string, file_name:string, mime_type:string, file_size:int}>
     */
    public static function store(string $kind, array $files, string $scope): array
    {
        if (!isset(self::TYPES[$kind])) {
            throw new RuntimeException('Unknown assignment upload kind: ' . $kind);
        }

        if (preg_match('#^(attachments|submissions)/[1-9][0-9]*$#', $scope) !== 1) {
            throw new RuntimeException('Invalid assignment upload scope: ' . $scope);
        }

        $field = self::field($kind);
        $directory = self::root() . '/' . $scope;
        $stored = [];
        $info = new finfo(FILEINFO_MIME_TYPE);

        try {
            foreach ($files as $file) {
                $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

                if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
                    throw new HttpException('حجم فایل بیشتر از حد مجاز سرور است', 413, [
                        $field => 'حجم فایل بیشتر از حد مجاز سرور است',
                    ]);
                }

                if ($error !== UPLOAD_ERR_OK) {
                    throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                        $field => self::UPLOAD_ERRORS[$error] ?? 'آپلود فایل با خطا مواجه شد',
                    ]);
                }

                $tmpName = (string) ($file['tmp_name'] ?? '');

                if ($tmpName === '' || !is_uploaded_file($tmpName)) {
                    throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                        $field => 'فایل ارسال‌شده معتبر نیست',
                    ]);
                }

                $size = filesize($tmpName);

                if ($size === false) {
                    throw new RuntimeException('Cannot read uploaded file size');
                }

                $mime = $info->file($tmpName);

                if (!is_string($mime) || $mime === '') {
                    throw new HttpException('فرمت فایل مجاز نیست', 415, [
                        $field => self::MIME_MESSAGES[$kind] ?? 'فرمت فایل مجاز نیست',
                    ]);
                }

                self::assertMime($kind, $mime);
                self::assertSize($kind, $mime, $size);

                $extension = self::extension($kind, $mime);

                if ($extension === null) {
                    throw new HttpException('فرمت فایل مجاز نیست', 415, [
                        $field => self::MIME_MESSAGES[$kind] ?? 'فرمت فایل مجاز نیست',
                    ]);
                }

                if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
                    throw new RuntimeException('Cannot create assignment storage directory: ' . $directory);
                }

                $diskName = bin2hex(random_bytes(16)) . '.' . $extension;

                if (!move_uploaded_file($tmpName, $directory . '/' . $diskName)) {
                    throw new RuntimeException('Cannot move uploaded file to: ' . $directory);
                }

                $stored[] = [
                    'file_url' => self::PRIVATE_PREFIX . $scope . '/' . $diskName,
                    'file_name' => self::sanitizeName((string) ($file['name'] ?? ''), $extension),
                    'mime_type' => $mime,
                    'file_size' => $size,
                ];
            }
        } catch (\Throwable $exception) {
            self::deleteMany(array_column($stored, 'file_url'));
            throw $exception;
        }

        return $stored;
    }

    /**
     * Resolves a private storage path to an absolute file path.
     * Returns null for missing files or paths outside the private root.
     */
    public static function diskPath(?string $stored): ?string
    {
        if ($stored === null || !str_starts_with($stored, self::PRIVATE_PREFIX)) {
            return null;
        }

        $root = realpath(self::root());

        if ($root === false) {
            return null;
        }

        $path = realpath(BASE_PATH . '/' . $stored);

        if ($path === false || !is_file($path)) {
            return null;
        }

        if (!str_starts_with($path, $root . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $path;
    }

    public static function deleteStored(?string $stored): void
    {
        $path = self::diskPath($stored);

        if ($path !== null && is_file($path)) {
            @unlink($path);
        }
    }

    /** @param array<int, string> $stored */
    public static function deleteMany(array $stored): void
    {
        foreach ($stored as $path) {
            self::deleteStored($path);
        }
    }

    private static function root(): string
    {
        return BASE_PATH . '/storage/assignments';
    }
}
