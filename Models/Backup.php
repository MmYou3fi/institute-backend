<?php

declare(strict_types=1);

namespace Models;

use Core\Database;
use Helpers\JalaliDate;
use PDO;
use PDOException;
use RuntimeException;

final class Backup
{
    private const ROW_SELECT = 'SELECT l.log_id, l.backup_code, l.type, l.status, l.tables_count, l.total_rows,
            l.file_size, l.file_name, l.manifest_sha256, l.error_summary, l.details_json, l.ip_address, l.created_at,
            u.fullname AS admin_name
        FROM backup_logs l
        LEFT JOIN users u ON u.user_id = l.admin_user_id';

    public const TYPES = ['backup', 'restore'];

    public const STATUSES = ['success', 'failed'];

    // ------------------------------------------------------------------
    // Listings
    // ------------------------------------------------------------------

    /** @return array{items: array<int, array<string, mixed>>, total: int} */
    public static function listLogs(?string $type, ?string $status, int $limit, int $offset): array
    {
        $pdo = Database::connection();
        $where = [];
        $params = [];

        if ($type !== null) {
            $where[] = 'l.type = :type';
            $params['type'] = $type;
        }

        if ($status !== null) {
            $where[] = 'l.status = :status';
            $params['status'] = $status;
        }

        $clause = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

        $count = $pdo->prepare('SELECT COUNT(*) FROM backup_logs l' . $clause);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $statement = $pdo->prepare(
            self::ROW_SELECT . $clause . ' ORDER BY l.created_at DESC, l.log_id DESC LIMIT :limit OFFSET :offset'
        );

        foreach ($params as $name => $value) {
            $statement->bindValue(':' . $name, $value);
        }

        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => array_map(static fn (array $row): array => self::shape($row), $statement->fetchAll()),
            'total' => $total,
        ];
    }

    public static function findByCode(string $code): ?array
    {
        $statement = Database::connection()->prepare(self::ROW_SELECT . ' WHERE l.backup_code = :code');
        $statement->execute(['code' => $code]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    // ------------------------------------------------------------------
    // Shaping
    // ------------------------------------------------------------------

    public static function shape(array $row): array
    {
        $type = (string) $row['type'];
        $status = (string) $row['status'];

        return [
            'log_id' => (int) $row['log_id'],
            'backup_code' => (string) $row['backup_code'],
            'type' => $type,
            'title' => self::title($type),
            'status' => $status,
            'status_label' => self::statusLabel($status),
            'tables_count' => (int) $row['tables_count'],
            'total_rows' => (int) $row['total_rows'],
            'file_size' => (int) $row['file_size'],
            'file_name' => $row['file_name'] === null ? null : (string) $row['file_name'],
            'admin_name' => $row['admin_name'] === null ? null : (string) $row['admin_name'],
            'error_summary' => $row['error_summary'] === null ? null : (string) $row['error_summary'],
            'created_at' => Score::iso($row['created_at']),
            'created_at_jalali' => self::jalaliStamp($row['created_at']),
        ];
    }

    public static function detail(array $row): array
    {
        return self::shape($row) + [
            'manifest_sha256' => $row['manifest_sha256'] === null ? null : (string) $row['manifest_sha256'],
            'ip_address' => $row['ip_address'] === null ? null : (string) $row['ip_address'],
            'details' => self::decodeDetails($row['details_json'] ?? null),
        ];
    }

    public static function title(string $type): string
    {
        return $type === 'restore' ? 'بازگردانی بکاپ' : 'بکاپ‌گیری';
    }

    public static function statusLabel(string $status): string
    {
        return $status === 'success' ? 'موفق' : 'ناموفق';
    }

    /** "YYYY/MM/DD HH:MM" in Tehran time. */
    public static function jalaliStamp(?string $timestamp): ?string
    {
        if ($timestamp === null || $timestamp === '') {
            return null;
        }

        $time = strtotime($timestamp);

        if ($time === false) {
            return null;
        }

        $jalali = JalaliDate::fromGregorian(date('Y-m-d', $time));

        return $jalali === null ? null : $jalali . ' ' . date('H:i', $time);
    }

    /** @return array{tables_summary: array, warnings: array, errors: array} */
    private static function decodeDetails(?string $json): array
    {
        $empty = ['tables_summary' => [], 'warnings' => [], 'errors' => []];

        if ($json === null || $json === '') {
            return $empty;
        }

        $data = json_decode($json, true);

        if (!is_array($data)) {
            return $empty;
        }

        return [
            'tables_summary' => is_array($data['tables_summary'] ?? null) ? $data['tables_summary'] : [],
            'warnings' => is_array($data['warnings'] ?? null) ? $data['warnings'] : [],
            'errors' => is_array($data['errors'] ?? null) ? $data['errors'] : [],
        ];
    }

    // ------------------------------------------------------------------
    // Code generation and log insertion
    // ------------------------------------------------------------------

    /** Generates an unused 6-digit code for the given table/column. */
    public static function generateCode(string $table, string $column): string
    {
        if (preg_match('/^[a-z_]+$/', $table) !== 1 || preg_match('/^[a-z_]+$/', $column) !== 1) {
            throw new RuntimeException('Invalid code table');
        }

        $pdo = Database::connection();
        $check = $pdo->prepare('SELECT COUNT(*) FROM `' . $table . '` WHERE `' . $column . '` = :code');

        for ($i = 0; $i < 10; $i++) {
            $code = (string) random_int(100000, 999999);
            $check->execute(['code' => $code]);

            if ((int) $check->fetchColumn() === 0) {
                return $code;
            }
        }

        throw new RuntimeException('Cannot generate unique code');
    }

    /**
     * Inserts a backup_logs row. On a UNIQUE(backup_code) collision (SQLSTATE
     * 23000) a new 6-digit code is generated and the insert is retried, up to
     * 5 attempts in total.
     *
     * @return array{log_id: int, backup_code: string, created_at: string}
     */
    public static function insertLog(array $data): array
    {
        $pdo = Database::connection();
        $code = isset($data['backup_code']) && preg_match('/^[0-9]{6}$/', (string) $data['backup_code']) === 1
            ? (string) $data['backup_code']
            : null;
        $attempts = 0;

        while (true) {
            $attempts++;

            if ($code === null) {
                $code = (string) random_int(100000, 999999);
            }

            try {
                $statement = $pdo->prepare(
                    'INSERT INTO backup_logs
                        (backup_code, type, admin_user_id, status, tables_count, total_rows, file_size,
                         file_name, manifest_sha256, error_summary, details_json, ip_address)
                     VALUES
                        (:backup_code, :type, :admin_user_id, :status, :tables_count, :total_rows, :file_size,
                         :file_name, :manifest_sha256, :error_summary, :details_json, :ip_address)'
                );
                $statement->execute([
                    'backup_code' => $code,
                    'type' => (string) $data['type'],
                    'admin_user_id' => (int) $data['admin_user_id'],
                    'status' => (string) $data['status'],
                    'tables_count' => (int) ($data['tables_count'] ?? 0),
                    'total_rows' => (int) ($data['total_rows'] ?? 0),
                    'file_size' => (int) ($data['file_size'] ?? 0),
                    'file_name' => $data['file_name'] ?? null,
                    'manifest_sha256' => $data['manifest_sha256'] ?? null,
                    'error_summary' => $data['error_summary'] ?? null,
                    'details_json' => $data['details_json'] ?? null,
                    'ip_address' => $data['ip_address'] ?? null,
                ]);
                $logId = (int) $pdo->lastInsertId();

                $created = $pdo->prepare('SELECT created_at FROM backup_logs WHERE log_id = :id');
                $created->execute(['id' => $logId]);

                return [
                    'log_id' => $logId,
                    'backup_code' => $code,
                    'created_at' => (string) $created->fetchColumn(),
                ];
            } catch (PDOException $exception) {
                if ((string) $exception->getCode() === '23000' && $attempts < 5) {
                    $code = null;
                    continue;
                }

                throw $exception;
            }
        }
    }
}
