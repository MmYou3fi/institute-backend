<?php

declare(strict_types=1);

// Database-free tests for the backup & support feature.
// Run from the project root: php tools/backup-support-dbless-test.php

use Core\Env;
use Core\HttpException;
use Helpers\BackupService;
use Helpers\BackupXlsxReader;
use Helpers\BackupXlsxWriter;
use Helpers\JalaliDate;
use Helpers\SmtpMailer;
use Helpers\SupportInput;
use Helpers\SupportUpload;
use Models\Backup;
use Models\SupportTicket;

define('BASE_PATH', getcwd());
require BASE_PATH . '/app/bootstrap.php';

$passed = 0;
$failed = 0;

function check(bool $condition, string $name): void
{
    global $passed;
    global $failed;

    if ($condition) {
        $passed++;
        echo "PASS: {$name}\n";
    } else {
        $failed++;
        echo "FAIL: {$name}\n";
    }
}

function expectHttp(callable $work, int $status, array $expectedKeys, string $name): void
{
    try {
        $work();
        check(false, $name . ' (no exception)');
    } catch (HttpException $exception) {
        $keys = array_keys($exception->getErrors());
        $ok = $exception->getStatusCode() === $status && array_diff($expectedKeys, $keys) === [];
        check($ok, $name . ($ok ? '' : ' (got ' . $exception->getStatusCode() . ' / ' . implode(',', $keys) . ' / ' . $exception->getMessage() . ')'));
    }
}

// Test secrets in a temp env file (never the project .env).
$tempRoot = sys_get_temp_dir() . '/eim-backup-test-' . bin2hex(random_bytes(6));
mkdir($tempRoot, 0700, true);
$testEnv = $tempRoot . '/test.env';
file_put_contents($testEnv, "BACKUP_HMAC_SECRET=test-secret-key-for-backup-signing-1234567890\n");
Env::load($testEnv);

function removeTree(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }

    foreach (scandir($dir) ?: [] as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }

        $path = $dir . '/' . $item;
        is_dir($path) ? removeTree($path) : @unlink($path);
    }

    @rmdir($dir);
}

function column(string $name, string $dataType, string $columnType, bool $nullable, array $overrides = []): array
{
    return array_merge([
        'name' => $name,
        'data_type' => $dataType,
        'column_type' => $columnType,
        'is_nullable' => $nullable ? 'YES' : 'NO',
        'nullable' => $nullable,
        'has_default' => $nullable,
        'auto_increment' => false,
        'generated' => false,
        'default' => null,
        'extra' => '',
        'column_key' => '',
        'character_maximum_length' => null,
        'numeric_precision' => null,
        'numeric_scale' => null,
        'enum_values' => [],
    ], $overrides);
}

function makeSimpleXlsx(string $path, string $sheetXml, ?string $sharedXml = null): void
{
    $zip = new ZipArchive();
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="data" sheetId="1" r:id="rId1"/></sheets></workbook>');
    $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '</Relationships>');
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);

    if ($sharedXml !== null) {
        $zip->addFromString('xl/sharedStrings.xml', $sharedXml);
    }

    $zip->close();
}

function wrapSheet(string $rows): string
{
    return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
        . $rows . '</sheetData></worksheet>';
}

function headerRows(array $columns): string
{
    $titleRow = '<row r="1">';
    $techRow = '<row r="2">';
    $letter = 'A';

    foreach ($columns as $index => $name) {
        $col = chr(65 + $index);
        $titleRow .= '<c r="' . $col . '1" t="inlineStr"><is><t>عنوان</t></is></c>';
        $techRow .= '<c r="' . $col . '2" t="inlineStr"><is><t>' . $name . '</t></is></c>';
    }

    return $titleRow . '</row>' . $techRow . '</row>';
}

// ------------------------------------------------------------------
// 1. Column letters
// ------------------------------------------------------------------
check(BackupXlsxWriter::columnLetter(0) === 'A', 'columnLetter: 0 = A');
check(BackupXlsxWriter::columnLetter(25) === 'Z', 'columnLetter: 25 = Z');
check(BackupXlsxWriter::columnLetter(26) === 'AA', 'columnLetter: 26 = AA');
check(BackupXlsxWriter::columnLetter(27) === 'AB', 'columnLetter: 27 = AB');
check(BackupXlsxWriter::columnLetter(701) === 'ZZ', 'columnLetter: 701 = ZZ');
check(BackupXlsxWriter::columnLetter(702) === 'AAA', 'columnLetter: 702 = AAA');
check(BackupXlsxWriter::title('national_code') === 'کد ملی', 'title: national_code translated');
check(BackupXlsxWriter::title('unknown_col') === 'unknown_col', 'title: unknown column falls back to name');

