<?php

declare(strict_types=1);

namespace Helpers;

use Core\HttpException;
use DOMDocument;
use DOMElement;
use DOMXPath;
use XMLReader;
use ZipArchive;

/**
 * Safe, dependency-free reader for backup .xlsx files.
 *
 * Only the first sheet ("data") is read. Row 2 holds the technical column
 * names; data starts at row 3. XML is parsed with external entities disabled,
 * files containing DOCTYPE or ENTITY are rejected, and XML parts are written
 * to temporary files instead of being loaded into memory.
 */
final class BackupXlsxReader
{
    private const MAIN_NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const REL_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const PKG_REL_NS = 'http://schemas.openxmlformats.org/package/2006/relationships';

    private const MAX_WORKBOOK_BYTES = 2097152;
    private const MAX_SHEET_BYTES = 104857600;
    private const MAX_SHARED_STRINGS_BYTES = 67108864;

    /**
     * Technical column names from row 2 of the data sheet.
     *
     * @return array<int, string>
     */
    public static function columns(string $path): array
    {
        $columns = null;

        foreach (self::readRawRows($path) as [$rowNumber, $cells, $hasFormula]) {
            if ($rowNumber === 1) {
                continue;
            }

            if ($rowNumber === 2) {
                if ($hasFormula) {
                    throw self::invalid($path, 'سلول فرمول در فایل اکسل مجاز نیست');
                }

                $columns = self::columnMap($path, $cells);
                break;
            }

            throw self::invalid($path, 'ساختار شیت data نامعتبر است');
        }

        if ($columns === null || $columns === []) {
            throw self::invalid($path, 'ردیف نام فنی ستون‌ها در فایل اکسل یافت نشد');
        }

        return array_keys($columns);
    }

    /**
     * Data rows (row 3 and below) mapped by technical column names.
     * NULL cells return null; empty inline strings return "".
     *
     * @return iterable<int, array{row: int, values: array<string, ?string>}>
     */
    public static function rows(string $path): iterable
    {
        $map = null;

        foreach (self::readRawRows($path) as [$rowNumber, $cells, $hasFormula]) {
            if ($rowNumber === 1) {
                continue;
            }

            if ($rowNumber === 2) {
                if ($hasFormula) {
                    throw self::invalid($path, 'سلول فرمول در فایل اکسل مجاز نیست');
                }

                $map = self::columnMap($path, $cells);
                continue;
            }

            if ($map === null) {
                throw self::invalid($path, 'ردیف نام فنی ستون‌ها در فایل اکسل یافت نشد');
            }

            if ($hasFormula) {
                throw self::invalid($path, 'سلول فرمول در فایل اکسل مجاز نیست');
            }

            $values = [];
            $hasAny = false;

            foreach ($map as $name => $index) {
                $value = $cells[$index] ?? null;

                if ($value !== null) {
                    $hasAny = true;
                }

                $values[$name] = $value;
            }

            if (!$hasAny) {
                continue;
            }

            yield ['row' => $rowNumber, 'values' => $values];
        }

        if ($map === null) {
            throw self::invalid($path, 'ردیف نام فنی ستون‌ها در فایل اکسل یافت نشد');
        }
    }

    /**
     * Raw sheet rows. Yields [rowNumber, cellsByZeroBasedColumnIndex, hasFormula].
     *
     * @return \Generator<int, array{0: int, 1: array<int, ?string>, 2: bool}>
     */
    private static function readRawRows(string $path): \Generator
    {
        $zip = self::openZip($path);
        $tmpDir = self::tempDir();

        try {
            $sheetEntry = self::sheetEntry($zip, $path, $tmpDir);
            $sheetFile = self::extractXml($zip, $sheetEntry, $tmpDir, self::MAX_SHEET_BYTES, $path);
            $shared = self::sharedStrings($zip, $path, $tmpDir);

            $reader = new XMLReader();

            if (!$reader->open($sheetFile, null, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
                throw self::invalid($path, 'خواندن فایل اکسل ممکن نشد');
            }

            $lastRow = 0;

            try {
                while ($reader->read()) {
                    if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'row') {
                        continue;
                    }

                    $rowAttr = $reader->getAttribute('r');
                    $rowNumber = $rowAttr === null || $rowAttr === '' ? $lastRow + 1 : (int) $rowAttr;
                    $lastRow = $rowNumber;
                    $xml = $reader->readOuterXml();

                    if ($xml === '') {
                        continue;
                    }

                    [$cells, $hasFormula] = self::parseRowXml($xml, $shared, $path);

                    yield [$rowNumber, $cells, $hasFormula];
                }
            } finally {
                $reader->close();
            }
        } finally {
            $zip->close();
            self::removeDir($tmpDir);
        }
    }

