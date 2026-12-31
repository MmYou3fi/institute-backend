<?php

declare(strict_types=1);

namespace Controllers;

use Core\HttpException;
use Core\Request;
use Core\Response;
use Helpers\BackupService;
use Helpers\Pagination;
use Models\Backup;

/**
 * Admin-only backup and restore endpoints.
 * Every route using this controller has AuthMiddleware + RoleMiddleware('admin').
 */
final class BackupController
{
    /** GET /api/admin/backup/logs */
    public static function logs(Request $request): void
    {
        $pagination = Pagination::fromRequest($request);
        $type = self::filterValue(
            $request->query('type'),
            Backup::TYPES,
            'type',
            'نوع عملیات باید backup یا restore باشد'
        );
        $status = self::filterValue(
            $request->query('status'),
            Backup::STATUSES,
            'status',
            'وضعیت باید success یا failed باشد'
        );

        $result = Backup::listLogs($type, $status, (int) $pagination['per_page'], (int) $pagination['offset']);

        Response::success([
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => (int) $pagination['page'],
            'per_page' => (int) $pagination['per_page'],
        ], 'تاریخچه عملیات بکاپ‌گیری و بازگردانی');
    }

    /** GET /api/admin/backup/logs/{backupCode} */
    public static function show(Request $request, string $backupCode): void
    {
        if (preg_match('/^[0-9]{6}$/', $backupCode) !== 1) {
            throw new HttpException('رکورد بکاپ یافت نشد', 404);
        }

        $row = Backup::findByCode($backupCode);

        if ($row === null) {
            throw new HttpException('رکورد بکاپ یافت نشد', 404);
        }

        Response::success(Backup::detail($row), 'جزئیات رکورد بکاپ');
    }

    /** POST /api/admin/backup/export */
    public static function export(Request $request): void
    {
        $result = BackupService::export(self::adminId($request), self::ip(), $request->input('password'));
        $path = (string) $result['path'];

        try {
            if (!is_file($path)) {
                throw new HttpException('تهیه بکاپ ناموفق بود', 500);
            }

            $size = filesize($path);
            http_response_code(200);
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $result['filename'] . '"');
            header('Content-Length: ' . ($size === false ? 0 : $size));
            header('X-Backup-Code: ' . $result['backup_code']);
            header('X-Backup-Tables: ' . $result['tables_count']);
            header('X-Backup-Rows: ' . $result['total_rows']);
            header('Cache-Control: no-store');
            header('X-Content-Type-Options: nosniff');
            readfile($path);
        } finally {
            BackupService::removeDirectory((string) $result['work_dir']);
        }

        exit;
    }

    /** POST /api/admin/backup/restore/validate */
    public static function validateRestore(Request $request): void
    {
        $result = BackupService::validateRestore(
            self::adminId($request),
            self::ip(),
            $request->input('password'),
            $request->file('file'),
            $request->input('mode')
        );

        Response::success($result, 'فایل بکاپ معتبر و آماده بازگردانی است');
    }

    /** POST /api/admin/backup/restore */
    public static function restore(Request $request): void
    {
        $result = BackupService::restore(
            self::adminId($request),
            self::ip(),
            $request->input('password'),
            $request->file('file'),
            $request->input('mode')
        );

        Response::success($result, 'بازگردانی اطلاعات با موفقیت انجام شد');
    }

    // ------------------------------------------------------------------

    private static function adminId(Request $request): int
    {
        return (int) ($request->user['user_id'] ?? 0);
    }

    private static function ip(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';

        return is_string($ip) ? substr($ip, 0, 45) : '';
    }

    private static function filterValue(mixed $value, array $allowed, string $field, string $message): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (!is_string($value) || !in_array($value, $allowed, true)) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [$field => $message]);
        }

        return $value;
    }
}
