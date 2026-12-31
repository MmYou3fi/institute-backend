<?php

declare(strict_types=1);

namespace Helpers;

use Core\HttpException;
use finfo;
use RuntimeException;
use ZipArchive;

/**
 * Private storage and validation for support ticket attachments.
 * Files are stored under storage/support/{ticketId}/ outside the web root.
 * MIME type is detected from the real file content (finfo + zip inspection),
 * never from the client extension.
 */
final class SupportUpload
{
    public const MAX_FILES = 3;

    public const MAX_SIZE = 10485760; // 10 MB

    private const PRIVATE_PREFIX = 'storage/support/';

    private const UPLOAD_ERRORS = [
        UPLOAD_ERR_INI_SIZE => 'حجم فایل بیشتر از حد مجاز سرور است',
        UPLOAD_ERR_FORM_SIZE => 'حجم فایل بیشتر از حد مجاز است',
        UPLOAD_ERR_PARTIAL => 'فایل به‌صورت ناقص آپلود شد',
        UPLOAD_ERR_NO_FILE => 'فایلی ارسال نشده است',
        UPLOAD_ERR_NO_TMP_DIR => 'پوشه‌ی موقت آپلود روی سرور وجود ندارد',
        UPLOAD_ERR_CANT_WRITE => 'ذخیره‌ی فایل روی سرور ممکن نشد',
        UPLOAD_ERR_EXTENSION => 'آپلود توسط یک افزونه‌ی PHP متوقف شد',
    ];