// ------------------------------------------------------------------
// 2. XLSX writer + reader round-trip
// ------------------------------------------------------------------
$columns = [
    column('user_id', 'int', 'int unsigned', false, ['auto_increment' => true, 'has_default' => true, 'column_key' => 'PRI']),
    column('national_code', 'char', 'char(10)', true, ['character_maximum_length' => 10]),
    column('phone', 'varchar', 'varchar(15)', true, ['character_maximum_length' => 15]),
    column('fullname', 'varchar', 'varchar(100)', false, ['character_maximum_length' => 100]),
    column('note', 'text', 'text', true, ['has_default' => true]),
    column('empty_text', 'varchar', 'varchar(20)', true, ['character_maximum_length' => 20]),
    column('role', 'enum', "enum('admin','student')", false, ['enum_values' => ['admin', 'student']]),
];
$rows = [
    [1, '0012345678', '09121234567', 'علی رضایی', '=SUM(A1:A2)', null, 'admin'],
    [2, '0000000000', '+989121234567', 'مریم @ موسوی', 'line1' . "\n" . 'line2', '', 'student'],
    [3, '-0012', '12345678901234567890', 'کاربر تست', '-1', 'x', 'student'],
    [4, null, null, 'بدون کد', '@cmd', '  فاصله  ', 'admin'],
];

$roundTrip = $tempRoot . '/roundtrip.xlsx';
$rowCount = BackupXlsxWriter::write($roundTrip, 'users', $columns, $rows, '482913', '1405/10/07 19:00');
check($rowCount === 4, 'writer: row count returned');
check(is_file($roundTrip), 'writer: xlsx file created');

$readerColumns = BackupXlsxReader::columns($roundTrip);
check($readerColumns === array_column($columns, 'name'), 'reader: columns read from row 2');
$readRows = [];
foreach (BackupXlsxReader::rows($roundTrip) as $row) {
    $readRows[] = $row['values'];
}
check(count($readRows) === 4, 'reader: 4 rows read');
check($readRows[0]['national_code'] === '0012345678', 'roundtrip: leading zeros preserved');
check($readRows[0]['phone'] === '09121234567', 'roundtrip: phone string preserved');
check($readRows[0]['fullname'] === 'علی رضایی', 'roundtrip: Persian text preserved');
check($readRows[0]['note'] === '=SUM(A1:A2)', 'roundtrip: formula-like text preserved as string');
check($readRows[0]['empty_text'] === null, 'roundtrip: NULL stays null');
check($readRows[1]['empty_text'] === '', 'roundtrip: empty string stays empty string');
check($readRows[1]['note'] === "line1\nline2", 'roundtrip: newline preserved');
check($readRows[1]['phone'] === '+989121234567', 'roundtrip: plus-leading value preserved');
check($readRows[2]['note'] === '-1', 'roundtrip: minus-leading value preserved');
check($readRows[2]['phone'] === '12345678901234567890', 'roundtrip: long number kept as plain string');
check($readRows[3]['national_code'] === null, 'roundtrip: null char column stays null');
check($readRows[3]['note'] === '@cmd', 'roundtrip: at-leading value preserved');
check($readRows[3]['empty_text'] === '  فاصله  ', 'roundtrip: spaces preserved');

$zipCheck = new ZipArchive();
check($zipCheck->open($roundTrip) === true, 'xlsx: opens as zip');
$sheet1 = (string) $zipCheck->getFromName('xl/worksheets/sheet1.xml');
$sheet2 = (string) $zipCheck->getFromName('xl/worksheets/sheet2.xml');
$sheet3 = (string) $zipCheck->getFromName('xl/worksheets/sheet3.xml');
$workbookXml = (string) $zipCheck->getFromName('xl/workbook.xml');
$stylesXml = (string) $zipCheck->getFromName('xl/styles.xml');
check(str_contains($sheet1, 'rightToLeft="1"'), 'xlsx: data sheet is RTL');
check(str_contains($sheet1, '<pane ySplit="2" topLeftCell="A3"'), 'xlsx: freeze pane on A3');
check(str_contains($sheet1, '<autoFilter ref="A2:'), 'xlsx: autofilter present');
check(str_contains($sheet1, 't="inlineStr"'), 'xlsx: values written as inline strings');
check(!str_contains($sheet1, '<f>'), 'xlsx: no formula cells written');
check(str_contains($sheet1, '>=SUM(A1:A2)</t>'), 'xlsx: formula-like text inside inline string');
check(str_contains($sheet1, '<c r="F3" s="3"/>'), 'xlsx: NULL written as empty cell');
check(str_contains($stylesXml, 'FFCC1120'), 'xlsx: brand red header fill');
check(str_contains($stylesXml, 'FFFFF1F2'), 'xlsx: light pink technical row fill');
check(str_contains($stylesXml, 'readingOrder="1"'), 'xlsx: technical row LTR');
check(str_contains($sheet2, 'column_name') && str_contains($sheet2, 'column_type'), 'xlsx: _schema sheet metadata');
check(str_contains($workbookXml, 'name="_schema" sheetId="2" state="hidden"'), 'xlsx: _schema sheet hidden');
check(str_contains($workbookXml, 'name="راهنما"'), 'xlsx: guide sheet exists');
check(str_contains($sheet3, '482913') && str_contains($sheet3, 'users'), 'xlsx: guide shows code and table');
check(str_contains($sheet3, 'ردیف ۲'), 'xlsx: guide warns about row 2');
$zipCheck->close();

