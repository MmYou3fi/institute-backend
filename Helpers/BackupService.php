<?php

declare(strict_types=1);

namespace Helpers;

use Core\Database;
use Core\Env;
use Core\HttpException;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Models\Backup;
use PDO;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Backup and restore engine for the EIM admin panel.
 *
 * Security highlights:
 *  - admin password re-check with rate limit (backup_auth_attempts)
 *  - GET_LOCK concurrency lock on the same PDO connection
 *  - dynamic table discovery + FK topological order from INFORMATION_SCHEMA
 *  - HMAC-SHA256 signed manifest (BACKUP_HMAC_SECRET)
 *  - Zip Slip / Zip Bomb checks, XXE-safe XLSX reading
 *  - full validation before any DELETE, no TRUNCATE (transaction safe)
 *  - Pre-Restore Safety Snapshot in private storage
 */
final class BackupService
{
    public const LOCK_NAME = 'eim_backup_restore_lock';

    public const MAX_ZIP_SIZE = 52428800; // 50 MB

    public const MAX_FILES = 150;

    public const MAX_EXTRACTED_SIZE = 262144000; // 250 MB

    public const MAX_RATIO = 100;

    public const MAX_ISSUES = 50;

    public const MODES = ['strict', 'allow_modified', 'allow_partial_tables'];

    public const AUTH_WINDOW_MINUTES = 15;

    public const AUTH_MAX_FAILURES = 5;

    public const FORMAT = 'kooch-eim-backup';

    public const FORMAT_VERSION = '1.0';

    public const APP_NAME = 'Kooch Language Academy EIM';

    /** Tables stored in the backup but never rewritten by restore. */
    private const NON_RESTORABLE = [
        'backup_logs' => true,
        'backup_auth_attempts' => true,
        'support_tickets' => true,
        'support_ticket_attachments' => true,
    ];

    // ------------------------------------------------------------------
    // Pure helpers (tested without a database)
    // ------------------------------------------------------------------

    public static function isRestorable(string $table): bool
    {
        return !isset(self::NON_RESTORABLE[$table]);
    }

    /** @return array<int, string> tables that restore must keep untouched */
    public static function nonRestorableTables(): array
    {
        return array_keys(self::NON_RESTORABLE);
    }

    /**
     * Topological order (parents before children). Deterministic, cycle safe.
     *
     * @param array<int, string> $tables
     * @param array<string, array<int, string>> $parentsByChild child => list of parent tables
     * @return array<int, string>
     */
    public static function sortTables(array $tables, array $parentsByChild): array
    {
        $tables = array_values(array_unique(array_map('strval', $tables)));
        $set = array_flip($tables);
        $childrenByParent = [];
        $indegree = [];
        $seenEdges = [];

        foreach ($tables as $table) {
            $indegree[$table] = 0;
        }

        foreach ($parentsByChild as $child => $parents) {
            $child = (string) $child;

            if (!isset($set[$child])) {
                continue;
            }

            foreach ((array) $parents as $parent) {
                $parent = (string) $parent;

                if (!isset($set[$parent]) || $parent === $child) {
                    continue;
                }

                $edge = $parent . "\0" . $child;

                if (isset($seenEdges[$edge])) {
                    continue;
                }

                $seenEdges[$edge] = true;
                $childrenByParent[$parent][] = $child;
                $indegree[$child]++;
            }
        }

        $available = [];

        foreach ($indegree as $table => $degree) {
            if ($degree === 0) {
                $available[] = (string) $table;
            }
        }

        sort($available, SORT_STRING);
        $order = [];

        while ($available !== []) {
            $current = array_shift($available);
            $order[] = $current;

            foreach ($childrenByParent[$current] ?? [] as $child) {
                $indegree[$child]--;

                if ($indegree[$child] === 0) {
                    $available[] = $child;
                    sort($available, SORT_STRING);
                }
            }
        }

        if (count($order) < count($tables)) {
            $remaining = array_values(array_diff($tables, $order));
            sort($remaining, SORT_STRING);
            $order = array_merge($order, $remaining);
        }

        return $order;
    }

    /**
     * Canonical signature over the manifest (signature field removed, keys
     * sorted recursively, list order kept).
     */
    public static function manifestSignature(array $manifest, string $secret): string
    {
        unset($manifest['signature_hmac_sha256']);
        $canonical = self::canonicalize($manifest);
        $json = json_encode($canonical, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($json === false) {
            throw new RuntimeException('Cannot encode manifest');
        }

        return hash_hmac('sha256', $json, $secret);
    }

    private static function canonicalize(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map([self::class, 'canonicalize'], $value);
        }

        ksort($value, SORT_STRING);

        foreach ($value as $key => $item) {
            $value[$key] = self::canonicalize($item);
        }

        return $value;
    }

    /**
     * Validates one string value against a normalized column definition.
     * Returns null when valid, or a Persian reason when invalid.
     */
    public static function validateValue(array $column, ?string $value): ?string
    {
        $type = (string) ($column['data_type'] ?? '');
        $nullable = (bool) ($column['nullable'] ?? false);

        if ($column['generated'] ?? false) {
            return null;
        }

        if ($value === null) {
            if ($nullable || ($column['has_default'] ?? false)) {
                return null;
            }

            return 'مقدار NULL برای ستون غیرقابل‌خالی مجاز نیست';
        }

        switch ($type) {
            case 'tinyint':
            case 'smallint':
            case 'mediumint':
            case 'int':
            case 'integer':
            case 'bigint':
                return self::validateInteger($column, $value);

            case 'decimal':
            case 'numeric':
                return self::validateDecimal($column, $value);

            case 'float':
            case 'double':
            case 'real':
                return preg_match('/^-?\d+(?:\.\d+)?$/D', $value) === 1
                    ? null
                    : 'مقدار عددی اعشاری معتبر نیست';

            case 'bit':
                return preg_match('/^[01]+$/D', $value) === 1 ? null : 'مقدار بیتی معتبر نیست';

            case 'char':
            case 'varchar':
                $max = $column['character_maximum_length'] ?? null;

                if ($max !== null && mb_strlen($value, 'UTF-8') > (int) $max) {
                    return 'طول مقدار بیشتر از حداکثر مجاز (' . (int) $max . ' کاراکتر) است';
                }

                return null;

            case 'tinytext':
                return strlen($value) > 255 ? 'طول مقدار بیشتر از حداکثر مجاز است' : null;

            case 'text':
                return strlen($value) > 65535 ? 'طول مقدار بیشتر از حداکثر مجاز است' : null;

            case 'mediumtext':
                return strlen($value) > 16777215 ? 'طول مقدار بیشتر از حداکثر مجاز است' : null;

            case 'longtext':
                return null;

            case 'binary':
            case 'varbinary':
                $max = $column['character_maximum_length'] ?? null;

                if ($max !== null && strlen($value) > (int) $max) {
                    return 'طول مقدار بیشتر از حداکثر مجاز است';
                }

                return null;

            case 'tinyblob':
                return strlen($value) > 255 ? 'طول مقدار بیشتر از حداکثر مجاز است' : null;

            case 'blob':
            case 'mediumblob':
            case 'longblob':
                return null;

            case 'date':
                return self::validateDate($value);

            case 'datetime':
            case 'timestamp':
                return self::validateDateTime($value);

            case 'time':
                return self::validateTime($value);

            case 'year':
                return preg_match('/^(\d{4}|\d{2})$/D', $value) === 1 ? null : 'مقدار سال معتبر نیست';

            case 'enum':
                $values = $column['enum_values'] ?? [];

                return in_array($value, $values, true)
                    ? null
                    : 'مقدار در فهرست مقادیر مجاز ENUM نیست';

            case 'set':
                $values = $column['enum_values'] ?? [];

                if ($value === '') {
                    return null;
                }

                foreach (explode(',', $value) as $part) {
                    if (!in_array($part, $values, true)) {
                        return 'مقدار در فهرست مقادیر مجاز SET نیست';
                    }
                }

                return null;

            case 'json':
                return json_validate($value) ? null : 'مقدار JSON معتبر نیست';

            default:
                return null;
        }
    }

    private static function validateInteger(array $column, string $value): ?string
    {
        if (preg_match('/^-?\d+$/D', $value) !== 1) {
            return 'مقدار عدد صحیح معتبر نیست';
        }

        if (strlen(ltrim($value, '-+')) > 20) {
            return 'مقدار عدد صحیح معتبر نیست';
        }

        $unsigned = str_contains((string) ($column['column_type'] ?? ''), 'unsigned');

        if ($unsigned && str_starts_with($value, '-')) {
            return 'مقدار عدد صحیح نباید منفی باشد';
        }

        $ranges = [
            'tinyint' => ['-128', '127', '0', '255'],
            'smallint' => ['-32768', '32767', '0', '65535'],
            'mediumint' => ['-8388608', '8388607', '0', '16777215'],
            'int' => ['-2147483648', '2147483647', '0', '4294967295'],
            'integer' => ['-2147483648', '2147483647', '0', '4294967295'],
            'bigint' => ['-9223372036854775808', '9223372036854775807', '0', '18446744073709551615'],
        ];

        $range = $ranges[(string) ($column['data_type'] ?? '')] ?? null;

        if ($range === null) {
            return null;
        }

        $min = $unsigned ? $range[2] : $range[0];
        $max = $unsigned ? $range[3] : $range[1];

        if (self::compareBigInt($value, $min) < 0 || self::compareBigInt($value, $max) > 0) {
            return 'مقدار عدد صحیح خارج از محدوده مجاز ستون است';
        }

        return null;
    }