    private const ALLOWED = [
        'pdf' => ['mime' => 'application/pdf', 'ext' => 'pdf'],
        'jpg' => ['mime' => 'image/jpeg', 'ext' => 'jpg'],
        'png' => ['mime' => 'image/png', 'ext' => 'png'],
        'webp' => ['mime' => 'image/webp', 'ext' => 'webp'],
        'zip' => ['mime' => 'application/zip', 'ext' => 'zip'],
        'txt' => ['mime' => 'text/plain', 'ext' => 'txt'],
        'xlsx' => ['mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'ext' => 'xlsx'],
        'docx' => ['mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'ext' => 'docx'],
    ];

    /** Detects the real type from file content. Returns null when not allowed. */
    public static function detectType(string $tmpName): ?array
    {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmpName);

        if (!is_string($mime) || $mime === '') {
            return null;
        }

        $mime = strtolower(trim($mime));

        if ($mime === 'application/pdf') {
            return self::type('pdf');
        }

        if ($mime === 'image/jpeg') {
            return self::type('jpg');
        }

        if ($mime === 'image/png') {
            return self::type('png');
        }

        if ($mime === 'image/webp') {
            return self::type('webp');
        }

        if ($mime === 'text/plain') {
            return self::type('txt');
        }

        $zipMimes = [
            'application/zip',
            'application/x-zip',
            'application/x-zip-compressed',
            'multipart/x-zip',
            'application/x-compressed',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];

        if (!in_array($mime, $zipMimes, true)) {
            return null;
        }

        $kind = self::detectZipKind($tmpName);

        return $kind === null ? null : self::type($kind);
    }

    private static function detectZipKind(string $tmpName): ?string
    {
        $zip = new ZipArchive();

        if ($zip->open($tmpName) !== true) {
            return null;
        }

        try {
            if ($zip->locateName('word/document.xml') !== false) {
                return 'docx';
            }

            if ($zip->locateName('xl/workbook.xml') !== false) {
                return 'xlsx';
            }

            return 'zip';
        } finally {
            $zip->close();
        }
    }

    private static function type(string $type): array
    {
        return [
            'type' => $type,
            'mime' => self::ALLOWED[$type]['mime'],
            'ext' => self::ALLOWED[$type]['ext'],
        ];
    }

    /**
     * Validates uploads and returns metadata ready to be stored.
     *
     * @param array<int, array{name:string, type:string, tmp_name:string, error:int, size:int}> $files
     * @return array<int, array{tmp_name:string, file_name:string, mime_type:string, file_size:int, ext:string}>
     */
    public static function prepare(array $files): array
    {
        if (count($files) > self::MAX_FILES) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'attachments' => 'حداکثر ' . self::MAX_FILES . ' فایل پیوست مجاز است',
            ]);
        }

        $prepared = [];

        foreach ($files as $file) {
            $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

            if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
                throw new HttpException('حجم فایل پیوست بیشتر از حد مجاز است', 413, [
                    'attachments' => 'حجم هر فایل پیوست نباید بیشتر از ۱۰ مگابایت باشد',
                ]);
            }

            if ($error !== UPLOAD_ERR_OK) {
                throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                    'attachments' => self::UPLOAD_ERRORS[$error] ?? 'آپلود فایل با خطا مواجه شد',
                ]);
            }

            $tmpName = (string) ($file['tmp_name'] ?? '');

            if ($tmpName === '' || !is_uploaded_file($tmpName)) {
                throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                    'attachments' => 'فایل ارسال‌شده معتبر نیست',
                ]);
            }

            $size = filesize($tmpName);

            if ($size === false) {
                throw new RuntimeException('Cannot read uploaded file size');
            }

            if ($size > self::MAX_SIZE) {
                throw new HttpException('حجم فایل پیوست بیشتر از حد مجاز است', 413, [
                    'attachments' => 'حجم هر فایل پیوست نباید بیشتر از ۱۰ مگابایت باشد',
                ]);
            }

            $detected = self::detectType($tmpName);

            if ($detected === null) {
                throw new HttpException('فرمت فایل پیوست مجاز نیست', 415, [
                    'attachments' => 'فرمت فایل مجاز نیست (pdf، jpg، jpeg، png، webp، zip، txt، xlsx، docx)',
                ]);
            }

            $prepared[] = [
                'tmp_name' => $tmpName,
                'file_name' => AssignmentUpload::sanitizeName((string) ($file['name'] ?? ''), $detected['ext']),
                'mime_type' => $detected['mime'],
                'file_size' => (int) $size,
                'ext' => $detected['ext'],
            ];
        }

        return $prepared;
    }

    /**
     * Moves validated files to private storage storage/support/{ticketId}/.
     *
     * @param array<int, array{tmp_name:string, file_name:string, mime_type:string, file_size:int, ext:string}> $prepared
     * @return array<int, array{file_url:string, file_name:string, mime_type:string, file_size:int}>
     */
    public static function store(int $ticketId, array $prepared): array
    {
        if ($ticketId < 1) {
            throw new RuntimeException('Invalid ticket id');
        }

        $directory = self::root() . '/' . $ticketId;
        $stored = [];

        try {
            foreach ($prepared as $file) {
                if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
                    throw new RuntimeException('Cannot create support storage directory');
                }

                $diskName = bin2hex(random_bytes(16)) . '.' . $file['ext'];

                if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $diskName)) {
                    throw new RuntimeException('Cannot move uploaded file to support storage');
                }

                $stored[] = [
                    'file_url' => self::PRIVATE_PREFIX . $ticketId . '/' . $diskName,
                    'file_name' => $file['file_name'],
                    'mime_type' => $file['mime_type'],
                    'file_size' => $file['file_size'],
                ];
            }
        } catch (\Throwable $exception) {
            foreach ($stored as $row) {
                self::deleteStored($row['file_url']);
            }

            throw $exception;
        }

        return $stored;
    }

    /** ASCII-safe file name for Content-Disposition and MIME headers (single extension). */
    public static function headerFilename(string $name): string
    {
        $name = trim($name);
        $dot = strrpos($name, '.');
        $extension = '';
        $base = $name;

        if ($dot !== false) {
            $candidate = strtolower(substr($name, $dot + 1));

            if (preg_match('/^[a-z0-9]{1,5}$/', $candidate) === 1) {
                $extension = $candidate;
                $base = substr($name, 0, $dot);
            }
        }

        $base = preg_replace('/[^A-Za-z0-9_-]+/', '_', $base) ?? '';
        $base = trim($base, '_-');

        if (strlen($base) > 80) {
            $base = substr($base, 0, 80);
        }

        if ($base === '') {
            $base = 'file';
        }

        return $extension === '' ? $base : $base . '.' . $extension;
    }

    /** Resolves a private storage path; null for missing files or paths outside the private root. */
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

        if ($path !== null) {
            @unlink($path);
        }
    }

    private static function root(): string
    {
        return BASE_PATH . '/storage/support';
    }
}
