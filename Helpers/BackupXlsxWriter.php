<?php

declare(strict_types=1);

namespace Helpers;

use RuntimeException;
use ZipArchive;

/**
 * Minimal, dependency-free OOXML (.xlsx) writer for database backups.
 *
 * Every .xlsx file has three sheets:
 *   data    : RTL readable sheet (row 1 Persian titles, row 2 technical column
 *             names, row 3+ values as inline strings, freeze pane A3, AutoFilter)
 *   _schema : hidden sheet with column metadata
 *   راهنما  : short Persian guide
 *
 * Values are always written as inline strings so leading zeros stay intact,
 * long numbers never turn into scientific notation and formulas are never
 * executed. NULL is written as a truly empty cell, an empty string as an
 * inline string with empty text.
 */
final class BackupXlsxWriter
{
    private const MAIN_NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    public const GUIDE_SHEET = 'راهنما';

    /** Persian titles for known columns. Unknown columns fall back to the column name. */
    private const COLUMN_TITLES = [
        'user_id' => 'شناسه کاربر',
        'username' => 'نام کاربری',
        'national_code' => 'کد ملی',
        'password' => 'رمز عبور (هش)',
        'fullname' => 'نام و نام خانوادگی',
        'phone' => 'شماره تماس',
        'address' => 'آدرس',
        'skill' => 'تخصص',
        'img_url' => 'آدرس تصویر',
        'role' => 'نقش',
        'created_at' => 'تاریخ ایجاد',
        'updated_at' => 'تاریخ به‌روزرسانی',
        'l_id' => 'شناسه مکان',
        'location' => 'نام مکان',
        'class_id' => 'شناسه دوره',
        'title' => 'عنوان',
        'class_num' => 'کد دوره',
        'sessions' => 'تعداد جلسات',
        's_date' => 'تاریخ شروع',
        'e_date' => 'تاریخ پایان',
        'c_id' => 'شناسه ثبت‌نام',
        't_id' => 'شناسه زمان',
        'day' => 'روز هفته',
        's_clock' => 'ساعت شروع',
        'e_clock' => 'ساعت پایان',
        'session_id' => 'شناسه جلسه',
        'session_num' => 'شماره جلسه',
        'status' => 'وضعیت',
        'date' => 'تاریخ',
        'info_id' => 'شناسه اطلاعات',
        'about' => 'درباره ما',
        'email' => 'ایمیل',
        'slide_id' => 'شناسه اسلاید',
        'description' => 'توضیحات',
        'content_id' => 'شناسه محتوا',
        'professor_id' => 'شناسه استاد',
        'name' => 'نام',
        'statistic_id' => 'شناسه آمار',
        'value' => 'مقدار',
        'oc_id' => 'شناسه کلاس آنلاین',
        'url' => 'لینک کلاس',
        's_time' => 'ساعت شروع',
        'e_time' => 'ساعت پایان',
        'note' => 'یادداشت',
        'create_at' => 'تاریخ ایجاد',
        'assessment_id' => 'شناسه ارزیابی',
        'max_score' => 'نمره کل',
        'average' => 'میانگین',
        'highest_score' => 'بالاترین نمره',
        'finalized_at' => 'زمان نهایی‌سازی',
        'score_id' => 'شناسه نمره',
        'score' => 'نمره',
        'protest' => 'اعتراض',
        'protested_at' => 'زمان اعتراض',
        'exam_id' => 'شناسه آزمون',
        'duration_minutes' => 'مدت آزمون (دقیقه)',
        'total_score' => 'نمره کل',
        'start_at' => 'زمان شروع',
        'end_at' => 'زمان پایان',
        'question_id' => 'شناسه سؤال',
        'question_text' => 'متن سؤال',
        'question_type' => 'نوع سؤال',
        'sort_order' => 'ترتیب',
        'option_id' => 'شناسه گزینه',
        'option_text' => 'متن گزینه',
        'is_correct' => 'پاسخ صحیح',
        'attempt_id' => 'شناسه تلاش',
        'attempt_no' => 'شماره تلاش',
        'is_latest' => 'آخرین تلاش',
        'started_at' => 'زمان شروع',
        'submitted_at' => 'زمان ارسال',
        'reopened_at' => 'زمان فعال‌سازی مجدد',
        'retake_allowed' => 'اجازه تلاش مجدد',
        'auto_score' => 'نمره خودکار',
        'final_score' => 'نمره نهایی',
        'answer_id' => 'شناسه پاسخ',
        'selected_option_id' => 'شناسه گزینه انتخابی',
        'earned_score' => 'نمره کسب‌شده',
        'assignment_id' => 'شناسه تکلیف',
        'due_at' => 'زمان مهلت',
        'closed_at' => 'زمان اتمام',
        'attachment_id' => 'شناسه پیوست',
        'file_url' => 'مسیر فایل',
        'file_name' => 'نام فایل',
        'mime_type' => 'نوع فایل',
        'file_size' => 'حجم فایل',
        'state_id' => 'شناسه وضعیت',
        'submission_id' => 'شناسه ارسال',
        'version_num' => 'شماره نسخه',
        'file_id' => 'شناسه فایل',
        'submission_id' => 'شناسه ارسال',
        'log_id' => 'شناسه گزارش',
        'backup_code' => 'کد بکاپ',
        'type' => 'نوع عملیات',
        'admin_user_id' => 'شناسه ادمین',
        'tables_count' => 'تعداد جداول',
        'total_rows' => 'تعداد ردیف‌ها',
        'manifest_sha256' => 'هش Manifest',
        'error_summary' => 'خلاصه خطا',
        'details_json' => 'جزئیات',
        'ip_address' => 'آدرس IP',
        'ticket_id' => 'شناسه تیکت',
        'ticket_code' => 'کد رهگیری',
        'subject' => 'عنوان تیکت',
        'institute_name' => 'نام آموزشگاه',
        'message' => 'متن پیام',
        'smtp_error' => 'خطای SMTP',
        'sent_at' => 'زمان ارسال',
        'id' => 'شناسه',
        'action' => 'عملیات',
        'succeeded' => 'موفق',
        'attempted_at' => 'زمان تلاش',
    ];