// Empty table
$emptyXlsx = $tempRoot . '/empty.xlsx';
$emptyCount = BackupXlsxWriter::write($emptyXlsx, 'scors', $columns, [], '111111', '1405/10/07 19:00');
check($emptyCount === 0, 'empty table: row count is 0');
check(BackupXlsxReader::columns($emptyXlsx) === array_column($columns, 'name'), 'empty table: valid xlsx headers');
$emptyRows = iterator_to_array(BackupXlsxReader::rows($emptyXlsx));
check($emptyRows === [], 'empty table: no data rows');

// ------------------------------------------------------------------
// 3. Reader: shared strings (Excel-edited files)
// ------------------------------------------------------------------
$sharedPath = $tempRoot . '/shared.xlsx';
makeSimpleXlsx(
    $sharedPath,
    wrapSheet(headerRows(['fullname', 'phone'])
        . '<row r="3"><c r="A3" t="s"><v>0</v></c><c r="B3" t="s"><v>1</v></c></row>'),
    '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="2" uniqueCount="2">'
        . '<si><t>زهرا احمدی</t></si><si><t>09120000000</t></si></sst>'
);
$sharedRows = iterator_to_array(BackupXlsxReader::rows($sharedPath));
check(count($sharedRows) === 1 && $sharedRows[0]['values']['fullname'] === 'زهرا احمدی', 'reader: sharedStrings values read');
check($sharedRows[0]['values']['phone'] === '09120000000', 'reader: sharedStrings leading zero preserved');

// ------------------------------------------------------------------
// 4. Reader security: formulas and XXE
// ------------------------------------------------------------------
$formulaPath = $tempRoot . '/formula.xlsx';
makeSimpleXlsx(
    $formulaPath,
    wrapSheet(headerRows(['fullname']) . '<row r="3"><c r="A3"><f>1+1</f><v>2</v></c></row>')
);
expectHttp(
    function () use ($formulaPath): void {
        iterator_to_array(BackupXlsxReader::rows($formulaPath));
    },
    422,
    ['file'],
    'reader: formula cell rejected'
);

$doctypePath = $tempRoot . '/doctype.xlsx';
makeSimpleXlsx(
    $doctypePath,
    '<?xml version="1.0" encoding="UTF-8"?><!DOCTYPE worksheet [<!ENTITY xxe SYSTEM "file:///etc/passwd">]>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
        . headerRows(['fullname']) . '</sheetData></worksheet>'
);
expectHttp(
    function () use ($doctypePath): void {
        iterator_to_array(BackupXlsxReader::rows($doctypePath));
    },
    422,
    ['file'],
    'reader: DOCTYPE/ENTITY rejected'
);

$entityPath = $tempRoot . '/entity.xlsx';
makeSimpleXlsx(
    $entityPath,
    '<?xml version="1.0" encoding="UTF-8"?><!DOCTYPE x [<!ENTITY a "b">]><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<sheetData>' . headerRows(['fullname']) . '</sheetData></worksheet>'
);
expectHttp(
    function () use ($entityPath): void {
        Iterator_to_array(BackupXlsxReader::columns($entityPath));
    },
    422,
    ['file'],
    'reader: ENTITY rejected'
);

