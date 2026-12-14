<?php

declare(strict_types=1);

namespace Helpers;

use Core\HttpException;
use SimpleXMLElement;
use Stringable;
use ZipArchive;

final class ExcelReader
{
    public const MAX_ROWS = 500;

    private const MAX_SIZE = 2 * 1024 * 1024;

    private const HEADER_ALIASES = [
        'fullname' => ['نامونامخانوادگی', 'نامکامل', 'نام', 'fullname', 'name', 'firstname'],
        'last_name' => ['نامخانوادگی', 'فامیلی', 'lastname', 'surname'],
        'national_code' => ['کدملی', 'شمارهملی', 'کدملی۱۰رقمی', 'کدملی10رقمی', 'nationalcode', 'nationalid', 'codemelli'],
        'phone' => ['شمارهتماس', 'شمارهموبایل', 'موبایل', 'شمارههمراه', 'تلفن', 'تلفنهمراه', 'phone', 'phonenumber', 'mobile', 'mobilenumber'],
        'address' => ['آدرس', 'نشانی', 'address'],
        'skill' => ['تخصص', 'مهارت', 'رشته', 'skill', 'specialty'],
    ];

    public static function read(?array $file, array $spec): array
    {
        [$path, $extension] = self::validateUpload($file);

        $data = $extension === 'xlsx'
            ? self::readFirstSheetRows($path)
            : self::readDelimitedRows($path, $extension === 'tsv' ? "\t" : null);

        $headerRowIndex = self::findHeaderRowIndex($data);
        if ($headerRowIndex === null) {
            throw self::invalid('فایل اکسل خالی است');
        }

        $columnMap = self::resolveColumns($data[$headerRowIndex], $spec);

        $rows = [];

        foreach ($data as $index => $cells) {
            if ($index <= $headerRowIndex) {
                continue;
            }

            $values = [];

            foreach ($spec['columns'] as $column) {
                $key = $column['key'];

                if ($key === 'fullname' && isset($columnMap['last_name'])) {
                    $first = isset($columnMap['fullname']) ? self::cellToString($cells[$columnMap['fullname']] ?? null) : '';
                    $last = self::cellToString($cells[$columnMap['last_name']] ?? null);
                    $values['fullname'] = trim($first . ' ' . $last);
                    continue;
                }

                $position = $columnMap[$key] ?? null;
                $values[$key] = $position !== null ? self::cellToString($cells[$position] ?? null) : '';
            }

            if (implode('', $values) === '') {
                continue;
            }

            $rows[$index + 1] = $values;

            if (count($rows) > self::MAX_ROWS) {
                throw self::invalid('تعداد ردیف‌های فایل بیشتر از ' . self::MAX_ROWS . ' است');
            }
        }

        if ($rows === []) {
            throw self::invalid('فایل هیچ ردیف داده‌ای ندارد');
        }

        return $rows;
    }

