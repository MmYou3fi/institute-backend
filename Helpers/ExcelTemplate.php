<?php

declare(strict_types=1);

namespace Helpers;

use Core\HttpException;
use RuntimeException;
use ZipArchive;

final class ExcelTemplate
{
    public static function build(array $spec): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new HttpException('افزونه Zip روی سرور فعال نیست', 500);
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'eim_tpl_');
        if ($tmpFile === false) {
            throw new HttpException('ایجاد فایل موقت ناموفق بود', 500);
        }

        try {
            $zip = new ZipArchive();
            if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new HttpException('ساخت فایل اکسل ناموفق بود', 500);
            }

            try {
                $entries = [
                    '[Content_Types].xml' => self::contentTypesXml(),
                    '_rels/.rels' => self::rootRelsXml(),
                    'xl/workbook.xml' => self::workbookXml((string) $spec['sheet']),
                    'xl/_rels/workbook.xml.rels' => self::workbookRelsXml(),
                    'xl/styles.xml' => self::stylesXml(),
                    'xl/worksheets/sheet1.xml' => self::dataSheetXml($spec['columns']),
                    'xl/worksheets/sheet2.xml' => self::guideSheetXml($spec['guide']),
                ];

                foreach ($entries as $name => $contents) {
                    if (!$zip->addFromString($name, $contents)) {
                        throw new RuntimeException('Could not write XLSX entry: ' . $name);
                    }
                }
            } finally {
                if (!$zip->close()) {
                    throw new RuntimeException('Could not finalize XLSX archive.');
                }
            }

            $content = file_get_contents($tmpFile);
            if (!is_string($content)) {
                throw new RuntimeException('Could not read the generated XLSX archive.');
            }

            return $content;
        } finally {
            if (is_file($tmpFile) && !unlink($tmpFile)) {
                throw new RuntimeException('Could not remove the temporary XLSX file.');
            }
        }
    }

    private static function xmlEsc(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_COMPAT, 'UTF-8');
    }

    private static function colLetter(int $index): string
    {
        $letter = '';
        $num = $index + 1;
        while ($num > 0) {
            $remainder = ($num - 1) % 26;
            $letter = chr(65 + $remainder) . $letter;
            $num = intdiv($num - 1, 26);
        }

        return $letter;
    }

    private static function dataSheetXml(array $columns): string
    {
        $colsXml = '<cols>';
        $headerCells = '';
        $exampleCells = '';

        foreach (array_values($columns) as $index => $column) {
            $columnNumber = $index + 1;
            $letter = self::colLetter($index);
            $width = (int) ($column['width'] ?? 20);
            $colsXml .= '<col min="' . $columnNumber . '" max="' . $columnNumber
                . '" width="' . $width . '" customWidth="1" style="1"/>';
            $headerCells .= '<c r="' . $letter . '1" t="inlineStr" s="2"><is><t>'
                . self::xmlEsc((string) $column['title']) . '</t></is></c>';
            $exampleCells .= '<c r="' . $letter . '2" t="inlineStr" s="1"><is><t>'
                . self::xmlEsc((string) ($column['example'] ?? '')) . '</t></is></c>';
        }
        $colsXml .= '</cols>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView rightToLeft="1" tabSelected="1" workbookViewId="0">'
            . '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
            . '</sheetView></sheetViews>'
            . $colsXml
            . '<sheetData><row r="1">' . $headerCells . '</row><row r="2">' . $exampleCells . '</row></sheetData>'
            . '</worksheet>';
    }

    private static function guideSheetXml(array $lines): string
    {
        $rows = '';
        foreach (array_values($lines) as $index => $line) {
            $row = $index + 1;
            $rows .= '<row r="' . $row . '"><c r="A' . $row . '" t="inlineStr"><is><t>'
                . self::xmlEsc((string) $line) . '</t></is></c></row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView rightToLeft="1" workbookViewId="0"/></sheetViews>'
            . '<cols><col min="1" max="1" width="100" customWidth="1"/></cols>'
            . '<sheetData>' . $rows . '</sheetData></worksheet>';
    }

    private static function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '</Types>';
    }

    private static function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private static function workbookXml(string $sheetName): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . self::xmlEsc($sheetName) . '" sheetId="1" r:id="rId1"/>'
            . '<sheet name="راهنما" sheetId="2" r:id="rId2"/></sheets></workbook>';
    }

    private static function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private static function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="49" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyNumberFormat="1"/>'
            . '</cellXfs></styleSheet>';
    }
}