// ------------------------------------------------------------------
// 5. Manifest signature
// ------------------------------------------------------------------
$manifest = [
    'format' => BackupService::FORMAT,
    'format_version' => BackupService::FORMAT_VERSION,
    'backup_code' => '482913',
    'tables' => [
        ['order' => 1, 'table' => 'users', 'file' => '01_users.xlsx', 'row_count' => 2, 'columns' => ['user_id', 'role'], 'sha256' => str_repeat('a', 64), 'restorable' => true],
    ],
    'totals' => ['tables_count' => 1, 'total_rows' => 2, 'nested' => ['b' => 2, 'a' => 1]],
];
$secret = 'test-secret-key-for-backup-signing-1234567890';
$sig1 = BackupService::manifestSignature($manifest, $secret);
check(strlen($sig1) === 64 && preg_match('/^[a-f0-9]{64}$/', $sig1) === 1, 'hmac: 64 hex chars');
$reordered = array_reverse($manifest, true);
$reordered['totals'] = ['nested' => ['a' => 1, 'b' => 2], 'total_rows' => 2, 'tables_count' => 1];
$sig2 = BackupService::manifestSignature($reordered, $secret);
check(hash_equals($sig1, $sig2), 'hmac: key order independent canonical form');
$tampered = $manifest;
$tampered['backup_code'] = '999999';
check(!hash_equals($sig1, BackupService::manifestSignature($tampered, $secret)), 'hmac: tampered manifest gives different signature');
check(BackupService::manifestSignature($manifest, $secret . 'x') !== $sig1, 'hmac: different secret gives different signature');
$withSig = $manifest + ['signature_hmac_sha256' => $sig1];
check(hash_equals($sig1, BackupService::manifestSignature($withSig, $secret)), 'hmac: signature field ignored during verify');

// ------------------------------------------------------------------
// 6. Value validation
// ------------------------------------------------------------------
$intCol = column('score_id', 'bigint', 'bigint unsigned', false);
$tinyCol = column('is_latest', 'tinyint', 'tinyint(1)', false);
$decimalCol = column('score', 'decimal', 'decimal(6,2)', false, ['numeric_precision' => 6, 'numeric_scale' => 2]);
$varcharCol = column('fullname', 'varchar', 'varchar(5)', false, ['character_maximum_length' => 5]);
$enumCol = column('status', 'enum', "enum('active','closed')", false, ['enum_values' => ['active', 'closed']]);
$dateCol = column('s_date', 'date', 'date', false);
$datetimeCol = column('due_at', 'datetime', 'datetime', false);
$timeCol = column('s_clock', 'time', 'time', false);
$jsonCol = column('data', 'json', 'json', true, ['has_default' => true]);
$nullableCol = column('note', 'text', 'text', true, ['has_default' => true]);
$requiredCol = column('title', 'varchar', 'varchar(50)', false, ['character_maximum_length' => 50]);

check(BackupService::validateValue($intCol, '123') === null, 'int: valid');
check(BackupService::validateValue($intCol, '18446744073709551615') === null, 'int: unsigned bigint max valid');
check(BackupService::validateValue($intCol, '18446744073709551616') !== null, 'int: unsigned bigint overflow rejected');
check(BackupService::validateValue($intCol, '-5') !== null, 'int: negative unsigned rejected');
check(BackupService::validateValue($intCol, 'بیست') !== null, 'int: Persian text rejected');
check(BackupService::validateValue($tinyCol, '1') === null, 'tinyint: 1 valid');
check(BackupService::validateValue($tinyCol, '200') !== null, 'tinyint: 200 out of range');
check(BackupService::validateValue($decimalCol, '19.75') === null, 'decimal: 19.75 valid');
check(BackupService::validateValue($decimalCol, '19.750') === null, 'decimal: trailing zero valid');
check(BackupService::validateValue($decimalCol, '19.755') !== null, 'decimal: too many decimals rejected');
check(BackupService::validateValue($decimalCol, '12345.00') !== null, 'decimal: precision overflow rejected');
check(BackupService::validateValue($decimalCol, 'بیست') !== null, 'decimal: text rejected');
check(BackupService::validateValue($varcharCol, 'abcde') === null, 'varchar: max length valid');
check(BackupService::validateValue($varcharCol, 'abcdef') !== null, 'varchar: over max length rejected');
check(BackupService::validateValue($varcharCol, 'سلام') === null, 'varchar: Persian length counted in chars');
check(BackupService::validateValue($enumCol, 'active') === null, 'enum: valid value');
check(BackupService::validateValue($enumCol, 'deleted') !== null, 'enum: invalid value rejected');
check(BackupService::validateValue($dateCol, '2026-12-31') === null, 'date: valid');
check(BackupService::validateValue($dateCol, '2026-02-30') !== null, 'date: invalid calendar day rejected');
check(BackupService::validateValue($datetimeCol, '2026-12-28 19:00:00') === null, 'datetime: valid');
check(BackupService::validateValue($datetimeCol, '2026-12-28 25:00:00') !== null, 'datetime: invalid hour rejected');
check(BackupService::validateValue($timeCol, '23:59:59') === null, 'time: valid');
check(BackupService::validateValue($timeCol, '24:00:00') === null, 'time: 24:00:00 valid in MySQL TIME');
check(BackupService::validateValue($timeCol, '839:00:00') !== null, 'time: hour over 838 rejected');
check(BackupService::validateValue($timeCol, '12:60:00') !== null, 'time: minute 60 rejected');
check(BackupService::validateValue($jsonCol, '{"a":1}') === null, 'json: valid');
check(BackupService::validateValue($jsonCol, '{bad') !== null, 'json: invalid rejected');
check(BackupService::validateValue($nullableCol, null) === null, 'null: nullable column accepts NULL');
check(BackupService::validateValue($requiredCol, null) !== null, 'null: NOT NULL column rejects NULL');
check(BackupService::validateValue(column('id', 'int', 'int', false, ['auto_increment' => true, 'has_default' => true]), null) === null, 'null: auto_increment column accepts NULL');
check(BackupService::validateValue($requiredCol, '') === null, 'empty string: allowed for NOT NULL varchar');