    private static function validateDecimal(array $column, string $value): ?string
    {
        if (preg_match('/^-?\d+(?:\.\d+)?$/D', $value) !== 1) {
            return 'مقدار عددی اعشاری معتبر نیست';
        }

        $unsigned = str_contains((string) ($column['column_type'] ?? ''), 'unsigned');

        if ($unsigned && str_starts_with($value, '-')) {
            return 'مقدار عددی نباید منفی باشد';
        }

        $precision = $column['numeric_precision'] ?? null;

        if ($precision !== null) {
            $scale = (int) ($column['numeric_scale'] ?? 0);
            $parts = explode('.', ltrim($value, '-'), 2);
            $integerPart = ltrim($parts[0], '0');
            $fractionPart = rtrim($parts[1] ?? '', '0');

            if (strlen($fractionPart) > $scale) {
                return 'تعداد ارقام اعشار بیشتر از مقیاس مجاز ستون است';
            }

            $integerDigits = $integerPart === '' ? 0 : strlen($integerPart);

            if ($integerDigits > (int) $precision - $scale) {
                return 'مقدار عددی خارج از محدوده دقت ستون است';
            }
        }

        return null;
    }

    private static function validateDate(string $value): ?string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $m) !== 1) {
            return 'تاریخ معتبر نیست (فرمت YYYY-MM-DD)';
        }

        if ((int) $m[1] < 1000 || (int) $m[1] > 9999 || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return 'تاریخ معتبر نیست (فرمت YYYY-MM-DD)';
        }

        return null;
    }

    private static function validateDateTime(string $value): ?string
    {
        $pattern = '/^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2}):(\d{2})(?:\.\d{1,6})?$/D';

        if (preg_match($pattern, $value, $m) !== 1) {
            return 'تاریخ و ساعت معتبر نیست (فرمت YYYY-MM-DD HH:MM:SS)';
        }

        if (
            (int) $m[1] < 1000
            || (int) $m[1] > 9999
            || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            || (int) $m[4] > 23
            || (int) $m[5] > 59
            || (int) $m[6] > 59
        ) {
            return 'تاریخ و ساعت معتبر نیست (فرمت YYYY-MM-DD HH:MM:SS)';
        }

        return null;
    }

    private static function validateTime(string $value): ?string
    {
        $pattern = '/^-?(\d{1,3}):(\d{2}):(\d{2})(?:\.\d{1,6})?$/D';

        if (preg_match($pattern, $value, $m) !== 1) {
            return 'ساعت معتبر نیست (فرمت HH:MM:SS)';
        }

        if ((int) $m[1] > 838 || (int) $m[2] > 59 || (int) $m[3] > 59) {
            return 'ساعت معتبر نیست (فرمت HH:MM:SS)';
        }

        return null;
    }

    /** Compares two base-10 integer strings without float overflow. */
    public static function compareBigInt(string $a, string $b): int
    {
        $normalize = static function (string $value): array {
            $negative = str_starts_with($value, '-');
            $digits = ltrim($value, '+-0');

            if ($digits === '') {
                $digits = '0';
                $negative = false;
            }

            return [$negative, $digits];
        };

        [$negA, $digitsA] = $normalize($a);
        [$negB, $digitsB] = $normalize($b);

        if ($negA !== $negB) {
            return $negA ? -1 : 1;
        }

        $cmp = strlen($digitsA) <=> strlen($digitsB);

        if ($cmp === 0) {
            $cmp = strcmp($digitsA, $digitsB) <=> 0;
        }

        return $negA ? -$cmp : $cmp;
    }

    /**
     * Checks the ZIP container (Zip Slip, Zip Bomb, allowed entries).
     * Returns name => size info for every entry.
     *
     * @return array<string, array{size: int, comp_size: int}>
     */
    public static function inspectZip(string $zipPath): array
    {
        $zip = new ZipArchive();

        if ($zip->open($zipPath) !== true) {
            throw new HttpException('ساختار فایل ZIP خراب است', 400, ['file' => 'فایل ZIP قابل خواندن نیست']);
        }

        try {
            $count = $zip->numFiles;

            if ($count === 0) {
                throw new HttpException('ساختار فایل ZIP خراب است', 400, ['file' => 'فایل ZIP خالی است']);
            }

            if ($count > self::MAX_FILES) {
                throw new HttpException('فایل بکاپ بیش از حد مجاز فایل دارد', 413, [
                    'file' => 'تعداد فایل‌های ZIP نباید بیشتر از ' . self::MAX_FILES . ' باشد',
                ]);
            }

            $entries = [];
            $totalSize = 0;

            for ($i = 0; $i < $count; $i++) {
                $stat = $zip->statIndex($i);

                if ($stat === false) {
                    throw new HttpException('ساختار فایل ZIP خراب است', 400, ['file' => 'خواندن فهرست ZIP ممکن نشد']);
                }

                $name = (string) $stat['name'];
                self::assertEntryName($name);

                if (isset($entries[$name])) {
                    throw new HttpException('ساختار فایل ZIP خراب است', 400, ['file' => 'نام تکراری در ZIP وجود دارد']);
                }

                $size = (int) $stat['size'];
                $compressed = (int) $stat['comp_size'];

                if ($size > 262144 && $size > self::MAX_RATIO * max(1, $compressed)) {
                    throw new HttpException('نسبت فشرده‌سازی فایل ZIP بیش از حد مجاز است', 413, [
                        'file' => 'نسبت فشرده‌سازی نباید بیشتر از 100:1 باشد',
                    ]);
                }

                $totalSize += $size;

                if ($totalSize > self::MAX_EXTRACTED_SIZE) {
                    throw new HttpException('حجم بازشده فایل بکاپ بیش از حد مجاز است', 413, [
                        'file' => 'حجم بازشده ZIP نباید بیشتر از 250 مگابایت باشد',
                    ]);
                }

                $opsys = 0;
                $attributes = 0;

                if ($zip->getExternalAttributesIndex($i, $opsys, $attributes)) {
                    $mode = ($attributes >> 16) & 0xFFFF;

                    if (($mode & 0170000) === 0120000) {
                        throw new HttpException('فایل ZIP حاوی Symlink است', 400, ['file' => 'Symlink در ZIP مجاز نیست']);
                    }
                }

                if ($name !== 'manifest.json' && !str_ends_with($name, '.xlsx')) {
                    throw new HttpException('فایل ZIP حاوی فایل غیرمجاز است', 400, [
                        'file' => 'فقط manifest.json و فایل‌های xlsx در ریشه ZIP مجاز هستند',
                    ]);
                }

                $entries[$name] = ['size' => $size, 'comp_size' => $compressed];
            }

            if (!isset($entries['manifest.json'])) {
                throw new HttpException('ساختار فایل بکاپ معتبر نیست و متعلق به سامانه EIM نمی‌باشد', 422, [
                    'manifest' => 'فایل manifest.json در ZIP وجود ندارد',
                ]);
            }

            return $entries;
        } finally {
            $zip->close();
        }
    }

    public static function assertEntryName(string $name): void
    {
        $fail = static function (): never {
            throw new HttpException('ساختار فایل ZIP خراب است', 400, [
                'file' => 'مسیر یا نام فایل داخل ZIP مجاز نیست',
            ]);
        };

        if ($name === '' || strlen($name) > 200) {
            $fail();
        }

        if (str_contains($name, '..') || str_contains($name, '/') || str_contains($name, '\\')) {
            $fail();
        }

        if (preg_match('/[\x00-\x1F\x7F]/', $name) === 1) {
            $fail();
        }

        if ($name === 'manifest.json') {
            return;
        }

        if (preg_match('/^[A-Za-z0-9._-]+\.xlsx$/', $name) !== 1) {
            $fail();
        }
    }

    /**
     * Validates and normalizes manifest.json content.
     *
     * @return array{manifest: array<string, mixed>, tables: array<string, array<string, mixed>>}
     */
    public static function parseManifest(string $json): array
    {
        $data = json_decode($json, true);

        if (!is_array($data)) {
            throw new InvalidArgumentException('فایل manifest.json خوانا نیست');
        }

        if (($data['format'] ?? null) !== self::FORMAT) {
            throw new InvalidArgumentException('ساختار فایل بکاپ معتبر نیست و متعلق به سامانه EIM نمی‌باشد');
        }

        if (($data['format_version'] ?? null) !== self::FORMAT_VERSION) {
            throw new InvalidArgumentException('نسخه فرمت فایل بکاپ پشتیبانی نمی‌شود');
        }

        if (!is_string($data['backup_code'] ?? null) || preg_match('/^[0-9]{6}$/', $data['backup_code']) !== 1) {
            throw new InvalidArgumentException('کد بکاپ در manifest نامعتبر است');
        }

        if (
            !is_string($data['signature_hmac_sha256'] ?? null)
            || preg_match('/^[a-f0-9]{64}$/', $data['signature_hmac_sha256']) !== 1
        ) {
            throw new InvalidArgumentException('امضای manifest نامعتبر است');
        }

        if (!is_array($data['tables'] ?? null) || $data['tables'] === []) {
            throw new InvalidArgumentException('فهرست جداول در manifest خالی است');
        }

        $tables = [];

        foreach ($data['tables'] as $entry) {
            if (!is_array($entry)) {
                throw new InvalidArgumentException('ساختار جدول در manifest نامعتبر است');
            }

            $table = $entry['table'] ?? null;
            $file = $entry['file'] ?? null;

            if (!is_string($table) || preg_match('/^[A-Za-z0-9_$]+$/', $table) !== 1) {
                throw new InvalidArgumentException('نام جدول در manifest نامعتبر است');
            }

            if (!is_string($file) || preg_match('/^[A-Za-z0-9._-]+\.xlsx$/', $file) !== 1) {
                throw new InvalidArgumentException('نام فایل در manifest نامعتبر است');
            }

            if (isset($tables[$table])) {
                throw new InvalidArgumentException('جدول تکراری در manifest وجود دارد');
            }

            $order = $entry['order'] ?? null;
            $rowCount = $entry['row_count'] ?? null;
            $columns = $entry['columns'] ?? null;
            $sha = $entry['sha256'] ?? null;
            $restorable = $entry['restorable'] ?? null;

            if (!is_int($order) || $order < 1) {
                throw new InvalidArgumentException('ترتیب جدول در manifest نامعتبر است');
            }

            if (!is_int($rowCount) || $rowCount < 0) {
                throw new InvalidArgumentException('تعداد ردیف جدول در manifest نامعتبر است');
            }

            if (!is_array($columns)) {
                throw new InvalidArgumentException('ستون‌های جدول در manifest نامعتبر است');
            }

            foreach ($columns as $column) {
                if (!is_string($column) || preg_match('/^[A-Za-z0-9_$]+$/', $column) !== 1) {
                    throw new InvalidArgumentException('نام ستون در manifest نامعتبر است');
                }
            }

            if (!is_string($sha) || preg_match('/^[a-f0-9]{64}$/', $sha) !== 1) {
                throw new InvalidArgumentException('هش فایل جدول در manifest نامعتبر است');
            }

            if (!is_bool($restorable)) {
                throw new InvalidArgumentException('وضعیت restorable جدول در manifest نامعتبر است');
            }

            $tables[$table] = [
                'order' => $order,
                'table' => $table,
                'file' => $file,
                'row_count' => $rowCount,
                'columns' => array_values($columns),
                'sha256' => $sha,
                'restorable' => $restorable,
            ];
        }

        return ['manifest' => $data, 'tables' => $tables];
    }

    public static function normalizeMode(mixed $mode): string
    {
        if ($mode === null || $mode === '') {
            return 'strict';
        }

        if (!is_string($mode) || !in_array($mode, self::MODES, true)) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'mode' => 'حالت بازگردانی باید strict، allow_modified یا allow_partial_tables باشد',
            ]);
        }

        return $mode;
    }

    // ------------------------------------------------------------------
    // Storage paths
    // ------------------------------------------------------------------

    public static function storageRoot(): string
    {
        return BASE_PATH . '/storage/backups';
    }

    private static function workDir(string $prefix = 'tmp'): string
    {
        $dir = self::storageRoot() . '/' . $prefix . '/' . bin2hex(random_bytes(8));
        self::ensureDir($dir);

        return $dir;
    }

    private static function ensureDir(string $dir): void
    {
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new RuntimeException('Cannot create private storage directory');
        }
    }

    public static function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        foreach (scandir($dir) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $dir . '/' . $item;

            if (is_dir($path) && !is_link($path)) {
                self::removeDirectory($path);
                continue;
            }

            @unlink($path);
        }

        @rmdir($dir);
    }

    // ------------------------------------------------------------------
    // Authentication and lock
    // ------------------------------------------------------------------

    private static function secret(): string
    {
        $secret = (string) Env::get('BACKUP_HMAC_SECRET', '');

        if (strlen($secret) < 32) {
            throw new RuntimeException('BACKUP_HMAC_SECRET is missing or too short');
        }

        return $secret;
    }

    private static function assertPasswordInput(mixed $password): string
    {
        if (!is_string($password) || trim($password) === '') {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'password' => 'رمز عبور ادمین الزامی است',
            ]);
        }

        return $password;
    }

    public static function checkRateLimit(PDO $pdo, int $adminId, string $ip, string $action): void
    {
        $statement = $pdo->prepare(
            'SELECT COUNT(*) FROM backup_auth_attempts
             WHERE succeeded = 0 AND action = :action
               AND attempted_at >= (NOW() - INTERVAL ' . self::AUTH_WINDOW_MINUTES . ' MINUTE)
               AND (admin_user_id = :admin_id OR ip_address = :ip)'
        );
        $statement->execute([
            'action' => $action,
            'admin_id' => $adminId,
            'ip' => substr($ip, 0, 45),
        ]);

        if ((int) $statement->fetchColumn() >= self::AUTH_MAX_FAILURES) {
            throw new HttpException(
                'تعداد تلاش‌های ناموفق بیش از حد مجاز است. لطفاً ۱۵ دقیقه دیگر مجدداً تلاش کنید.',
                429
            );
        }
    }

    private static function recordAuthAttempt(PDO $pdo, int $adminId, string $ip, string $action, bool $succeeded): void
    {
        $statement = $pdo->prepare(
            'INSERT INTO backup_auth_attempts (admin_user_id, ip_address, action, succeeded)
             VALUES (:admin_id, :ip, :action, :succeeded)'
        );
        $statement->execute([
            'admin_id' => $adminId,
            'ip' => substr($ip, 0, 45),
            'action' => $action,
            'succeeded' => $succeeded ? 1 : 0,
        ]);
    }

    /** Non-empty password + rate limit + password_verify + attempt record. */
    private static function authenticateAction(PDO $pdo, int $adminId, string $ip, string $action, mixed $password): string
    {
        $password = self::assertPasswordInput($password);
        self::checkRateLimit($pdo, $adminId, $ip, $action);

        $statement = $pdo->prepare("SELECT password FROM users WHERE user_id = :user_id AND role = 'admin'");
        $statement->execute(['user_id' => $adminId]);
        $hash = $statement->fetchColumn();
        $valid = is_string($hash) && $hash !== '' && password_verify($password, $hash);

        if (!$valid) {
            self::recordAuthAttempt($pdo, $adminId, $ip, $action, false);

            throw new HttpException('رمز عبور ادمین نادرست است', 401, [
                'password' => 'رمز عبور ادمین نادرست است',
            ]);
        }

        self::recordAuthAttempt($pdo, $adminId, $ip, $action, true);

        return $password;
    }

    public static function acquireLock(PDO $pdo): void
    {
        $statement = $pdo->prepare('SELECT GET_LOCK(:name, 0)');
        $statement->execute(['name' => self::LOCK_NAME]);
        $result = $statement->fetchColumn();

        if ((int) $result !== 1) {
            throw new HttpException('یک عملیات بکاپ‌گیری یا بازگردانی در حال اجرا است', 409);
        }
    }

    public static function releaseLock(PDO $pdo): void
    {
        try {
            $statement = $pdo->prepare('SELECT RELEASE_LOCK(:name)');
            $statement->execute(['name' => self::LOCK_NAME]);
            $statement->fetchColumn();
        } catch (Throwable) {
            // connection may already be gone; lock is released by MySQL on disconnect
        }
    }

    // ------------------------------------------------------------------
    // Dynamic discovery
    // ------------------------------------------------------------------

    private static function quoteIdent(string $name): string
    {
        if (preg_match('/^[A-Za-z0-9_$]+$/', $name) !== 1) {
            throw new RuntimeException('Invalid SQL identifier from schema');
        }

        return $name;
    }

    /**
     * @return array{tables: array<string, array<string, mixed>>, order: array<int, string>}
     */
    private static function discover(PDO $pdo): array
    {
        $schema = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();

        if ($schema === '') {
            throw new RuntimeException('No database selected');
        }

        $tableStatement = $pdo->prepare(
            "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = :schema AND TABLE_TYPE = 'BASE TABLE'
             ORDER BY TABLE_NAME"
        );
        $tableStatement->execute(['schema' => $schema]);
        $tableNames = array_map('strval', $tableStatement->fetchAll(PDO::FETCH_COLUMN));

        $columnStatement = $pdo->prepare(
            'SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA,
                    COLUMN_KEY, CHARACTER_MAXIMUM_LENGTH, NUMERIC_PRECISION, NUMERIC_SCALE
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = :schema
             ORDER BY TABLE_NAME, ORDINAL_POSITION'
        );
        $columnStatement->execute(['schema' => $schema]);
        $columnsByTable = [];

        foreach ($columnStatement->fetchAll() as $row) {
            $columnsByTable[(string) $row['TABLE_NAME']][] = self::normalizeColumn($row);
        }

        $indexStatement = $pdo->prepare(
            'SELECT TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX, COLUMN_NAME
             FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = :schema AND NON_UNIQUE = 0 AND COLUMN_NAME IS NOT NULL
             ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX'
        );
        $indexStatement->execute(['schema' => $schema]);
        $primaryByTable = [];
        $uniquesByTable = [];

        foreach ($indexStatement->fetchAll() as $row) {
            $table = (string) $row['TABLE_NAME'];
            $index = (string) $row['INDEX_NAME'];
            $column = (string) $row['COLUMN_NAME'];

            if ($index === 'PRIMARY') {
                $primaryByTable[$table][] = $column;
            } else {
                $uniquesByTable[$table][$index][] = $column;
            }
        }

        $fkStatement = $pdo->prepare(
            'SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME,
                    CONSTRAINT_NAME, ORDINAL_POSITION
             FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = :schema AND REFERENCED_TABLE_NAME IS NOT NULL
             ORDER BY TABLE_NAME, CONSTRAINT_NAME, ORDINAL_POSITION'
        );
        $fkStatement->execute(['schema' => $schema]);
        $fksByTable = [];
        $parentsByChild = [];
        $tableSet = array_flip($tableNames);

        foreach ($fkStatement->fetchAll() as $row) {
            $child = (string) $row['TABLE_NAME'];
            $parent = (string) $row['REFERENCED_TABLE_NAME'];

            $fksByTable[$child][] = [
                'constraint' => (string) $row['CONSTRAINT_NAME'],
                'column' => (string) $row['COLUMN_NAME'],
                'ref_table' => $parent,
                'ref_column' => (string) $row['REFERENCED_COLUMN_NAME'],
            ];

            if (isset($tableSet[$parent])) {
                $parentsByChild[$child][] = $parent;
            }
        }

        $tables = [];

        foreach ($tableNames as $table) {
            $columns = $columnsByTable[$table] ?? [];
            $map = [];

            foreach ($columns as $column) {
                $map[$column['name']] = $column;
            }

            $tables[$table] = [
                'name' => $table,
                'columns' => $columns,
                'column_map' => $map,
                'primary' => $primaryByTable[$table] ?? [],
                'uniques' => $uniquesByTable[$table] ?? [],
                'fks' => $fksByTable[$table] ?? [],
            ];
        }

        return [
            'tables' => $tables,
            'order' => self::sortTables($tableNames, $parentsByChild),
        ];
    }

    private static function normalizeColumn(array $row): array
    {
        $dataType = strtolower((string) $row['DATA_TYPE']);
        $columnType = strtolower((string) $row['COLUMN_TYPE']);
        $extra = strtolower((string) $row['EXTRA']);
        $nullable = strtoupper((string) $row['IS_NULLABLE']) === 'YES';
        $default = $row['COLUMN_DEFAULT'] ?? null;
        $autoIncrement = str_contains($extra, 'auto_increment');
        $generated = str_contains($extra, 'generated');

        return [
            'name' => (string) $row['COLUMN_NAME'],
            'data_type' => $dataType,
            'column_type' => $columnType,
            'is_nullable' => $nullable ? 'YES' : 'NO',
            'nullable' => $nullable,
            'has_default' => $default !== null || $autoIncrement || $generated,
            'auto_increment' => $autoIncrement,
            'generated' => $generated,
            'default' => $default,
            'extra' => (string) $row['EXTRA'],
            'column_key' => (string) ($row['COLUMN_KEY'] ?? ''),
            'character_maximum_length' => $row['CHARACTER_MAXIMUM_LENGTH'] === null
                ? null
                : (int) $row['CHARACTER_MAXIMUM_LENGTH'],
            'numeric_precision' => $row['NUMERIC_PRECISION'] === null ? null : (int) $row['NUMERIC_PRECISION'],
            'numeric_scale' => $row['NUMERIC_SCALE'] === null ? null : (int) $row['NUMERIC_SCALE'],
            'enum_values' => self::enumValues($columnType, $dataType),
        ];
    }

    /** @return array<int, string> */
    private static function enumValues(string $columnType, string $dataType): array
    {
        if (!in_array($dataType, ['enum', 'set'], true)) {
            return [];
        }

        if (preg_match('/^(?:enum|set)\((.*)\)$/s', $columnType, $matches) !== 1) {
            return [];
        }

        $body = $matches[1];
        $length = strlen($body);
        $values = [];
        $i = 0;

        while ($i < $length) {
            if ($body[$i] !== "'") {
                $i++;
                continue;
            }

            $i++;
            $value = '';

            while ($i < $length) {
                $char = $body[$i];

                if ($char === "'") {
                    if ($i + 1 < $length && $body[$i + 1] === "'") {
                        $value .= "'";
                        $i += 2;
                        continue;
                    }

                    $i++;
                    break;
                }

                if ($char === '\\' && $i + 1 < $length) {
                    $value .= $body[$i + 1];
                    $i += 2;
                    continue;
                }

                $value .= $char;
                $i++;
            }

            $values[] = $value;
        }

        return $values;
    }

    // ------------------------------------------------------------------
    // Export
    // ------------------------------------------------------------------

    /**
     * Builds one backup ZIP (used for normal backups and safety snapshots).
     *
     * @return array<string, mixed>
     */
    private static function buildBackupZip(PDO $pdo, string $backupCode, int $adminId, string $workDir, string $filenamePrefix): array
    {
        $secret = self::secret();
        $discovery = self::discover($pdo);
        $now = new DateTimeImmutable('now', new DateTimeZone(date_default_timezone_get()));
        $exportedAt = $now->format('Y-m-d\TH:i:sP');
        $jalaliDate = JalaliDate::fromGregorian($now->format('Y-m-d')) ?? '';
        $exportedAtJalali = trim($jalaliDate . ' ' . $now->format('H:i'));
        $tablesDir = $workDir . '/tables';
        self::ensureDir($tablesDir);

        $manifestTables = [];
        $tablesSummary = [];
        $totalRows = 0;
        $order = 0;

        foreach ($discovery['order'] as $table) {
            $order++;
            $info = $discovery['tables'][$table];
            $fileName = sprintf('%02d_%s.xlsx', $order, $table);
            $xlsxPath = $tablesDir . '/' . $fileName;
            $rowCount = BackupXlsxWriter::write(
                $xlsxPath,
                $table,
                $info['columns'],
                self::tableRows($pdo, $table),
                $backupCode,
                $exportedAtJalali
            );
            $sha = hash_file('sha256', $xlsxPath);

            if ($sha === false) {
                throw new RuntimeException('Cannot hash table file');
            }

            $restorable = self::isRestorable($table);
            $manifestTables[] = [
                'order' => $order,
                'table' => $table,
                'file' => $fileName,
                'row_count' => $rowCount,
                'columns' => array_map(static fn (array $column): string => (string) $column['name'], $info['columns']),
                'sha256' => $sha,
                'restorable' => $restorable,
            ];
            $tablesSummary[] = [
                'table' => $table,
                'file' => $fileName,
                'rows' => $rowCount,
                'restorable' => $restorable,
            ];
            $totalRows += $rowCount;
        }

        $manifest = [
            'format' => self::FORMAT,
            'format_version' => self::FORMAT_VERSION,
            'backup_code' => $backupCode,
            'app_name' => self::APP_NAME,
            'db_engine' => 'mysql',
            'db_charset' => 'utf8mb4_unicode_ci',
            'exported_at' => $exportedAt,
            'exported_at_jalali' => $exportedAtJalali,
            'exported_by_user_id' => $adminId,
            'tables' => $manifestTables,
            'totals' => [
                'tables_count' => count($manifestTables),
                'total_rows' => $totalRows,
            ],
        ];
        $manifest['signature_hmac_sha256'] = self::manifestSignature($manifest, $secret);

        $manifestJson = json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($manifestJson === false) {
            throw new RuntimeException('Cannot encode manifest');
        }

        $fileName = $filenamePrefix . '-' . $backupCode . '-' . $now->format('Ymd-Hi') . '.zip';
        $zipPath = $workDir . '/' . $fileName;
        $zip = new ZipArchive();

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Cannot create backup zip');
        }

        $zip->addFromString('manifest.json', $manifestJson);

        foreach ($manifestTables as $entry) {
            $zip->addFile($tablesDir . '/' . $entry['file'], $entry['file']);
        }

        if (!$zip->close()) {
            throw new RuntimeException('Cannot finalize backup zip');
        }

        foreach (glob($tablesDir . '/*') ?: [] as $file) {
            @unlink($file);
        }

        @rmdir($tablesDir);

        return [
            'path' => $zipPath,
            'filename' => $fileName,
            'tables_count' => count($manifestTables),
            'total_rows' => $totalRows,
            'tables_summary' => $tablesSummary,
            'manifest_hash' => hash('sha256', $manifestJson),
        ];
    }

    /** @return \Generator<int, array<int, ?string>> */
    private static function tableRows(PDO $pdo, string $table): \Generator
    {
        $statement = $pdo->query('SELECT * FROM `' . self::quoteIdent($table) . '`');

        while (($row = $statement->fetch(PDO::FETCH_NUM)) !== false) {
            $values = [];

            foreach ($row as $value) {
                $values[] = self::stringify($value);
            }

            yield $values;
        }

        $statement->closeCursor();
    }

    private static function stringify(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            return $value;
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            if (!is_finite($value)) {
                return (string) $value;
            }

            $text = rtrim(rtrim(sprintf('%.15F', $value), '0'), '.');

            return $text === '' || $text === '-0' ? '0' : $text;
        }

        return (string) $value;
    }

    /**
     * Creates a full backup ZIP for the admin. The caller must send and then
     * delete the returned file (work_dir).
     *
     * @return array<string, mixed>
     */
    public static function export(int $adminId, string $ip, mixed $password): array
    {
        $pdo = Database::connection();
        self::authenticateAction($pdo, $adminId, $ip, 'backup', $password);

        try {
            self::secret();
        } catch (RuntimeException) {
            throw new HttpException('امکان تهیه بکاپ وجود ندارد؛ تنظیمات امنیتی سرور کامل نیست', 500);
        }

        self::acquireLock($pdo);
        $workDir = null;
        $code = null;

        try {
            $code = Backup::generateCode('backup_logs', 'backup_code');
            $workDir = self::workDir('tmp');
            $built = self::buildBackupZip($pdo, $code, $adminId, $workDir, 'eim-backup');
            $size = filesize($built['path']) ?: 0;
            $log = Backup::insertLog([
                'backup_code' => $code,
                'type' => 'backup',
                'admin_user_id' => $adminId,
                'status' => 'success',
                'tables_count' => $built['tables_count'],
                'total_rows' => $built['total_rows'],
                'file_size' => $size,
                'file_name' => $built['filename'],
                'manifest_sha256' => $built['manifest_hash'],
                'error_summary' => null,
                'details_json' => self::encodeDetails([
                    'tables_summary' => $built['tables_summary'],
                    'warnings' => [],
                    'errors' => [],
                ]),
                'ip_address' => substr($ip, 0, 45),
            ]);

            return [
                'path' => $built['path'],
                'filename' => $built['filename'],
                'backup_code' => $log['backup_code'],
                'tables_count' => $built['tables_count'],
                'total_rows' => $built['total_rows'],
                'work_dir' => $workDir,
            ];
        } catch (Throwable $exception) {
            try {
                $code = $code ?? Backup::generateCode('backup_logs', 'backup_code');
                Backup::insertLog([
                    'backup_code' => $code,
                    'type' => 'backup',
                    'admin_user_id' => $adminId,
                    'status' => 'failed',
                    'tables_count' => 0,
                    'total_rows' => 0,
                    'file_size' => 0,
                    'file_name' => null,
                    'manifest_sha256' => null,
                    'error_summary' => self::safeSummary($exception),
                    'details_json' => self::encodeDetails(['tables_summary' => [], 'warnings' => [], 'errors' => []]),
                    'ip_address' => substr($ip, 0, 45),
                ]);
            } catch (Throwable) {
                // logging failure must not hide the original error
            }

            if ($workDir !== null) {
                self::removeDirectory($workDir);
            }

            if ($exception instanceof HttpException) {
                throw $exception;
            }

            throw new HttpException('تهیه بکاپ ناموفق بود', 500);
        } finally {
            self::releaseLock($pdo);
        }
    }

    private static function encodeDetails(array $details): string
    {
        return json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
    }

    private static function safeSummary(Throwable $exception): string
    {
        $message = $exception instanceof HttpException
            ? $exception->getMessage()
            : $exception->getMessage();

        return mb_substr($message === '' ? 'خطای نامشخص' : $message, 0, 500, 'UTF-8');
    }

    // ------------------------------------------------------------------
    // Restore: upload + analysis
    // ------------------------------------------------------------------

    /** @return array{tmp_name: string, original_name: string, size: int} */
    private static function validateUploadedZip(?array $file): array
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($file === null || $error === UPLOAD_ERR_NO_FILE) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'file' => 'فایل بکاپ (ZIP) الزامی است',
            ]);
        }

        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new HttpException('حجم فایل بکاپ بیشتر از حد مجاز است', 413, [
                'file' => 'حجم فایل ZIP نباید بیشتر از ۵۰ مگابایت باشد',
            ]);
        }

        if ($error !== UPLOAD_ERR_OK) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'file' => 'آپلود فایل بکاپ با خطا مواجه شد',
            ]);
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');

        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'file' => 'فایل ارسال‌شده معتبر نیست',
            ]);
        }

        $size = filesize($tmpName);

        if ($size === false) {
            throw new RuntimeException('Cannot read uploaded file size');
        }

        if ($size > self::MAX_ZIP_SIZE) {
            throw new HttpException('حجم فایل بکاپ بیشتر از حد مجاز است', 413, [
                'file' => 'حجم فایل ZIP نباید بیشتر از ۵۰ مگابایت باشد',
            ]);
        }

        if ($size === 0) {
            throw new HttpException('ساختار فایل ZIP خراب است', 400, ['file' => 'فایل ZIP خالی است']);
        }

        $handle = fopen($tmpName, 'rb');
        $magic = $handle === false ? '' : (string) fread($handle, 4);

        if ($handle !== false) {
            fclose($handle);
        }

        if ($magic !== "PK\x03\x04") {
            throw new HttpException('فرمت فایل بکاپ مجاز نیست', 415, [
                'file' => 'فقط فایل ZIP معتبر مجاز است',
            ]);
        }

        return [
            'tmp_name' => $tmpName,
            'original_name' => self::safeFileName((string) ($file['name'] ?? 'backup.zip')),
            'size' => (int) $size,
        ];
    }

    private static function safeFileName(string $name): string
    {
        $name = str_replace('\\', '/', $name);
        $parts = explode('/', $name);
        $name = (string) end($parts);
        $name = preg_replace('/[\x00-\x1F\x7F"<>|:*?\/\\\\]+/u', '_', $name) ?? '';
        $name = trim($name, " .\t\n\r\0\x0B");

        if ($name === '') {
            $name = 'backup.zip';
        }

        return mb_substr($name, 0, 255, 'UTF-8');
    }

    private static function addIssue(array &$plan, ?string $table, ?string $file, ?int $row, ?string $column, ?string $value, string $reason): void
    {
        if (count($plan['issues']) >= self::MAX_ISSUES) {
            return;
        }

        $plan['issues'][] = [
            'table' => $table,
            'file' => $file,
            'row' => $row,
            'column' => $column,
            'value' => $value === null ? null : mb_substr($value, 0, 200, 'UTF-8'),
            'reason' => $reason,
        ];
    }

    private static function issueReason(HttpException $exception): string
    {
        $errors = $exception->getErrors();

        return isset($errors['reason']) && is_string($errors['reason'])
            ? $errors['reason']
            : $exception->getMessage();
    }

    private static function extractEntry(ZipArchive $zip, string $entry, string $dest, int $expectedSize): void
    {
        $stream = $zip->getStream($entry);

        if ($stream === false) {
            throw new HttpException('ساختار فایل ZIP خراب است', 400, ['file' => 'خواندن فایل ZIP ممکن نشد']);
        }

        $out = fopen($dest, 'wb');

        if ($out === false) {
            fclose($stream);
            throw new RuntimeException('Cannot write extracted file');
        }

        $total = 0;

        try {
            while (!feof($stream)) {
                $chunk = fread($stream, 65536);

                if ($chunk === false) {
                    break;
                }

                $total += strlen($chunk);

                if ($total > $expectedSize) {
                    throw new HttpException('حجم بازشده فایل بکاپ بیش از حد مجاز است', 413, [
                        'file' => 'حجم استخراج‌شده مجاز نیست',
                    ]);
                }

                if (fwrite($out, $chunk) === false) {
                    throw new RuntimeException('Cannot write extracted file');
                }
            }
        } finally {
            fclose($out);
            fclose($stream);
        }
    }

    /**
     * Full read-only analysis of a backup ZIP (no database change).
     *
     * @return array<string, mixed>
     */
    private static function analyze(PDO $pdo, string $zipPath, string $mode, string $workDir): array
    {
        $plan = [
            'manifest' => null,
            'manifest_tables' => [],
            'source_backup_code' => null,
            'exported_at_jalali' => null,
            'signature_valid' => false,
            'tables_found' => 0,
            'tables' => [],
            'empty_tables' => [],
            'skipped_system_tables' => [],
            'unknown_tables' => [],
            'missing_tables' => [],
            'total_rows_to_restore' => 0,
            'warnings' => [],
            'issues' => [],
        ];

        $entries = self::inspectZip($zipPath);
        $zip = new ZipArchive();

        if ($zip->open($zipPath) !== true) {
            throw new HttpException('ساختار فایل ZIP خراب است', 400, ['file' => 'فایل ZIP قابل خواندن نیست']);
        }

        try {
            $manifestJson = $zip->getFromName('manifest.json');

            if (!is_string($manifestJson) || $manifestJson === '') {
                self::addIssue($plan, null, 'manifest.json', null, null, null, 'فایل manifest.json خوانا نیست');
                return $plan;
            }

            if (strlen($manifestJson) > 5242880) {
                self::addIssue($plan, null, 'manifest.json', null, null, null, 'حجم manifest.json بیش از حد مجاز است');
                return $plan;
            }

            try {
                $parsed = self::parseManifest($manifestJson);
            } catch (InvalidArgumentException $exception) {
                self::addIssue($plan, null, 'manifest.json', null, null, null, $exception->getMessage());
                return $plan;
            }

            $manifest = $parsed['manifest'];
            $manifestTables = $parsed['tables'];
            $plan['manifest'] = [
                'backup_code' => (string) $manifest['backup_code'],
                'exported_at_jalali' => is_string($manifest['exported_at_jalali'] ?? null)
                    ? (string) $manifest['exported_at_jalali']
                    : null,
                'manifest_sha256' => hash('sha256', $manifestJson),
            ];
            $plan['manifest_tables'] = array_values($manifestTables);
            $plan['source_backup_code'] = (string) $manifest['backup_code'];
            $plan['exported_at_jalali'] = $plan['manifest']['exported_at_jalali'];
            $plan['tables_found'] = count($manifestTables);

            $secret = self::secret();
            $signatureValid = hash_equals(
                self::manifestSignature($manifest, $secret),
                (string) $manifest['signature_hmac_sha256']
            );
            $plan['signature_valid'] = $signatureValid;
            $lenientModified = $mode === 'allow_modified';
            $allowMissing = $mode === 'allow_partial_tables';

            if (!$signatureValid) {
                if ($lenientModified) {
                    $plan['warnings'][] = 'امضای HMAC فایل بکاپ معتبر نیست؛ حالت allow_modified فعال است';
                } else {
                    self::addIssue($plan, null, 'manifest.json', null, 'signature_hmac_sha256', null, 'امضای HMAC فایل بکاپ معتبر نیست');
                }
            }

            $extractDir = $workDir . '/extracted';
            self::ensureDir($extractDir);
            $zipFiles = [];

            foreach ($entries as $name => $info) {
                if ($name !== 'manifest.json') {
                    $zipFiles[$name] = true;
                }
            }

            $manifestFiles = [];

            foreach ($manifestTables as $entry) {
                $manifestFiles[$entry['file']] = $entry['table'];
            }

            foreach ($manifestTables as $table => $entry) {
                $file = $entry['file'];

                if (!isset($zipFiles[$file])) {
                    $plan['missing_tables'][] = $table;

                    if ($allowMissing) {
                        if (self::isRestorable($table)) {
                            $plan['warnings'][] = 'فایل جدول ' . $table . ' در ZIP نیست؛ این جدول دست‌نخورده می‌ماند';
                        }
                    } else {
                        self::addIssue($plan, $table, $file, null, null, null, 'فایل جدول در ZIP وجود ندارد');
                    }

                    continue;
                }

                $dest = $extractDir . '/' . $file;
                self::extractEntry($zip, $file, $dest, (int) $entries[$file]['size']);
                $sha = hash_file('sha256', $dest);

                if ($sha === false) {
                    throw new RuntimeException('Cannot hash extracted file');
                }

                if (!hash_equals((string) $entry['sha256'], $sha)) {
                    if ($lenientModified) {
                        $plan['warnings'][] = 'هش SHA-256 فایل ' . $file . ' مطابق Manifest نیست (حالت allow_modified)';
                    } else {
                        self::addIssue($plan, $table, $file, null, null, null, 'هش SHA-256 فایل با Manifest مطابقت ندارد');
                    }
                }
            }

            foreach ($zipFiles as $name => $_) {
                if (!isset($manifestFiles[$name])) {
                    if ($lenientModified) {
                        $plan['warnings'][] = 'فایل ناشناخته ' . $name . ' در ZIP نادیده گرفته شد';
                    } else {
                        self::addIssue($plan, null, $name, null, null, null, 'فایل ناشناخته در ZIP وجود دارد');
                    }
                }
            }

            $discovery = self::discover($pdo);
            $dbTables = $discovery['tables'];

            $candidates = [];

            foreach ($manifestTables as $table => $entry) {
                if (!self::isRestorable($table)) {
                    $plan['skipped_system_tables'][] = $table;
                    continue;
                }

                if (!isset($dbTables[$table])) {
                    $plan['unknown_tables'][] = $table;
                    $plan['warnings'][] = 'جدول ناشناخته ' . $table . ' نادیده گرفته شد';
                    continue;
                }

                if (!is_file($extractDir . '/' . $entry['file'])) {
                    continue;
                }

                $candidates[$table] = $entry;
            }

            $fkList = [];

            foreach ($dbTables as $table => $info) {
                foreach ($info['fks'] as $fk) {
                    if (!isset($dbTables[$fk['ref_table']])) {
                        continue;
                    }

                    $fkList[] = [
                        'child' => $table,
                        'child_column' => $fk['column'],
                        'parent' => $fk['ref_table'],
                        'parent_column' => $fk['ref_column'],
                    ];
                }
            }

            $trackedParents = [];

            foreach ($fkList as $fk) {
                if (isset($candidates[$fk['parent']])) {
                    $trackedParents[$fk['parent']][$fk['parent_column']] = true;
                }
            }

            $parentSets = [];
            $childFkValues = [];
            $usersHasAdmin = false;
            $usersFile = null;

            foreach ($candidates as $table => $entry) {
                if (count($plan['issues']) >= self::MAX_ISSUES) {
                    break;
                }

                $file = $entry['file'];
                $path = $extractDir . '/' . $file;

                try {
                    $fileColumns = BackupXlsxReader::columns($path);
                } catch (HttpException $exception) {
                    self::addIssue($plan, $table, $file, null, null, null, self::issueReason($exception));
                    continue;
                }

                $dbColumns = $dbTables[$table]['columns'];
                $dbMap = $dbTables[$table]['column_map'];
                $manifestColumns = $entry['columns'];
                $columnDiff = array_merge(
                    array_diff($fileColumns, $manifestColumns),
                    array_diff($manifestColumns, $fileColumns)
                );

                if ($columnDiff !== [] && !$lenientModified) {
                    self::addIssue($plan, $table, $file, null, null, null, 'ستون‌های فایل با Manifest مطابقت ندارد');
                }

                $insertColumns = [];

                foreach ($fileColumns as $column) {
                    if (!isset($dbMap[$column])) {
                        if ($lenientModified) {
                            $plan['warnings'][] = 'ستون اضافی ' . $column . ' در جدول ' . $table . ' نادیده گرفته شد';
                        } else {
                            self::addIssue($plan, $table, $file, null, $column, null, 'ستون در جدول دیتابیس وجود ندارد');
                        }

                        continue;
                    }

                    if ($dbMap[$column]['generated']) {
                        continue;
                    }

                    $insertColumns[] = $column;
                }

                $ordinal = [];

                foreach ($dbColumns as $index => $meta) {
                    $ordinal[$meta['name']] = $index;
                }

                usort($insertColumns, static fn (string $a, string $b): int => ($ordinal[$a] ?? 0) <=> ($ordinal[$b] ?? 0));

                foreach ($dbColumns as $meta) {
                    $name = (string) $meta['name'];

                    if ($meta['generated']) {
                        continue;
                    }

                    if (in_array($name, $fileColumns, true)) {
                        continue;
                    }

                    if ($meta['nullable'] || $meta['has_default'] || $meta['auto_increment']) {
                        $plan['warnings'][] = 'ستون ' . $name . ' در جدول ' . $table . ' در فایل نیست؛ مقدار پیش‌فرض استفاده می‌شود';
                        continue;
                    }

                    self::addIssue($plan, $table, $file, null, $name, null, 'ستون اجباری در فایل وجود ندارد');
                }

                $primaryColumns = $dbTables[$table]['primary'];
                $uniqueIndexes = $dbTables[$table]['uniques'];
                $seen = [];
                $tracked = $trackedParents[$table] ?? [];
                $parentsCollected = [];
                $rowCount = 0;

                try {
                    foreach (BackupXlsxReader::rows($path) as $row) {
                        $rowNumber = (int) $row['row'];
                        $values = $row['values'];
                        $rowCount++;

                        if (count($plan['issues']) >= self::MAX_ISSUES) {
                            break;
                        }

                        foreach ($insertColumns as $column) {
                            $meta = $dbMap[$column];
                            $raw = array_key_exists($column, $values) ? $values[$column] : null;
                            $reason = self::validateValue($meta, $raw);

                            if ($reason !== null) {
                                self::addIssue($plan, $table, $file, $rowNumber, $column, $raw, $reason);
                            }
                        }

                        if ($table === 'users' && ($values['role'] ?? null) === 'admin') {
                            $usersHasAdmin = true;
                        }

                        self::checkUnique($plan, $table, $file, $rowNumber, $values, $primaryColumns, $seen, 'PRIMARY');

                        foreach ($uniqueIndexes as $indexName => $columns) {
                            self::checkUnique($plan, $table, $file, $rowNumber, $values, $columns, $seen, (string) $indexName);
                        }

                        foreach ($tracked as $column => $_) {
                            $value = $values[$column] ?? null;

                            if ($value !== null) {
                                $parentsCollected[$column][$value] = true;
                            }
                        }

                        foreach ($fkList as $fkIndex => $fk) {
                            if ($fk['child'] !== $table) {
                                continue;
                            }

                            $value = $values[$fk['child_column']] ?? null;

                            if ($value !== null) {
                                $childFkValues[$fkIndex][$value] = true;
                            }
                        }
                    }
                } catch (HttpException $exception) {
                    self::addIssue($plan, $table, $file, null, null, null, self::issueReason($exception));
                }

                if ($rowCount !== (int) $entry['row_count']) {
                    if ($lenientModified) {
                        $plan['warnings'][] = 'تعداد ردیف‌های فایل ' . $file . ' با Manifest مطابقت ندارد (' . $rowCount . ' در برابر ' . (int) $entry['row_count'] . ')';
                    } else {
                        self::addIssue($plan, $table, $file, null, null, null, 'تعداد ردیف‌های فایل با Manifest مطابقت ندارد');
                    }
                }

                $plan['tables'][$table] = [
                    'table' => $table,
                    'file' => $file,
                    'path' => $path,
                    'insert_columns' => $insertColumns,
                    'rows' => $rowCount,
                ];

                if ($rowCount === 0) {
                    $plan['empty_tables'][] = $table;
                }

                $plan['total_rows_to_restore'] += $rowCount;
                $parentSets[$table] = $parentsCollected;

                if ($table === 'users') {
                    $usersFile = $file;
                }
            }

            // Admin presence rule
            if ($usersFile !== null) {
                if (!$usersHasAdmin) {
                    self::addIssue(
                        $plan,
                        'users',
                        $usersFile,
                        null,
                        'role',
                        null,
                        'حداقل یک کاربر با نقش admin باید در فایل کاربران وجود داشته باشد'
                    );
                }
            } elseif ($allowMissing && self::isRestorable('users') && self::tableExists($dbTables, 'users')) {
                $admins = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();

                if ($admins === 0) {
                    self::addIssue(
                        $plan,
                        'users',
                        null,
                        null,
                        'role',
                        null,
                        'حداقل یک کاربر با نقش admin باید در جدول کاربران وجود داشته باشد'
                    );
                }
            }

            // Foreign key checks
            foreach ($fkList as $fkIndex => $fk) {
                $parentRestored = isset($plan['tables'][$fk['parent']]);
                $childRestored = isset($plan['tables'][$fk['child']]);

                if (!$parentRestored && !$childRestored) {
                    continue;
                }

                $parentSet = [];
                $parentIsAvailable = true;

                if ($parentRestored) {
                    $parentSet = $parentSets[$fk['parent']][$fk['parent_column']] ?? [];
                } else {
                    try {
                        $parentSet = self::distinctColumnValues($pdo, $fk['parent'], $fk['parent_column']);
                    } catch (Throwable) {
                        $parentIsAvailable = false;
                    }
                }

                if (!$parentIsAvailable) {
                    continue;
                }

                $childSet = [];

                if ($childRestored) {
                    $childSet = $childFkValues[$fkIndex] ?? [];
                } else {
                    try {
                        $childSet = self::distinctColumnValues($pdo, $fk['child'], $fk['child_column']);
                    } catch (Throwable) {
                        $childSet = [];
                    }
                }

                $reported = 0;

                foreach ($childSet as $value => $_) {
                    $valueString = (string) $value;

                    if (isset($parentSet[$valueString])) {
                        continue;
                    }

                    self::addIssue(
                        $plan,
                        $fk['child'],
                        self::fileOfTable($plan, $fk['child']),
                        null,
                        $fk['child_column'],
                        $valueString,
                        'کلید خارجی در جدول ' . $fk['parent'] . ' (' . $fk['parent_column'] . ') وجود ندارد'
                    );
                    $reported++;

                    if ($reported >= 5 || count($plan['issues']) >= self::MAX_ISSUES) {
                        break;
                    }
                }
            }

            return $plan;
        } finally {
            $zip->close();
        }
    }

    private static function tableExists(array $dbTables, string $table): bool
    {
        return isset($dbTables[$table]);
    }

    private static function fileOfTable(array $plan, string $table): ?string
    {
        if (isset($plan['tables'][$table]['file'])) {
            return (string) $plan['tables'][$table]['file'];
        }

        foreach ($plan['manifest_tables'] as $entry) {
            if ((string) $entry['table'] === $table) {
                return (string) $entry['file'];
            }
        }

        return null;
    }

    private static function checkUnique(
        array &$plan,
        string $table,
        string $file,
        int $rowNumber,
        array $values,
        array $columns,
        array &$seen,
        string $indexName
    ): void {
        if ($columns === []) {
            return;
        }

        $parts = [];

        foreach ($columns as $column) {
            if (!array_key_exists($column, $values) || $values[$column] === null) {
                return;
            }

            $parts[] = (string) $values[$column];
        }

        $key = implode("\x1F", $parts);

        if (isset($seen[$indexName][$key])) {
            $label = $indexName === 'PRIMARY' ? 'کلید اصلی' : 'کلید یکتا (' . $indexName . ')';
            self::addIssue(
                $plan,
                $table,
                $file,
                $rowNumber,
                implode(',', $columns),
                implode(',', $parts),
                'مقدار ' . $label . ' تکراری است (ردیف ' . $seen[$indexName][$key] . ')'
            );

            return;
        }

        $seen[$indexName][$key] = $rowNumber;
    }

    /** @return array<string, bool> value => true */
    private static function distinctColumnValues(PDO $pdo, string $table, string $column): array
    {
        $quoted = self::quoteIdent($column);
        $statement = $pdo->query(
            'SELECT DISTINCT `' . $quoted . '` FROM `' . self::quoteIdent($table) . '` WHERE `' . $quoted . '` IS NOT NULL'
        );
        $set = [];

        while (($value = $statement->fetchColumn()) !== false) {
            $set[(string) $value] = true;
        }

        return $set;
    }

    // ------------------------------------------------------------------
    // Restore: validate (dry-run)
    // ------------------------------------------------------------------

    public static function validateRestore(int $adminId, string $ip, mixed $password, ?array $file, mixed $mode): array
    {
        $pdo = Database::connection();
        self::authenticateAction($pdo, $adminId, $ip, 'restore', $password);
        $modeValue = self::normalizeMode($mode);

        try {
            self::secret();
        } catch (RuntimeException) {
            throw new HttpException('امکان بررسی فایل بکاپ وجود ندارد؛ تنظیمات امنیتی سرور کامل نیست', 500);
        }

        $upload = self::validateUploadedZip($file);
        $workDir = self::workDir('tmp');

        try {
            $plan = self::analyze($pdo, $upload['tmp_name'], $modeValue, $workDir);

            if ($plan['issues'] !== []) {
                throw new HttpException('فایل بکاپ معتبر نیست', 422, [
                    'mode' => $modeValue,
                    'issues' => $plan['issues'],
                ]);
            }

            return [
                'source_backup_code' => $plan['source_backup_code'],
                'exported_at_jalali' => $plan['exported_at_jalali'],
                'mode' => $modeValue,
                'signature_valid' => $plan['signature_valid'],
                'tables_found' => $plan['tables_found'],
                'tables_to_restore' => count($plan['tables']),
                'empty_tables' => $plan['empty_tables'],
                'skipped_system_tables' => $plan['skipped_system_tables'],
                'total_rows_to_restore' => $plan['total_rows_to_restore'],
                'warnings' => $plan['warnings'],
                'errors' => [],
            ];
        } finally {
            self::removeDirectory($workDir);
        }
    }

    // ------------------------------------------------------------------
    // Restore: execution
    // ------------------------------------------------------------------

    /**
     * Restores the database from an uploaded backup ZIP.
     *
     * @return array<string, mixed>
     */
    public static function restore(int $adminId, string $ip, mixed $password, ?array $file, mixed $mode): array
    {
        $pdo = Database::connection();
        self::authenticateAction($pdo, $adminId, $ip, 'restore', $password);
        $modeValue = self::normalizeMode($mode);

        try {
            self::secret();
        } catch (RuntimeException) {
            throw new HttpException('امکان بازگردانی وجود ندارد؛ تنظیمات امنیتی سرور کامل نیست', 500);
        }

        self::acquireLock($pdo);
        $workDir = self::workDir('tmp');
        $snapshotPath = null;

        try {
            try {
                $upload = self::validateUploadedZip($file);
            } catch (HttpException $exception) {
                $status = $exception->getStatusCode();

                if (in_array($status, [400, 413, 415, 422], true)) {
                    $log = self::logRestoreFailure(
                        $adminId,
                        $ip,
                        null,
                        0,
                        null,
                        $exception->getMessage(),
                        [
                            'mode' => $modeValue,
                            'tables_summary' => [],
                            'warnings' => [],
                            'errors' => [[
                                'table' => null,
                                'file' => null,
                                'row' => null,
                                'column' => null,
                                'value' => null,
                                'reason' => $exception->getMessage(),
                            ]],
                        ]
                    );
                    $errors = $exception->getErrors();
                    $errors['backup_code'] = $log['backup_code'];

                    if (!isset($errors['mode'])) {
                        $errors['mode'] = $modeValue;
                    }

                    throw new HttpException($exception->getMessage(), $status, $errors);
                }

                throw $exception;
            }

            try {
                $plan = self::analyze($pdo, $upload['tmp_name'], $modeValue, $workDir);
            } catch (HttpException $exception) {
                $status = $exception->getStatusCode();

                if (in_array($status, [400, 413, 415, 422], true)) {
                    $log = self::logRestoreFailure(
                        $adminId,
                        $ip,
                        $upload,
                        0,
                        null,
                        $exception->getMessage(),
                        [
                            'mode' => $modeValue,
                            'tables_summary' => [],
                            'warnings' => [],
                            'errors' => [[
                                'table' => null,
                                'file' => $upload['original_name'],
                                'row' => null,
                                'column' => null,
                                'value' => null,
                                'reason' => $exception->getMessage(),
                            ]],
                        ]
                    );
                    $errors = $exception->getErrors();
                    $errors['backup_code'] = $log['backup_code'];

                    if (!isset($errors['mode'])) {
                        $errors['mode'] = $modeValue;
                    }

                    throw new HttpException($exception->getMessage(), $status, $errors);
                }

                throw $exception;
            }

            $summary = self::tablesSummary($plan);
            $detailsBase = [
                'mode' => $modeValue,
                'source_backup_code' => $plan['source_backup_code'],
                'tables_summary' => $summary,
                'warnings' => $plan['warnings'],
            ];

            if ($plan['issues'] !== []) {
                $log = self::logRestoreFailure(
                    $adminId,
                    $ip,
                    $upload,
                    $plan['tables_found'],
                    $plan['manifest']['manifest_sha256'] ?? null,
                    'بازگردانی انجام نشد؛ خطا در اعتبارسنجی فایل بکاپ',
                    $detailsBase + ['errors' => $plan['issues']]
                );

                throw new HttpException('بازگردانی انجام نشد و هیچ تغییری در دیتابیس اعمال نگردید', 422, [
                    'backup_code' => $log['backup_code'],
                    'mode' => $modeValue,
                    'issues' => $plan['issues'],
                ]);
            }

            // Pre-Restore Safety Snapshot in private storage
            $snapshotDir = self::storageRoot() . '/snapshots';
            self::ensureDir($snapshotDir);
            $snapshotCode = (string) random_int(100000, 999999);
            $snapshotWork = self::workDir('tmp');

            try {
                $snapshot = self::buildBackupZip($pdo, $snapshotCode, $adminId, $snapshotWork, 'snapshot');
                $snapshotPath = $snapshotDir . '/snapshot-' . $snapshotCode . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.zip';

                if (!rename($snapshot['path'], $snapshotPath)) {
                    throw new RuntimeException('Cannot store safety snapshot');
                }
            } finally {
                self::removeDirectory($snapshotWork);
            }

            try {
                $inserted = self::applyRestore($pdo, $plan);
            } catch (BackupApplyException $exception) {
                $recovered = false;

                if (!$exception->rollbackOk) {
                    $recovered = self::recoverFromSnapshot($pdo, $snapshotPath);
                }

                if (($exception->rollbackOk || $recovered) && $snapshotPath !== null) {
                    @unlink($snapshotPath);
                    $snapshotPath = null;
                }

                if ($exception->rollbackOk) {
                    $reason = 'خطای پایگاه داده در بازگردانی؛ همه تغییرات برگشت داده شد';
                } elseif ($recovered) {
                    $reason = 'خطای پایگاه داده در بازگردانی؛ داده‌ها از Safety Snapshot بازیابی شد';
                } else {
                    $reason = 'خطای پایگاه داده در بازگردانی و بازیابی خودکار از Safety Snapshot ناموفق بود';
                }

                $details = $detailsBase;
                $details['errors'] = [[
                    'table' => null,
                    'file' => $upload['original_name'],
                    'row' => null,
                    'column' => null,
                    'value' => null,
                    'reason' => $reason,
                ]];

                if ($snapshotPath !== null) {
                    $details['snapshot_file'] = basename($snapshotPath);
                }

                $log = self::logRestoreFailure(
                    $adminId,
                    $ip,
                    $upload,
                    $plan['tables_found'],
                    $plan['manifest']['manifest_sha256'] ?? null,
                    $reason,
                    $details
                );

                throw new HttpException('بازگردانی انجام نشد و هیچ تغییری در دیتابیس اعمال نگردید', 422, [
                    'backup_code' => $log['backup_code'],
                    'mode' => $modeValue,
                    'issues' => $details['errors'],
                ]);
            }

            $insertedCount = (int) $inserted;
            $tablesRestored = count($plan['tables']);
            $emptyCleared = count($plan['empty_tables']);

            $log = Backup::insertLog([
                'type' => 'restore',
                'admin_user_id' => $adminId,
                'status' => 'success',
                'tables_count' => $tablesRestored,
                'total_rows' => $insertedCount,
                'file_size' => $upload['size'],
                'file_name' => $upload['original_name'],
                'manifest_sha256' => $plan['manifest']['manifest_sha256'] ?? null,
                'error_summary' => null,
                'details_json' => self::encodeDetails($detailsBase + [
                    'errors' => [],
                    'empty_tables_cleared' => $emptyCleared,
                    'tables_restored' => $tablesRestored,
                    'total_rows_restored' => $insertedCount,
                ]),
                'ip_address' => substr($ip, 0, 45),
            ]);

            if ($snapshotPath !== null) {
                @unlink($snapshotPath);
                $snapshotPath = null;
            }

            return [
                'backup_code' => $log['backup_code'],
                'source_backup_code' => $plan['source_backup_code'],
                'type' => 'restore',
                'status' => 'success',
                'tables_restored' => $tablesRestored,
                'empty_tables_cleared' => $emptyCleared,
                'total_rows_restored' => $insertedCount,
                'warnings' => $plan['warnings'],
                'created_at' => Score::iso($log['created_at']),
                'created_at_jalali' => Backup::jalaliStamp($log['created_at']),
            ];
        } finally {
            self::releaseLock($pdo);
            self::removeDirectory($workDir);
        }
    }

    /** @return array<int, array<string, mixed>> */
    private static function tablesSummary(array $plan): array
    {
        $summary = [];

        foreach ($plan['manifest_tables'] as $entry) {
            $table = (string) $entry['table'];
            $summary[] = [
                'table' => $table,
                'file' => (string) $entry['file'],
                'rows' => isset($plan['tables'][$table]) ? (int) $plan['tables'][$table]['rows'] : (int) $entry['row_count'],
                'restorable' => self::isRestorable($table),
                'restored' => isset($plan['tables'][$table]),
            ];
        }

        return $summary;
    }

    private static function logRestoreFailure(
        int $adminId,
        string $ip,
        ?array $upload,
        int $tablesCount,
        ?string $manifestHash,
        string $summary,
        array $details
    ): array {
        return Backup::insertLog([
            'type' => 'restore',
            'admin_user_id' => $adminId,
            'status' => 'failed',
            'tables_count' => $tablesCount,
            'total_rows' => 0,
            'file_size' => $upload['size'] ?? 0,
            'file_name' => $upload['original_name'] ?? null,
            'manifest_sha256' => $manifestHash,
            'error_summary' => mb_substr($summary, 0, 1000, 'UTF-8'),
            'details_json' => self::encodeDetails($details),
            'ip_address' => substr($ip, 0, 45),
        ]);
    }

    /** Applies a validated restore plan inside one transaction. */
    private static function applyRestore(PDO $pdo, array $plan): int
    {
        if ($plan['tables'] === []) {
            return 0;
        }

        $discovery = self::discover($pdo);
        $restoreOrder = array_values(array_filter(
            $discovery['order'],
            static fn (string $table): bool => isset($plan['tables'][$table])
        ));

        $totalRows = 0;
        $fkDisabled = false;
        $pdo->beginTransaction();

        try {
            // DELETE in reverse FK order (children first). No TRUNCATE: it causes implicit commit.
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
            $fkDisabled = true;

            foreach (array_reverse($restoreOrder) as $table) {
                $pdo->exec('DELETE FROM `' . self::quoteIdent($table) . '`');
            }

            // INSERT in FK order (parents first).
            foreach ($restoreOrder as $table) {
                $definition = $plan['tables'][$table];
                $columns = $definition['insert_columns'];

                if ($columns === []) {
                    continue;
                }

                $quoted = implode('`,`', array_map([self::class, 'quoteIdent'], $columns));
                $sql = 'INSERT INTO `' . self::quoteIdent($table) . '` (`' . $quoted . '`) VALUES ('
                    . implode(',', array_fill(0, count($columns), '?')) . ')';
                $statement = $pdo->prepare($sql);

                foreach (BackupXlsxReader::rows($definition['path']) as $row) {
                    $params = [];

                    foreach ($columns as $column) {
                        $params[] = array_key_exists($column, $row['values']) ? $row['values'][$column] : null;
                    }

                    $statement->execute($params);
                    $totalRows++;
                }
            }

            $pdo->commit();

            return $totalRows;
        } catch (Throwable $exception) {
            $rollbackOk = true;

            if ($pdo->inTransaction()) {
                try {
                    $pdo->rollBack();
                } catch (Throwable) {
                    $rollbackOk = false;
                }

                if ($pdo->inTransaction()) {
                    $rollbackOk = false;
                }
            }

            throw new BackupApplyException($exception->getMessage(), $rollbackOk, $exception);
        } finally {
            if ($fkDisabled) {
                try {
                    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
                } catch (Throwable) {
                    // connection lost; value is session scoped
                }
            }
        }
    }

    /** Best effort recovery from the local Safety Snapshot after a failed rollback. */
    private static function recoverFromSnapshot(PDO $pdo, ?string $snapshotPath): bool
    {
        if ($snapshotPath === null || !is_file($snapshotPath)) {
            return false;
        }

        $workDir = self::workDir('tmp');

        try {
            $plan = self::analyze($pdo, $snapshotPath, 'strict', $workDir);

            if ($plan['issues'] !== []) {
                return false;
            }

            self::applyRestore($pdo, $plan);

            return true;
        } catch (Throwable) {
            return false;
        } finally {
            self::removeDirectory($workDir);
        }
    }
}

/** Internal exception that records whether the rollback succeeded. */
final class BackupApplyException extends RuntimeException
{
    public function __construct(string $message, public readonly bool $rollbackOk, ?Throwable $previous)
    {
        parent::__construct($message, 0, $previous);
    }
}