    public static function title(string $column): string
    {
        return self::COLUMN_TITLES[$column] ?? $column;
    }

    /** 0-based column index to Excel column letters (0 = A, 26 = AA). */
    public static function columnLetter(int $index): string
    {
        if ($index < 0) {
            throw new RuntimeException('Invalid column index');
        }

        $letters = '';
        $n = $index + 1;

        while ($n > 0) {
            $mod = ($n - 1) % 26;
            $letters = chr(65 + $mod) . $letters;
            $n = intdiv($n - 1, 26);
        }

        return $letters;
    }

    /**
     * Writes one xlsx file for one table. Returns the number of data rows.
     *
     * @param array<int, array<string, mixed>> $columns column metadata (name, data_type, ...)
     * @param iterable<int, array<int, mixed>> $rows numeric rows with values aligned to $columns
     */
    public static function write(
        string $xlsxPath,
        string $table,
        array $columns,
        iterable $rows,
        string $backupCode,
        string $exportedAtJalali
    ): int {
        $directory = dirname($xlsxPath);

        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Cannot create backup temp directory');
        }

        $token = bin2hex(random_bytes(6));
        $sheet1File = $directory . '/.sheet-' . $token . '.xml';
        $handle = fopen($sheet1File, 'wb');

        if ($handle === false) {
            throw new RuntimeException('Cannot open temporary worksheet file');
        }

        $rowCount = 0;

        try {
            self::put($handle, self::sheetStart(true, self::columnsXml($columns), 'A3', 2));
            self::put($handle, '<sheetData>');

            self::put($handle, '<row r="1" ht="26" customHeight="1">');
            foreach ($columns as $index => $column) {
                self::put($handle, self::cell(
                    self::columnLetter($index) . '1',
                    1,
                    self::title((string) $column['name'])
                ));
            }
            self::put($handle, '</row>');

            self::put($handle, '<row r="2" ht="22" customHeight="1">');
            foreach ($columns as $index => $column) {
                self::put($handle, self::cell(
                    self::columnLetter($index) . '2',
                    2,
                    (string) $column['name']
                ));
            }
            self::put($handle, '</row>');

            $rowNumber = 2;

            foreach ($rows as $row) {
                $rowNumber++;
                $rowCount++;
                $rowValues = array_values(is_array($row) ? $row : iterator_to_array($row));

                self::put($handle, '<row r="' . $rowNumber . '">');

                foreach ($columns as $index => $column) {
                    $value = $rowValues[$index] ?? null;
                    self::put($handle, self::cell(
                        self::columnLetter($index) . $rowNumber,
                        3,
                        $value === null ? null : (string) $value
                    ));
                }

                self::put($handle, '</row>');
            }

            self::put($handle, '</sheetData>');

            $lastColumn = self::columnLetter(max(0, count($columns) - 1));
            $lastRow = max(2, $rowNumber);
            self::put($handle, '<autoFilter ref="A2:' . $lastColumn . $lastRow . '"/>');
            self::put($handle, '</worksheet>');
        } finally {
            fclose($handle);
        }