check(BackupService::compareBigInt('-10', '-2') < 0, 'bigint compare: -10 < -2');
check(BackupService::compareBigInt('0010', '10') === 0, 'bigint compare: leading zeros equal');
check(BackupService::compareBigInt('99999999999999999999', '100') > 0, 'bigint compare: big numbers');

// ------------------------------------------------------------------
// 7. FK ordering and restorable policy
// ------------------------------------------------------------------
$tables = ['exam_answers', 'users', 'class_location', 'exams', 'classes', 'class_student'];
$parents = [
    'classes' => ['users', 'class_location'],
    'class_student' => ['classes', 'users'],
    'exams' => ['classes'],
    'exam_answers' => ['exams'],
];
$order = BackupService::sortTables($tables, $parents);
$pos = array_flip($order);
check(count($order) === count($tables), 'topology: all tables included');
check($pos['users'] < $pos['classes'], 'topology: users before classes');
check($pos['class_location'] < $pos['classes'], 'topology: class_location before classes');
check($pos['classes'] < $pos['class_student'], 'topology: classes before class_student');
check($pos['exams'] < $pos['exam_answers'], 'topology: exams before exam_answers');
$cycle = BackupService::sortTables(['a', 'b'], ['a' => ['b'], 'b' => ['a']]);
check(count($cycle) === 2 && $cycle === ['a', 'b'], 'topology: cycle safe and deterministic');
check(BackupService::isRestorable('users') === true, 'policy: users restorable');
check(BackupService::isRestorable('backup_logs') === false, 'policy: backup_logs not restorable');
check(BackupService::isRestorable('backup_auth_attempts') === false, 'policy: backup_auth_attempts not restorable');
check(BackupService::isRestorable('support_tickets') === false, 'policy: support_tickets not restorable');
check(BackupService::isRestorable('support_ticket_attachments') === false, 'policy: support_ticket_attachments not restorable');

// ------------------------------------------------------------------
// 8. ZIP safety
// ------------------------------------------------------------------
$zipDir = $tempRoot . '/zips';
mkdir($zipDir, 0700, true);

function makeZip(string $path, array $entries): void
{
    $zip = new ZipArchive();
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

    foreach ($entries as $name => $content) {
        $zip->addFromString($name, $content);
    }

    $zip->close();
}

$goodZip = $zipDir . '/good.zip';
makeZip($goodZip, ['manifest.json' => '{}', '01_users.xlsx' => 'x']);
$entries = BackupService::inspectZip($goodZip);
check(isset($entries['manifest.json'], $entries['01_users.xlsx']), 'zip: valid entries accepted');

$cases = [
    'traversal' => ['../evil.xlsx' => 'x', 'manifest.json' => '{}'],
    'absolute' => ['/evil.xlsx' => 'x', 'manifest.json' => '{}'],
    'subdir' => ['sub/evil.xlsx' => 'x', 'manifest.json' => '{}'],
    'backslash' => ['sub\\evil.xlsx' => 'x', 'manifest.json' => '{}'],
    'extension' => ['manifest.json' => '{}', 'shell.php' => '<?php'],
];

foreach ($cases as $label => $zipEntries) {
    $path = $zipDir . '/' . $label . '.zip';
    makeZip($path, $zipEntries);
    expectHttp(fn () => BackupService::inspectZip($path), 400, ['file'], 'zip reject: ' . $label);
}

$missingManifest = $zipDir . '/no-manifest.zip';
makeZip($missingManifest, ['01_users.xlsx' => 'x']);
expectHttp(fn () => BackupService::inspectZip($missingManifest), 422, ['manifest'], 'zip reject: missing manifest');