    private static function readFirstSheetRows(string $path): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw self::invalid('افزونه Zip روی سرور فعال نیست');
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw self::invalid('فایل اکسل (xlsx) معتبر نیست');
        }

        try {
            $sharedStrings = self::parseSharedStrings($zip);
            $sheetPath = self::resolveFirstSheetPath($zip);
            $sheetXmlRaw = $zip->getFromName($sheetPath);

            if (!is_string($sheetXmlRaw) || $sheetXmlRaw === '') {
                throw self::invalid('خواندن برگه اول فایل اکسل ممکن نشد');
            }
        } finally {
            $zip->close();
        }

        $sheetXml = self::loadXml($sheetXmlRaw);
        if ($sheetXml === null || !isset($sheetXml->sheetData)) {
            throw self::invalid('خواندن فایل اکسل ممکن نشد؛ فایل خراب یا ناسازگار است');
        }

        $rows = [];
        $sequentialRow = 0;

        foreach ($sheetXml->sheetData->row as $rowNode) {
            $attrs = $rowNode->attributes();
            $rowNumber = isset($attrs['r']) ? (int) $attrs['r'] : ($sequentialRow + 1);
            $sequentialRow = $rowNumber;
            $rowIndex = max(0, $rowNumber - 1);

            $rowCells = [];
            $nextCol = 0;

            foreach ($rowNode->c as $cellNode) {
                $cellAttrs = $cellNode->attributes();
                $ref = isset($cellAttrs['r']) ? (string) $cellAttrs['r'] : '';
                $colIndex = $ref !== '' ? self::columnIndexFromRef($ref) : $nextCol;
                $nextCol = $colIndex + 1;

                if ($colIndex < 0 || $colIndex > 50) {
                    continue;
                }

                $rowCells[$colIndex] = self::extractCellValue($cellNode, (string) ($cellAttrs['t'] ?? ''), $sharedStrings);
            }

            if ($rowCells !== []) {
                ksort($rowCells);
                $rows[$rowIndex] = $rowCells;
            }
        }

        ksort($rows);

        return $rows;
    }

    private static function parseSharedStrings(ZipArchive $zip): array
    {
        $raw = $zip->getFromName('xl/sharedStrings.xml');
        if (!is_string($raw) || $raw === '') {
            return [];
        }

        $xml = self::loadXml($raw);
        if ($xml === null) {
            return [];
        }

        $strings = [];
        foreach ($xml->si as $si) {
            $strings[] = self::extractInlineText($si);
        }

        return $strings;
    }

    private static function resolveFirstSheetPath(ZipArchive $zip): string
    {
        $workbookRaw = $zip->getFromName('xl/workbook.xml');
        $relsRaw = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if (is_string($workbookRaw) && is_string($relsRaw)) {
            $workbook = self::loadXml($workbookRaw);
            $rels = self::loadXml($relsRaw);

            if ($workbook !== null && $rels !== null && isset($workbook->sheets->sheet[0])) {
                $rAttrs = $workbook->sheets->sheet[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $firstRid = isset($rAttrs['id']) ? (string) $rAttrs['id'] : '';

                foreach ($rels->Relationship as $rel) {
                    $relAttrs = $rel->attributes();
                    if ((string) ($relAttrs['Id'] ?? '') === $firstRid) {
                        $target = ltrim((string) ($relAttrs['Target'] ?? ''), '/');
                        if (!str_starts_with($target, 'xl/')) {
                            $target = 'xl/' . $target;
                        }
                        if ($zip->locateName($target) !== false) {
                            return $target;
                        }
                    }
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    private static function extractCellValue(SimpleXMLElement $cellNode, string $type, array $sharedStrings): string
    {
        if (isset($cellNode->f)) {
            return '=' . trim((string) $cellNode->f);
        }

        if ($type === 's') {
            $index = (int) ($cellNode->v ?? -1);
            return trim($sharedStrings[$index] ?? '');
        }

        if ($type === 'inlineStr') {
            return isset($cellNode->is) ? trim(self::extractInlineText($cellNode->is)) : '';
        }

        if ($type === 'b') {
            return ((string) ($cellNode->v ?? '') === '1') ? '1' : '0';
        }

        if ($type === 'e') {
            return '';
        }

        $raw = isset($cellNode->v) ? trim((string) $cellNode->v) : '';
        if ($raw !== '' && ($type === '' || $type === 'n') && preg_match('/^[+-]?\d+(?:\.\d+)?[eE][+-]?\d+$/', $raw) === 1) {
            $num = (float) $raw;
            if (is_finite($num) && abs($num) < 1.0E+15) {
                return sprintf('%.0f', $num);
            }
        }

        return $raw;
    }

    private static function extractInlineText(SimpleXMLElement $node): string
    {
        if (isset($node->t)) {
            return (string) $node->t;
        }

        $text = '';
        foreach ($node->r as $run) {
            if (isset($run->t)) {
                $text .= (string) $run->t;
            }
        }

        return $text;
    }

    private static function columnIndexFromRef(string $ref): int
    {
        if (preg_match('/^([A-Za-z]+)/', $ref, $matches) !== 1) {
            return 0;
        }

        $letters = strtoupper($matches[1]);
        $index = 0;
        $length = strlen($letters);

        for ($i = 0; $i < $length; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }

        return $index - 1;
    }

    private static function loadXml(string $raw): ?SimpleXMLElement
    {
        $prev = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($raw, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        return $xml instanceof SimpleXMLElement ? $xml : null;
    }

    private static function readDelimitedRows(string $path, ?string $forcedDelimiter): array
    {
        $raw = file_get_contents($path);
        if (!is_string($raw) || trim($raw) === '') {
            throw self::invalid('فایل خالی است');
        }

        if (str_starts_with($raw, "\xFF\xFE") && function_exists('mb_convert_encoding')) {
            $raw = mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16LE');
        } elseif (str_starts_with($raw, "\xFE\xFF") && function_exists('mb_convert_encoding')) {
            $raw = mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16BE');
        } else {
            if (str_starts_with($raw, "\xEF\xBB\xBF")) {
                $raw = substr($raw, 3);
            }
            if (!mb_check_encoding($raw, 'UTF-8') && function_exists('mb_convert_encoding')) {
                $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1256');
            }
        }

        $lines = preg_split("/\r\n|\n|\r/", $raw) ?: [];
        $delimiter = $forcedDelimiter;

        if ($delimiter === null) {
            $sampleLine = '';
            foreach ($lines as $candidate) {
                if (trim($candidate) !== '') {
                    $sampleLine = $candidate;
                    break;
                }
            }
            $counts = [
                ',' => substr_count($sampleLine, ','),
                ';' => substr_count($sampleLine, ';'),
                "\t" => substr_count($sampleLine, "\t"),
            ];
            arsort($counts);
            $top = array_key_first($counts);
            $delimiter = ($top !== null && $counts[$top] > 0) ? $top : ',';
        }

        $rows = [];
        foreach ($lines as $index => $line) {
            if (trim($line) === '') {
                continue;
            }
            $parsed = str_getcsv($line, $delimiter, '"', '');
            $rows[$index] = array_map(static fn (mixed $v): string => trim((string) $v), $parsed);
        }

        return $rows;
    }

    private static function validateUpload(?array $file): array
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($file === null || $error === UPLOAD_ERR_NO_FILE) {
            throw self::invalid('فایل اکسل ارسال نشده است (نام فیلد باید file باشد)');
        }

        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw self::invalid(self::sizeMessage());
        }

        if ($error !== UPLOAD_ERR_OK) {
            throw self::invalid('آپلود فایل با خطا مواجه شد');
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');

        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            throw self::invalid('فایل ارسال‌شده معتبر نیست');
        }

        if ((int) filesize($tmpName) > self::MAX_SIZE) {
            throw self::invalid(self::sizeMessage());
        }

        $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));

        if (!in_array($extension, ['xlsx', 'csv', 'tsv'], true)) {
            throw self::invalid('فقط فایل با پسوند xlsx، csv یا tsv مجاز است');
        }

        if ($extension === 'xlsx') {
            $handle = fopen($tmpName, 'rb');
            $signature = $handle === false ? '' : (string) fread($handle, 4);

            if ($handle !== false) {
                fclose($handle);
            }

            if ($signature !== "PK\x03\x04") {
                throw self::invalid('فایل اکسل (xlsx) معتبر نیست');
            }
        }

        return [$tmpName, $extension];
    }

    private static function findHeaderRowIndex(array $data): ?int
    {
        foreach ($data as $index => $cells) {
            if (!is_array($cells)) {
                continue;
            }
            foreach ($cells as $cell) {
                if (self::cellToString($cell) !== '') {
                    return (int) $index;
                }
            }
        }

        return null;
    }

    private static function resolveColumns(array $header, array $spec): array
    {
        $normalizedHeaders = [];
        foreach ($header as $position => $cell) {
            $normalizedHeaders[$position] = self::compactHeader(self::cellToString($cell));
        }

        $map = [];
        foreach ($spec['columns'] as $column) {
            $key = $column['key'];
            $aliases = self::HEADER_ALIASES[$key] ?? [self::compactHeader($column['title'])];
            foreach ($normalizedHeaders as $position => $actual) {
                if ($actual !== '' && in_array($actual, $aliases, true)) {
                    $map[$key] = (int) $position;
                    break;
                }
            }
        }

        if (!isset($map['fullname']) || $normalizedHeaders[$map['fullname']] === 'نام') {
            foreach ($normalizedHeaders as $position => $actual) {
                if ($actual !== '' && in_array($actual, self::HEADER_ALIASES['last_name'], true)) {
                    $map['last_name'] = (int) $position;
                    break;
                }
            }
        }

        $rules = $spec['rules'] ?? [];
        foreach ($spec['columns'] as $column) {
            $key = $column['key'];
            $isRequired = in_array('required', $rules[$key] ?? [], true);
            $hasFullname = $key === 'fullname' && (isset($map['fullname']) || isset($map['last_name']));
            if ($isRequired && !isset($map[$key]) && !$hasFullname) {
                throw self::invalid(
                    'عنوان ستون‌های فایل کامل نیست. ستون‌های الزامی: '
                    . implode('، ', array_column(
                        array_filter($spec['columns'], static fn (array $col): bool => in_array('required', $rules[$col['key']] ?? [], true)),
                        'title'
                    ))
                );
            }
        }

        return $map;
    }

    private static function compactHeader(string $value): string
    {
        $clean = str_replace(
            ["\u{FEFF}", '(اختیاری)', '*', ' ', "\u{200C}", '_', '-', 'ـ'],
            '',
            Normalizer::text(Normalizer::digits($value))
        );

        return function_exists('mb_strtolower') ? mb_strtolower($clean, 'UTF-8') : strtolower($clean);
    }

    private static function cellToString(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            return floor($value) === $value && abs($value) < 1.0E+15
                ? sprintf('%.0f', $value)
                : (string) $value;
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_string($value) || $value instanceof Stringable) {
            return trim((string) $value);
        }

        return '';
    }

    private static function sizeMessage(): string
    {
        return 'حجم فایل نباید بیشتر از ۲ مگابایت باشد';
    }

    private static function invalid(string $message): HttpException
    {
        return new HttpException('اطلاعات ارسالی نامعتبر است', 422, ['file' => $message]);
    }
}