        try {
            $zip = new ZipArchive();

            if ($zip->open($xlsxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Cannot create xlsx file');
            }

            $zip->addFromString('[Content_Types].xml', self::contentTypes());
            $zip->addFromString('_rels/.rels', self::rootRels());
            $zip->addFromString('xl/workbook.xml', self::workbook());
            $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRels());
            $zip->addFromString('xl/styles.xml', self::styles());
            $zip->addFile($sheet1File, 'xl/worksheets/sheet1.xml');
            $zip->addFromString('xl/worksheets/sheet2.xml', self::schemaSheet($columns));
            $zip->addFromString('xl/worksheets/sheet3.xml', self::guideSheet(
                $table,
                $backupCode,
                $exportedAtJalali,
                $rowCount
            ));

            if (!$zip->close()) {
                throw new RuntimeException('Cannot finalize xlsx file');
            }
        } finally {
            if (is_file($sheet1File)) {
                @unlink($sheet1File);
            }
        }

        return $rowCount;
    }

    // ------------------------------------------------------------------
    // XML parts
    // ------------------------------------------------------------------

    /** @param array<int, array<string, mixed>> $columns */
    private static function columnsXml(array $columns): string
    {
        if ($columns === []) {
            return '';
        }

        $xml = '<cols>';

        foreach ($columns as $index => $column) {
            $titleLength = mb_strlen(self::title((string) $column['name']), 'UTF-8');
            $nameLength = mb_strlen((string) $column['name'], 'UTF-8');
            $width = min(55, max(12, $titleLength + 4, $nameLength + 4));
            $col = $index + 1;
            $xml .= '<col min="' . $col . '" max="' . $col . '" width="' . $width . '" customWidth="1"/>';
        }

        return $xml . '</cols>';
    }

    private static function sheetStart(bool $rtl, string $colsXml, string $freezeCell, int $freezeRows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="' . self::MAIN_NS . '">'
            . '<sheetViews><sheetView workbookViewId="0"' . ($rtl ? ' rightToLeft="1"' : '') . '>';

        if ($freezeRows > 0) {
            $xml .= '<pane ySplit="' . $freezeRows . '" topLeftCell="' . $freezeCell . '" activePane="bottomLeft" state="frozen"/>'
                . '<selection pane="bottomLeft" activeCell="' . $freezeCell . '" sqref="' . $freezeCell . '"/>';
        }

        $xml .= '</sheetView></sheetViews><sheetFormatPr defaultRowHeight="16"/>';

        return $xml . $colsXml;
    }

    /** @param array<int, array<string, mixed>> $columns */
    private static function schemaSheet(array $columns): string
    {
        $headers = [
            'column_name',
            'data_type',
            'column_type',
            'is_nullable',
            'column_key',
            'extra',
            'character_maximum_length',
        ];

        $colsXml = '<cols>';
        foreach ($headers as $index => $header) {
            $col = $index + 1;
            $width = $header === 'column_type' ? 30 : 22;
            $colsXml .= '<col min="' . $col . '" max="' . $col . '" width="' . $width . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $xml = self::sheetStart(false, $colsXml, 'A2', 1) . '<sheetData><row r="1">';

        foreach ($headers as $index => $header) {
            $xml .= self::cell(self::columnLetter($index) . '1', 1, $header);
        }

        $xml .= '</row>';
        $rowNumber = 1;

        foreach ($columns as $column) {
            $rowNumber++;
            $values = [
                (string) $column['name'],
                (string) ($column['data_type'] ?? ''),
                (string) ($column['column_type'] ?? ''),
                (string) ($column['is_nullable'] ?? ''),
                (string) ($column['column_key'] ?? ''),
                (string) ($column['extra'] ?? ''),
                ($column['character_maximum_length'] ?? null) === null
                    ? null
                    : (string) $column['character_maximum_length'],
            ];

            $xml .= '<row r="' . $rowNumber . '">';

            foreach ($values as $index => $value) {
                $xml .= self::cell(self::columnLetter($index) . $rowNumber, 0, $value);
            }

            $xml .= '</row>';
        }

        return $xml . '</sheetData></worksheet>';
    }

    private static function guideSheet(string $table, string $backupCode, string $jalali, int $rowCount): string
    {
        $lines = [
            ['نام جدول', $table],
            ['کد بکاپ', $backupCode],
            ['تاریخ بکاپ (شمسی)', $jalali],
            ['تعداد ردیف‌ها', (string) $rowCount],
            ['هشدار', 'برای بازگردانی سالم، ردیف ۲ (نام فنی ستون‌ها) را تغییر ندهید.'],
            ['راهنما', 'سلول واقعاً خالی یعنی NULL و سلول متنی خالی یعنی رشته‌ی خالی است.'],
        ];

        $colsXml = '<cols><col min="1" max="1" width="24" customWidth="1"/>'
            . '<col min="2" max="2" width="80" customWidth="1"/></cols>';

        $xml = self::sheetStart(true, $colsXml, 'A2', 1) . '<sheetData>';
        $rowNumber = 0;

        foreach ($lines as $line) {
            $rowNumber++;
            $xml .= '<row r="' . $rowNumber . '">'
                . self::cell('A' . $rowNumber, 4, $line[0])
                . self::cell('B' . $rowNumber, 5, $line[1])
                . '</row>';
        }

        return $xml . '</sheetData></worksheet>';
    }

    private static function cell(string $ref, int $style, ?string $value): string
    {
        if ($value === null) {
            return '<c r="' . $ref . '" s="' . $style . '"/>';
        }

        return '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">'
            . self::escape($value) . '</t></is></c>';
    }

    private static function escape(string $value): string
    {
        $value = mb_scrub($value, 'UTF-8');
        $value = preg_replace(
            '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u',
            '',
            $value
        ) ?? '';

        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** @param resource $handle */
    private static function put($handle, string $chunk): void
    {
        if (fwrite($handle, $chunk) === false) {
            throw new RuntimeException('Cannot write temporary worksheet file');
        }
    }

    private static function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet3.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private static function rootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private static function workbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="' . self::MAIN_NS . '" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . '<sheet name="data" sheetId="1" r:id="rId1"/>'
            . '<sheet name="_schema" sheetId="2" state="hidden" r:id="rId2"/>'
            . '<sheet name="' . self::escape(self::GUIDE_SHEET) . '" sheetId="3" r:id="rId3"/>'
            . '</sheets></workbook>';
    }

    private static function workbookRels(): string
    {
        $base = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="' . $base . 'worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="' . $base . 'worksheet" Target="worksheets/sheet2.xml"/>'
            . '<Relationship Id="rId3" Type="' . $base . 'worksheet" Target="worksheets/sheet3.xml"/>'
            . '<Relationship Id="rId4" Type="' . $base . 'styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private static function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="' . self::MAIN_NS . '">'
            . '<fonts count="4">'
            . '<font><sz val="11"/><name val="Tahoma"/><family val="2"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Tahoma"/><family val="2"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FF4C0911"/><name val="Consolas"/><family val="3"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FF333333"/><name val="Tahoma"/><family val="2"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFCC1120"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFFF1F2"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFFEDBDF"/></left><right style="thin"><color rgb="FFFEDBDF"/></right>'
            . '<top style="thin"><color rgb="FFFEDBDF"/></top><bottom style="thin"><color rgb="FFFEDBDF"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="6">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">'
            . '<alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">'
            . '<alignment horizontal="left" vertical="center" readingOrder="1" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">'
            . '<alignment vertical="top" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1">'
            . '<alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1">'
            . '<alignment vertical="center" wrapText="1"/></xf>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }
}