$manyFiles = [];
for ($i = 0; $i < 151; $i++) {
    $manyFiles[sprintf('%03d_f.xlsx', $i)] = 'x';
}
$manyFiles['manifest.json'] = '{}';
$manyPath = $zipDir . '/many.zip';
makeZip($manyPath, $manyFiles);
expectHttp(fn () => BackupService::inspectZip($manyPath), 413, ['file'], 'zip reject: more than 150 files');

$bombPath = $zipDir . '/bomb.zip';
makeZip($bombPath, ['manifest.json' => '{}', '01_bomb.xlsx' => str_repeat('0', 2 * 1024 * 1024)]);
expectHttp(fn () => BackupService::inspectZip($bombPath), 413, ['file'], 'zip reject: compression ratio over 100:1');

expectHttp(fn () => BackupService::assertEntryName('../x.xlsx'), 400, ['file'], 'entry name: traversal rejected');
check(BackupService::assertEntryName('manifest.json') === null || true, 'entry name: manifest accepted');
BackupService::assertEntryName('01_users.xlsx');
check(true, 'entry name: xlsx accepted');

// ------------------------------------------------------------------
// 9. Manifest parsing and modes
// ------------------------------------------------------------------
$validManifest = [
    'format' => BackupService::FORMAT,
    'format_version' => BackupService::FORMAT_VERSION,
    'backup_code' => '482913',
    'tables' => [
        ['order' => 1, 'table' => 'users', 'file' => '01_users.xlsx', 'row_count' => 0, 'columns' => ['user_id'], 'sha256' => str_repeat('b', 64), 'restorable' => true],
    ],
    'signature_hmac_sha256' => str_repeat('c', 64),
];
$parsedManifest = BackupService::parseManifest(json_encode($validManifest));
check(isset($parsedManifest['tables']['users']), 'manifest: parsed table list');

$badFormat = $validManifest;
$badFormat['format'] = 'other-format';
try {
    BackupService::parseManifest(json_encode($badFormat));
    check(false, 'manifest: wrong format rejected');
} catch (InvalidArgumentException) {
    check(true, 'manifest: wrong format rejected');
}

try {
    BackupService::parseManifest('{not json');
    check(false, 'manifest: broken json rejected');
} catch (InvalidArgumentException) {
    check(true, 'manifest: broken json rejected');
}

check(BackupService::normalizeMode(null) === 'strict', 'mode: default strict');
check(BackupService::normalizeMode('allow_modified') === 'allow_modified', 'mode: allow_modified accepted');
expectHttp(fn () => BackupService::normalizeMode('other'), 422, ['mode'], 'mode: invalid rejected');

// ------------------------------------------------------------------
// 10. Support input validation
// ------------------------------------------------------------------
$validTicket = [
    'subject' => 'کندی بارگذاری گزارش نمرات',
    'full_name' => 'مهدی رستگار',
    'institute_name' => 'آموزشگاه زبان کوچ',
    'email' => 'koochacademy4@gmail.com',
    'message' => 'در هنگام باز کردن گزارش نمرات، ردیف‌ها با تاخیر بارگذاری می‌شوند.',
];
$cleaned = SupportInput::validate($validTicket);
check($cleaned['subject'] === $validTicket['subject'], 'ticket input: valid accepted');

$injection = SupportInput::validate([
    'subject' => "موضوع\r\nBcc: evil@example.com",
    'full_name' => "نام\nسطر دوم",
    'institute_name' => "آموزشگاه\rفردا",
] + $validTicket);
check(!str_contains($injection['subject'], "\r") && !str_contains($injection['subject'], "\n"), 'ticket input: CR/LF removed from subject');
check(!str_contains($injection['full_name'], "\n"), 'ticket input: CR/LF removed from full_name');
check(!str_contains($injection['institute_name'], "\r"), 'ticket input: CR/LF removed from institute_name');

expectHttp(fn () => SupportInput::validate(['subject' => 'ab'] + $validTicket), 422, ['subject'], 'ticket input: short subject rejected');
expectHttp(fn () => SupportInput::validate(['subject' => str_repeat('a', 181)] + $validTicket), 422, ['subject'], 'ticket input: long subject rejected');
expectHttp(fn () => SupportInput::validate(['email' => 'bad-email'] + $validTicket), 422, ['email'], 'ticket input: invalid email rejected');
expectHttp(fn () => SupportInput::validate(['message' => 'short'] + $validTicket), 422, ['message'], 'ticket input: short message rejected');
expectHttp(fn () => SupportInput::validate(['message' => str_repeat('a', 5001)] + $validTicket), 422, ['message'], 'ticket input: long message rejected');
expectHttp(fn () => SupportInput::validate(['full_name' => 'a'] + $validTicket), 422, ['full_name'], 'ticket input: short name rejected');
check(SupportInput::statusFilter('sent') === 'sent', 'ticket status filter: valid');
check(SupportInput::statusFilter(null) === null, 'ticket status filter: empty');
expectHttp(fn () => SupportInput::statusFilter('other'), 422, ['status'], 'ticket status filter: invalid rejected');