    private static function openZip(string $path): ZipArchive
    {
        if (!is_file($path)) {
            throw self::invalid($path, 'فایل اکسل یافت نشد');
        }

        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            throw self::invalid($path, 'فایل اکسل (xlsx) معتبر نیست');
        }

        return $zip;
    }

    /** Returns the zip entry of the first sheet, which must be named "data". */
    private static function sheetEntry(ZipArchive $zip, string $path, string $tmpDir): string
    {
        $workbookFile = self::extractXml($zip, 'xl/workbook.xml', $tmpDir, self::MAX_WORKBOOK_BYTES, $path);
        $doc = self::loadXml($workbookFile, $path);
        $xpath = new DOMXPath($doc);
        $xpath->registerNamespace('m', self::MAIN_NS);
        $xpath->registerNamespace('r', self::REL_NS);
        $sheet = $xpath->query('/m:workbook/m:sheets/m:sheet')->item(0);

        if (!$sheet instanceof DOMElement) {
            throw self::invalid($path, 'فایل اکسل شیت data ندارد');
        }

        if ($sheet->getAttribute('name') !== 'data') {
            throw self::invalid($path, 'شیت data در فایل اکسل یافت نشد');
        }

        $relId = $sheet->getAttributeNS(self::REL_NS, 'id');

        if ($relId === '') {
            throw self::invalid($path, 'ساختار فایل اکسل نامعتبر است');
        }

        $relsFile = self::extractXml($zip, 'xl/_rels/workbook.xml.rels', $tmpDir, self::MAX_WORKBOOK_BYTES, $path);
        $relsDoc = self::loadXml($relsFile, $path);
        $relsXpath = new DOMXPath($relsDoc);
        $relsXpath->registerNamespace('p', self::PKG_REL_NS);
        $target = null;

        foreach ($relsXpath->query('/p:Relationships/p:Relationship') as $relationship) {
            if ($relationship instanceof DOMElement && $relationship->getAttribute('Id') === $relId) {
                $target = $relationship->getAttribute('Target');
                break;
            }
        }

        if ($target === null || $target === '' || str_contains($target, '..') || str_contains($target, '\\')) {
            throw self::invalid($path, 'ساختار فایل اکسل نامعتبر است');
        }

        $target = ltrim($target, '/');

        if (!str_starts_with($target, 'xl/')) {
            $target = 'xl/' . $target;
        }

        if ($zip->locateName($target) === false) {
            throw self::invalid($path, 'شیت data در فایل اکسل یافت نشد');
        }

        return $target;
    }

    /** @return array<int, string> */
    private static function sharedStrings(ZipArchive $zip, string $path, string $tmpDir): array
    {
        $entry = 'xl/sharedStrings.xml';

        if ($zip->locateName($entry) === false) {
            return [];
        }

        $file = self::extractXml($zip, $entry, $tmpDir, self::MAX_SHARED_STRINGS_BYTES, $path);
        $strings = [];
        $reader = new XMLReader();

        if (!$reader->open($file, null, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            throw self::invalid($path, 'خواندن sharedStrings فایل اکسل ممکن نشد');
        }

        try {
            while ($reader->read()) {
                if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'si') {
                    continue;
                }

                $xml = $reader->readOuterXml();

                if ($xml === '') {
                    $strings[] = '';
                    continue;
                }

                $prev = libxml_use_internal_errors(true);
                $doc = new DOMDocument();
                $ok = $doc->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
                libxml_clear_errors();
                libxml_use_internal_errors($prev);

                if (!$ok) {
                    throw self::invalid($path, 'ساختار sharedStrings فایل اکسل نامعتبر است');
                }

                $text = '';

                foreach ((new DOMXPath($doc))->query('//*[local-name()="t"]') as $node) {
                    $text .= $node->textContent;
                }

                $strings[] = $text;
            }
        } finally {
            $reader->close();
        }

        return $strings;
    }

    /**
     * Copies one XML entry of the xlsx to a temp file while scanning it for
     * DOCTYPE / ENTITY declarations.
     */
    private static function extractXml(ZipArchive $zip, string $entry, string $tmpDir, int $maxBytes, string $path): string
    {
        $index = $zip->locateName($entry);

        if ($index === false) {
            throw self::invalid($path, 'فایل اکسل ناقص است');
        }

        $stat = $zip->statIndex($index);

        if ($stat === false) {
            throw self::invalid($path, 'فایل اکسل ناقص است');
        }

        if ((int) $stat['size'] > $maxBytes) {
            throw self::invalid($path, 'حجم XML فایل اکسل بیش از حد مجاز است');
        }

        $stream = $zip->getStream($entry);

        if ($stream === false) {
            throw self::invalid($path, 'خواندن فایل اکسل ممکن نشد');
        }

        $dest = $tmpDir . '/' . bin2hex(random_bytes(8)) . '.xml';
        $out = fopen($dest, 'wb');

        if ($out === false) {
            fclose($stream);
            throw self::invalid($path, 'خواندن فایل اکسل ممکن نشد');
        }

        $total = 0;
        $carry = '';

        try {
            while (!feof($stream)) {
                $chunk = fread($stream, 65536);

                if ($chunk === false) {
                    break;
                }

                $total += strlen($chunk);

                if ($total > $maxBytes) {
                    throw self::invalid($path, 'حجم XML فایل اکسل بیش از حد مجاز است');
                }

                $haystack = strtolower($carry . $chunk);

                if (str_contains($haystack, '<!doctype') || str_contains($haystack, '<!entity')) {
                    throw self::invalid($path, 'ساختار XML فایل اکسل غیرمجاز است (DOCTYPE/ENTITY)');
                }

                $carry = substr($chunk, -32);

                if (fwrite($out, $chunk) === false) {
                    throw self::invalid($path, 'خواندن فایل اکسل ممکن نشد');
                }
            }
        } catch (\Throwable $exception) {
            fclose($out);
            fclose($stream);

            if (is_file($dest)) {
                @unlink($dest);
            }

            throw $exception;
        }

        fclose($out);
        fclose($stream);

        return $dest;
    }

    private static function loadXml(string $file, string $path): DOMDocument
    {
        $prev = libxml_use_internal_errors(true);
        $doc = new DOMDocument();
        $ok = $doc->load($file, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (!$ok) {
            throw self::invalid($path, 'ساختار XML فایل اکسل نامعتبر است');
        }

        return $doc;
    }

    /** @return array{0: array<int, ?string>, 1: bool} */
    private static function parseRowXml(string $xml, array $shared, string $path): array
    {
        $prev = libxml_use_internal_errors(true);
        $doc = new DOMDocument();
        $ok = $doc->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (!$ok || $doc->documentElement === null) {
            throw self::invalid($path, 'ساختار XML فایل اکسل نامعتبر است');
        }

        $xpath = new DOMXPath($doc);
        $cells = [];
        $hasFormula = false;
        $nextIndex = 0;

        foreach ($xpath->query('.//*[local-name()="c"]', $doc->documentElement) as $cell) {
            if (!$cell instanceof DOMElement) {
                continue;
            }

            $ref = $cell->getAttribute('r');
            $index = $ref === '' ? $nextIndex : self::columnIndex($ref, $path);
            $nextIndex = $index + 1;

            if ($xpath->query('.//*[local-name()="f"]', $cell)->length > 0) {
                $hasFormula = true;
            }

            $cells[$index] = self::cellValue($cell, $xpath, $shared, $path);
        }

        ksort($cells);

        return [$cells, $hasFormula];
    }

    private static function cellValue(DOMElement $cell, DOMXPath $xpath, array $shared, string $path): ?string
    {
        $type = $cell->getAttribute('t');

        if ($type === 'inlineStr') {
            $isNodes = $xpath->query('./*[local-name()="is"]', $cell);

            if ($isNodes->length === 0) {
                return '';
            }

            $text = '';

            foreach ($xpath->query('.//*[local-name()="t"]', $cell) as $node) {
                $text .= $node->textContent;
            }

            return $text;
        }

        $valueNodes = $xpath->query('./*[local-name()="v"]', $cell);

        if ($valueNodes->length === 0) {
            return null;
        }

        $raw = $valueNodes->item(0)->textContent;

        if ($type === 's') {
            if (preg_match('/^\d+$/', $raw) !== 1) {
                throw self::invalid($path, 'شناسه رشته در فایل اکسل نامعتبر است');
            }

            $index = (int) $raw;

            if (!array_key_exists($index, $shared)) {
                throw self::invalid($path, 'رشته مشترک در فایل اکسل یافت نشد');
            }

            return $shared[$index];
        }

        if ($type === 'e') {
            throw self::invalid($path, 'سلول خطای فرمول در فایل اکسل مجاز نیست');
        }

        return $raw;
    }

    private static function columnIndex(string $ref, string $path): int
    {
        if (preg_match('/^([A-Za-z]+)/', $ref, $matches) !== 1) {
            throw self::invalid($path, 'آدرس سلول در فایل اکسل نامعتبر است');
        }

        $letters = strtoupper($matches[1]);
        $index = 0;

        for ($i = 0, $length = strlen($letters); $i < $length; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }

        return $index - 1;
    }

    /**
     * @param array<int, ?string> $cells
     * @return array<string, int> technical name => zero-based column index
     */
    private static function columnMap(string $path, array $cells): array
    {
        if ($cells === []) {
            throw self::invalid($path, 'ردیف نام فنی ستون‌ها خالی است');
        }

        ksort($cells);
        $max = (int) max(array_keys($cells));
        $map = [];

        for ($i = 0; $i <= $max; $i++) {
            if (!array_key_exists($i, $cells) || $cells[$i] === null) {
                throw self::invalid($path, 'ردیف نام فنی ستون‌ها کامل نیست');
            }

            $name = trim($cells[$i]);

            if ($name === '') {
                throw self::invalid($path, 'نام فنی ستون در ردیف ۲ خالی است');
            }

            if (preg_match('/^[A-Za-z0-9_$]+$/', $name) !== 1) {
                throw self::invalid($path, 'نام فنی ستون نامعتبر است: ' . $name);
            }

            if (isset($map[$name])) {
                throw self::invalid($path, 'نام فنی ستون تکراری است: ' . $name);
            }

            $map[$name] = $i;
        }

        if ($map === []) {
            throw self::invalid($path, 'ردیف نام فنی ستون‌ها خالی است');
        }

        return $map;
    }

    private static function invalid(string $path, string $message): HttpException
    {
        return new HttpException('فایل اکسل معتبر نیست', 422, [
            'file' => basename($path),
            'reason' => $message,
        ]);
    }

    private static function tempDir(): string
    {
        $dir = sys_get_temp_dir() . '/eim-xlsx-' . bin2hex(random_bytes(8));

        if (!mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new HttpException('خطای داخلی سرور', 500);
        }

        return $dir;
    }

    private static function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        foreach (scandir($dir) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $dir . '/' . $item;

            if (is_file($path)) {
                @unlink($path);
            }
        }

        @rmdir($dir);
    }
}