// ------------------------------------------------------------------
// 11. Support attachment type detection
// ------------------------------------------------------------------
$filesDir = $tempRoot . '/files';
mkdir($filesDir, 0700, true);

$pdf = $filesDir . '/sample.pdf';
file_put_contents($pdf, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n");
$png = $filesDir . '/sample.png';
file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
$jpg = $filesDir . '/sample.jpg';
file_put_contents($jpg, "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00" . "\xFF\xD9");
$txt = $filesDir . '/sample.txt';
file_put_contents($txt, "پیام آزمایشی برای پشتیبانی\n");
$php = $filesDir . '/shell.php';
file_put_contents($php, "<?php echo 'x';\n");

$detectedPdf = SupportUpload::detectType($pdf);
check($detectedPdf !== null && $detectedPdf['type'] === 'pdf' && $detectedPdf['mime'] === 'application/pdf', 'support type: pdf detected');
$detectedPng = SupportUpload::detectType($png);
check($detectedPng !== null && $detectedPng['type'] === 'png', 'support type: png detected');
$detectedJpg = SupportUpload::detectType($jpg);
check($detectedJpg !== null && $detectedJpg['type'] === 'jpg', 'support type: jpg detected');
$detectedTxt = SupportUpload::detectType($txt);
check($detectedTxt !== null && $detectedTxt['type'] === 'txt', 'support type: txt detected');
check(SupportUpload::detectType($php) === null, 'support type: php file rejected');

$xlsxFile = $filesDir . '/sample.xlsx';
$zip = new ZipArchive();
$zip->open($xlsxFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$zip->addFromString('xl/workbook.xml', '<workbook/>');
$zip->close();
$detectedXlsx = SupportUpload::detectType($xlsxFile);
check($detectedXlsx !== null && $detectedXlsx['type'] === 'xlsx', 'support type: xlsx detected by content');

$docxFile = $filesDir . '/sample.docx';
$zip = new ZipArchive();
$zip->open($docxFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$zip->addFromString('word/document.xml', '<w:document/>');
$zip->close();
$detectedDocx = SupportUpload::detectType($docxFile);
check($detectedDocx !== null && $detectedDocx['type'] === 'docx', 'support type: docx detected by content');

$plainZip = $filesDir . '/sample.zip';
$zip = new ZipArchive();
$zip->open($plainZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$zip->addFromString('readme.txt', 'hello');
$zip->close();
$detectedZip = SupportUpload::detectType($plainZip);
check($detectedZip !== null && $detectedZip['type'] === 'zip', 'support type: plain zip detected');

$fakePdf = $filesDir . '/fake.pdf';
file_put_contents($fakePdf, "این یک فایل متنی است نه PDF\n");
$detectedFake = SupportUpload::detectType($fakePdf);
check($detectedFake !== null && $detectedFake['type'] === 'txt', 'support type: real content wins over extension');

check(SupportUpload::diskPath('storage/support/../assignments/x.png') === null, 'support path: traversal rejected');
check(SupportUpload::diskPath('public/uploads/users/x.png') === null, 'support path: outside storage rejected');
check(SupportUpload::diskPath(null) === null, 'support path: null rejected');
check(SupportUpload::headerFilename('scores-delay.png') === 'scores-delay.png', 'support filename: single extension kept');
check(SupportUpload::headerFilename('سند فارسی.pdf') === 'file.pdf', 'support filename: non-ASCII base becomes file.pdf');
check(SupportUpload::headerFilename('../../etc/passwd') === 'etc_passwd', 'support filename: path separators removed');

// ------------------------------------------------------------------
// 12. SMTP message building
// ------------------------------------------------------------------
$config = [
    'host' => 'smtp.example.com',
    'port' => 587,
    'encryption' => 'tls',
    'username' => 'user',
    'password' => 'secret',
    'from_email' => 'no-reply@eim.example.com',
    'from_name' => 'آموزشگاه کوچ',
    'to_email' => 'support@netra.example.com',
];
$mailTicket = [
    'ticket_code' => '604829',
    'subject' => 'کندی بارگذاری گزارش',
    'full_name' => 'مهدی رستگار',
    'institute_name' => 'آموزشگاه زبان کوچ',
    'email' => 'admin@example.com',
    'message' => 'متن <script>alert(1)</script> آزمایشی برای تیکت',
];
$message = SmtpMailer::buildMessage($mailTicket, [
    ['file_name' => 'scores-delay.png', 'mime_type' => 'image/png', 'content' => 'ABC'],
], $config);

check(str_contains($message, 'From: =?UTF-8?B?'), 'smtp: From header encoded');
check(str_contains($message, '<no-reply@eim.example.com>'), 'smtp: From uses server address');
check(!str_contains($message, 'From: <admin@example.com>'), 'smtp: user email not in From');
check(str_contains($message, 'Reply-To: <admin@example.com>'), 'smtp: Reply-To is admin email');
check(str_contains($message, 'To: <support@netra.example.com>'), 'smtp: To is fixed destination');
check(str_contains($message, 'multipart/mixed'), 'smtp: multipart/mixed for attachments');
check(str_contains($message, 'multipart/alternative'), 'smtp: multipart/alternative body');
check(str_contains($message, 'Content-Type: text/plain; charset=UTF-8'), 'smtp: text/plain part exists');
check(str_contains($message, 'Content-Type: text/html; charset=UTF-8'), 'smtp: text/html part exists');
check(str_contains($message, 'Content-Disposition: attachment; filename="scores-delay.png"'), 'smtp: attachment header');
check(str_contains($message, 'filename*=UTF-8\'\'scores-delay.png'), 'smtp: RFC 2231 filename');
check(!str_contains($message, 'scores-delay.png.png'), 'smtp: attachment filename has single extension');

function mailPartBody(string $message, string $contentType): string
{
    $pattern = '/Content-Type: ' . preg_quote($contentType, '/') . '; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n(.*?)\r\n--/s';

    if (preg_match($pattern, $message, $matches) !== 1) {
        return '';
    }

    return (string) base64_decode(str_replace("\r\n", '', $matches[1]));
}

$plainBody = mailPartBody($message, 'text/plain');
$htmlBody = mailPartBody($message, 'text/html');
check(str_contains($plainBody, 'کد رهگیری: 604829'), 'smtp: text/plain body decodable');
check(str_contains($htmlBody, 'dir="rtl"'), 'smtp: HTML body is RTL');
check(preg_match('/^Subject: =\?UTF-8\?B\?([A-Za-z0-9+\/=]+)\?=\r?$/m', $message, $subjectMatch) === 1, 'smtp: subject is UTF-8 base64');
$decodedSubject = base64_decode($subjectMatch[1] ?? '');
check($decodedSubject === '[EIM Support #604829] کندی بارگذاری گزارش', 'smtp: decoded subject format');
check(!str_contains($message, "\nBcc:") && !str_contains($message, "\r\nBcc:"), 'smtp: no Bcc header injected');
check(str_contains($message, base64_encode('ABC')), 'smtp: attachment content base64');
check(str_contains($plainBody, 'متن <script>alert(1)</script> آزمایشی برای تیکت'), 'smtp: plain body carries message text');
check(str_contains($htmlBody, '&lt;script&gt;alert(1)&lt;/script&gt;'), 'smtp: HTML body escapes user values');
check(!str_contains($htmlBody, '<script>alert(1)</script>'), 'smtp: HTML body has no unescaped script');

$noAttachmentMessage = SmtpMailer::buildMessage($mailTicket, [], $config);
check(str_contains($noAttachmentMessage, 'multipart/alternative') && !str_contains($noAttachmentMessage, 'multipart/mixed'), 'smtp: message without attachments');

// SMTP config fails clearly when env values are missing
try {
    SmtpMailer::config();
    check(false, 'smtp config: missing settings rejected');
} catch (RuntimeException) {
    check(true, 'smtp config: missing settings rejected');
}

// ------------------------------------------------------------------
// 13. Formatting helpers
// ------------------------------------------------------------------
$jalali = JalaliDate::fromGregorian('2026-12-28');
check($jalali === '1405/10/07', 'jalali: 2026-12-28 = 1405/10/07');
check(Backup::jalaliStamp('2026-12-28 19:00:12') === '1405/10/07 19:00', 'backup log jalali stamp format');
check(SupportTicket::jalaliStamp('2026-12-28 19:20:10') === '1405/10/07 · 19:20', 'ticket jalali stamp format');
check(SupportTicket::attachmentUrl('604829', 1) === '/api/admin/support/tickets/604829/attachments/1', 'ticket attachment URL');
check(Backup::title('backup') === 'بکاپ‌گیری', 'backup log title');
check(Backup::title('restore') === 'بازگردانی بکاپ', 'restore log title');
check(Backup::statusLabel('success') === 'موفق', 'success label');
check(Backup::statusLabel('failed') === 'ناموفق', 'failed label');

// Cleanup
removeTree($tempRoot);

echo "\nPassed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
