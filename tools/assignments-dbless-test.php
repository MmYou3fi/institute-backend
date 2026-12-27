<?php

declare(strict_types=1);

// Database-free tests for the assignments feature.
// Run from the project root: php tools/assignments-dbless-test.php

use Core\HttpException;
use Helpers\AssignmentInput;
use Helpers\AssignmentUpload;
use Helpers\JalaliDate;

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

function expectStatus(callable $work, int $status, array $expectedKeys, string $name): void
{
    try {
        $work();
        check(false, $name . ' (no exception)');
    } catch (HttpException $exception) {
        $keys = array_keys($exception->getErrors());
        $ok = $exception->getStatusCode() === $status && array_diff($expectedKeys, $keys) === [];
        check($ok, $name);
    }
}

function validHeader(array $override = []): array
{
    return array_merge([
        'class_id' => 12,
        'title' => 'تمرین رایتینگ Unit 4',
        'description' => 'یک پاراگراف درباره برنامه سفر خود بنویسید.',
        'due_date' => '1405/10/08',
        'due_time' => '23:59',
    ], $override);
}

// --- AssignmentInput::header ---
$header = AssignmentInput::header(validHeader());
$gregorian = JalaliDate::toGregorian('1405/10/08');
check($header['class_id'] === 12, 'header: class_id parsed');
check($header['due_date'] === '1405/10/08', 'header: due_date returned as Jalali');
check($header['due_time'] === '23:59', 'header: due_time kept');
check($header['due_at'] === $gregorian . ' 23:59:00', 'header: due_at built in Tehran time');
check($header['title'] === 'تمرین رایتینگ Unit 4', 'header: title kept');
check($header['description'] === 'یک پاراگراف درباره برنامه سفر خود بنویسید.', 'header: description kept');

$persian = AssignmentInput::header(validHeader([
    'class_id' => '۱۲',
    'title' => '  تمرین   ویژه  ',
    'description' => '  متن   توضیح  ',
    'due_date' => '۱۴۰۵/۱۰/۸',
    'due_time' => '۸:۰۵',
]));
check($persian['class_id'] === 12, 'header: Persian digits in class_id');
check($persian['title'] === 'تمرین ویژه', 'header: title normalized');
check($persian['description'] === 'متن توضیح', 'header: description normalized');
check($persian['due_date'] === '1405/10/08', 'header: single digit Jalali date normalized');
check($persian['due_time'] === '08:05', 'header: single digit time normalized');

expectStatus(
    fn () => AssignmentInput::header(validHeader(['description' => ''])),
    422,
    ['description'],
    'header: empty description rejected'
);
expectStatus(
    fn () => AssignmentInput::header(validHeader(['description' => '   '])),
    422,
    ['description'],
    'header: blank description rejected'
);
expectStatus(
    fn () => AssignmentInput::header(array_diff_key(validHeader(), ['description' => true])),
    422,
    ['description'],
    'header: missing description rejected'
);
expectStatus(
    fn () => AssignmentInput::header(validHeader(['title' => '   '])),
    422,
    ['title'],
    'header: blank title rejected'
);
expectStatus(
    fn () => AssignmentInput::header(validHeader(['title' => str_repeat('a', 181)])),
    422,
    ['title'],
    'header: title longer than 180 chars rejected'
);
expectStatus(
    fn () => AssignmentInput::header(validHeader(['due_date' => '1405/13/01'])),
    422,
    ['due_date'],
    'header: invalid Jalali date rejected'
);
expectStatus(
    fn () => AssignmentInput::header(validHeader(['due_date' => ''])),
    422,
    ['due_date'],
    'header: empty due_date rejected'
);
expectStatus(
    fn () => AssignmentInput::header(validHeader(['due_time' => '24:00'])),
    422,
    ['due_time'],
    'header: invalid due_time rejected'
);
expectStatus(
    fn () => AssignmentInput::header(validHeader(['due_time' => '9'])),
    422,
    ['due_time'],
    'header: incomplete due_time rejected'
);
expectStatus(
    fn () => AssignmentInput::header(validHeader(['class_id' => 0])),
    422,
    ['class_id'],
    'header: invalid class_id rejected'
);

// --- AssignmentInput::status / positiveId ---
check(AssignmentInput::status(['status' => 'active']) === 'active', 'status: active accepted');
check(AssignmentInput::status(['status' => 'inactive']) === 'inactive', 'status: inactive accepted');
expectStatus(fn () => AssignmentInput::status(['status' => 'closed']), 422, ['status'], 'status: closed rejected');
expectStatus(fn () => AssignmentInput::status([]), 422, ['status'], 'status: missing rejected');
check(AssignmentInput::positiveId('۱۲') === 12, 'positiveId: Persian digits accepted');
check(AssignmentInput::positiveId('0') === null, 'positiveId: zero rejected');

// --- AssignmentUpload: MIME and size limits ---
$mb = 1024 * 1024;

check(AssignmentUpload::isAllowed(AssignmentUpload::KIND_ATTACHMENT, 'image/jpeg'), 'mime: attachment jpeg allowed');
check(AssignmentUpload::isAllowed(AssignmentUpload::KIND_ATTACHMENT, 'image/png'), 'mime: attachment png allowed');
check(AssignmentUpload::isAllowed(AssignmentUpload::KIND_ATTACHMENT, 'image/webp'), 'mime: attachment webp allowed');
check(!AssignmentUpload::isAllowed(AssignmentUpload::KIND_ATTACHMENT, 'application/pdf'), 'mime: attachment pdf rejected');
check(!AssignmentUpload::isAllowed(AssignmentUpload::KIND_ATTACHMENT, 'video/mp4'), 'mime: attachment video rejected');

foreach (
    ['application/pdf', 'image/jpeg', 'image/png', 'image/webp', 'video/mp4', 'video/webm', 'video/quicktime'] as $mime
) {
    check(AssignmentUpload::isAllowed(AssignmentUpload::KIND_SUBMISSION, $mime), "mime: submission {$mime} allowed");
}
check(!AssignmentUpload::isAllowed(AssignmentUpload::KIND_SUBMISSION, 'text/html'), 'mime: submission html rejected');
check(!AssignmentUpload::isAllowed(AssignmentUpload::KIND_SUBMISSION, 'application/zip'), 'mime: submission zip rejected');

check(AssignmentUpload::maxBytes(AssignmentUpload::KIND_ATTACHMENT, 'image/jpeg') === 5 * $mb, 'size: attachment image limit 5MB');
check(AssignmentUpload::maxBytes(AssignmentUpload::KIND_SUBMISSION, 'application/pdf') === 15 * $mb, 'size: submission pdf limit 15MB');
check(AssignmentUpload::maxBytes(AssignmentUpload::KIND_SUBMISSION, 'image/png') === 5 * $mb, 'size: submission image limit 5MB');
check(AssignmentUpload::maxBytes(AssignmentUpload::KIND_SUBMISSION, 'video/mp4') === 50 * $mb, 'size: submission video limit 50MB');
check(AssignmentUpload::maxBytes(AssignmentUpload::KIND_SUBMISSION, 'video/webm') === 50 * $mb, 'size: webm limit 50MB');
check(AssignmentUpload::maxBytes(AssignmentUpload::KIND_SUBMISSION, 'video/quicktime') === 50 * $mb, 'size: mov limit 50MB');
check(AssignmentUpload::extension(AssignmentUpload::KIND_SUBMISSION, 'video/quicktime') === 'mov', 'ext: mov mapped');
check(AssignmentUpload::extension(AssignmentUpload::KIND_SUBMISSION, 'application/pdf') === 'pdf', 'ext: pdf mapped');
check(AssignmentUpload::extension(AssignmentUpload::KIND_SUBMISSION, 'text/html') === null, 'ext: unknown mime null');

expectStatus(
    fn () => AssignmentUpload::assertMime(AssignmentUpload::KIND_ATTACHMENT, 'application/pdf'),
    415,
    ['attachments'],
    'mime: disallowed attachment throws 415'
);
expectStatus(
    fn () => AssignmentUpload::assertMime(AssignmentUpload::KIND_SUBMISSION, 'text/html'),
    415,
    ['files'],
    'mime: disallowed submission throws 415'
);

AssignmentUpload::assertSize(AssignmentUpload::KIND_ATTACHMENT, 'image/png', 5 * $mb);
check(true, 'size: attachment exactly 5MB accepted');
AssignmentUpload::assertSize(AssignmentUpload::KIND_SUBMISSION, 'application/pdf', 15 * $mb);
check(true, 'size: pdf exactly 15MB accepted');
AssignmentUpload::assertSize(AssignmentUpload::KIND_SUBMISSION, 'video/mp4', 50 * $mb);
check(true, 'size: video exactly 50MB accepted');
expectStatus(
    fn () => AssignmentUpload::assertSize(AssignmentUpload::KIND_ATTACHMENT, 'image/png', 5 * $mb + 1),
    413,
    ['attachments'],
    'size: attachment over 5MB throws 413'
);
expectStatus(
    fn () => AssignmentUpload::assertSize(AssignmentUpload::KIND_SUBMISSION, 'application/pdf', 15 * $mb + 1),
    413,
    ['files'],
    'size: pdf over 15MB throws 413'
);
expectStatus(
    fn () => AssignmentUpload::assertSize(AssignmentUpload::KIND_SUBMISSION, 'image/jpeg', 5 * $mb + 1),
    413,
    ['files'],
    'size: image over 5MB throws 413'
);
expectStatus(
    fn () => AssignmentUpload::assertSize(AssignmentUpload::KIND_SUBMISSION, 'video/mp4', 50 * $mb + 1),
    413,
    ['files'],
    'size: video over 50MB throws 413'
);

// --- AssignmentUpload: counts ---
AssignmentUpload::assertCount(10, AssignmentUpload::KIND_ATTACHMENT);
check(true, 'count: 10 attachments accepted');
expectStatus(
    fn () => AssignmentUpload::assertCount(11, AssignmentUpload::KIND_ATTACHMENT),
    422,
    ['attachments'],
    'count: 11 attachments rejected'
);
expectStatus(
    fn () => AssignmentUpload::assertCount(1, AssignmentUpload::KIND_ATTACHMENT, 10),
    422,
    ['attachments'],
    'count: adding beyond 10 attachments rejected'
);
AssignmentUpload::assertCount(5, AssignmentUpload::KIND_SUBMISSION);
check(true, 'count: 5 submission files accepted');
expectStatus(
    fn () => AssignmentUpload::assertCount(6, AssignmentUpload::KIND_SUBMISSION),
    422,
    ['files'],
    'count: 6 submission files rejected'
);

// --- AssignmentUpload: $_FILES normalization ---
check(AssignmentUpload::normalize(null) === [], 'normalize: null is empty');
check(
    AssignmentUpload::normalize([
        'name' => 'a.png',
        'type' => 'image/png',
        'tmp_name' => '/tmp/a',
        'error' => UPLOAD_ERR_NO_FILE,
        'size' => 0,
    ]) === [],
    'normalize: empty input skipped'
);
$single = AssignmentUpload::normalize([
    'name' => 'a.png',
    'type' => 'image/png',
    'tmp_name' => '/tmp/a',
    'error' => UPLOAD_ERR_OK,
    'size' => 10,
]);
check(count($single) === 1 && $single[0]['name'] === 'a.png', 'normalize: single file kept');
$multi = AssignmentUpload::normalize([
    'name' => ['a.png', 'b.jpg', ''],
    'type' => ['image/png', 'image/jpeg', ''],
    'tmp_name' => ['/tmp/a', '/tmp/b', ''],
    'error' => [UPLOAD_ERR_OK, UPLOAD_ERR_OK, UPLOAD_ERR_NO_FILE],
    'size' => [10, 20, 0],
]);
check(count($multi) === 2 && $multi[1]['name'] === 'b.jpg', 'normalize: list files kept and empty skipped');

expectStatus(
    fn () => AssignmentUpload::files(null, AssignmentUpload::KIND_SUBMISSION, true),
    422,
    ['files'],
    'files: empty submission list rejected'
);
expectStatus(
    fn () => AssignmentUpload::files(null, AssignmentUpload::KIND_ATTACHMENT, true),
    422,
    ['attachments'],
    'files: empty required attachment list rejected'
);
check(
    AssignmentUpload::files(null, AssignmentUpload::KIND_ATTACHMENT, false) === [],
    'files: optional attachment list allowed'
);

// --- AssignmentUpload: stored names and header filename ---
check(AssignmentUpload::sanitizeName('../../etc/passwd.png', 'png') === 'passwd.png', 'name: path traversal removed');
check(AssignmentUpload::sanitizeName('photo.JPEG', 'jpg') === 'photo.jpg', 'name: extension normalized');
check(AssignmentUpload::sanitizeName('report', 'pdf') === 'report.pdf', 'name: missing extension added');
check(AssignmentUpload::sanitizeName('', 'webp') === 'file.webp', 'name: empty name gets fallback');
check(AssignmentUpload::sanitizeName('a"b<c>.png', 'png') === 'a_b_c_.png', 'name: unsafe characters replaced');
check(
    str_ends_with(AssignmentUpload::sanitizeName('گزارش نهایی.pdf', 'pdf'), '.pdf'),
    'name: Persian file name kept with extension'
);

$headerName = AssignmentUpload::headerFilename('نیلوفر-final.pdf');
check(preg_match('/^[A-Za-z0-9._-]+$/', $headerName) === 1, 'download: header filename is ASCII safe');
check(str_ends_with($headerName, '.pdf'), 'download: header filename keeps extension');
check(
    preg_match('/^[A-Za-z0-9._-]+$/', AssignmentUpload::headerFilename('../../secret')) === 1,
    'download: header filename has no path separators'
);

// --- AssignmentUpload: private path safety ---
check(AssignmentUpload::diskPath(null) === null, 'path: null rejected');
check(AssignmentUpload::diskPath('public/uploads/a.png') === null, 'path: public path rejected');
check(
    AssignmentUpload::diskPath('storage/assignments/../../index.php') === null,
    'path: traversal outside private root rejected'
);
AssignmentUpload::deleteStored('storage/assignments/../../public/index.php');
check(is_file(BASE_PATH . '/public/index.php'), 'path: deleteStored never deletes outside private root');

// --- Static checks: migration and schema ---
$migration = (string) file_get_contents(BASE_PATH . '/database/migrations/2026_12_27_assignments.sql');
foreach (
    [
        'assignments',
        'assignment_attachments',
        'assignment_student_states',
        'assignment_submissions',
        'assignment_submission_files',
    ] as $table
) {
    check(str_contains($migration, "CREATE TABLE IF NOT EXISTS {$table}"), "migration: table {$table} created");
}
check(str_contains($migration, 'description TEXT NOT NULL'), 'migration: description is NOT NULL');
check(preg_match('/\b(DROP TABLE|ALTER TABLE|DELETE FROM|TRUNCATE|UPDATE\s+\w+\s+SET|INSERT INTO)\b/i', $migration) !== 1, 'migration: no destructive statement');

$schema = (string) file_get_contents(BASE_PATH . '/database/schema.sql');
foreach (
    [
        'assignments',
        'assignment_attachments',
        'assignment_student_states',
        'assignment_submissions',
        'assignment_submission_files',
    ] as $table
) {
    check(str_contains($schema, "CREATE TABLE IF NOT EXISTS {$table}"), "schema: table {$table} added");
}
check(str_contains($schema, 'description TEXT NOT NULL'), 'schema: description is NOT NULL');
check(
    strpos($schema, 'CREATE TABLE IF NOT EXISTS assignments') > strpos($schema, 'CREATE TABLE IF NOT EXISTS exam_answers'),
    'schema: new tables appended after existing tables'
);

// --- Static checks: routes ---
$routes = (string) file_get_contents(BASE_PATH . '/routes/api.php');
check(preg_match("#Router::post\('/api/admin/assignments'#", $routes) !== 1, 'routes: POST /api/admin/assignments absent');
check(str_contains($routes, "Router::post('/api/teacher/assignments'"), 'routes: teacher create present');
check(substr_count($routes, 'AssignmentController::class') === 28, 'routes: 28 assignment routes registered');
check(
    str_contains($routes, "Router::get('/api/files/submissions/{fileId}', [AssignmentController::class, 'downloadSubmissionFile'], [[AuthMiddleware::class, 'handle']])"),
    'routes: submission download is auth protected'
);
check(
    str_contains($routes, "Router::get('/api/files/attachments/{attachmentId}', [AssignmentController::class, 'downloadAttachment'], [[AuthMiddleware::class, 'handle']])"),
    'routes: attachment download is auth protected'
);

// --- Static checks: controller methods and response URLs ---
$teacherMethods = [
    'teacherIndex', 'teacherStore', 'teacherShow', 'teacherUpdate', 'teacherAddAttachments',
    'teacherDeleteAttachment', 'teacherStatus', 'teacherClose', 'teacherStatusView',
    'teacherStudentSubmissions', 'teacherReopen', 'teacherDestroy',
];
$studentMethods = ['studentIndex', 'studentSubmit', 'studentSubmissions'];
$adminMethods = [
    'adminIndex', 'adminShow', 'adminUpdate', 'adminAddAttachments', 'adminDeleteAttachment',
    'adminStatus', 'adminClose', 'adminStatusView', 'adminStudentSubmissions', 'adminReopen',
    'adminDestroy',
];
$downloadMethods = ['downloadSubmissionFile', 'downloadAttachment'];
$reflection = new ReflectionClass(Controllers\AssignmentController::class);

foreach (array_merge($teacherMethods, $studentMethods, $adminMethods, $downloadMethods) as $method) {
    check($reflection->hasMethod($method) && $reflection->getMethod($method)->isPublic(), "controller: {$method} exists");
}

$controller = (string) file_get_contents(BASE_PATH . '/Controllers/AssignmentController.php');
check(!str_contains($controller, 'POST /api/admin/assignments\''), 'controller: admin store absent');

$model = (string) file_get_contents(BASE_PATH . '/Models/Assignment.php');
check(str_contains($model, "return '/api/files/submissions/' . \$fileId;"), 'model: submission file_url uses protected endpoint');
check(str_contains($model, "return '/api/files/attachments/' . \$attachmentId;"), 'model: attachment file_url uses protected endpoint');
check(!str_contains($model, "'file_url' => \$row['file_url']"), 'model: disk path never returned as file_url');
check(str_contains($model, "'file_url' => self::submissionFileUrl(\$fileId),"), 'model: submission file rows use endpoint URL');
check(str_contains($model, "'file_url' => self::attachmentFileUrl(\$attachmentId),"), 'model: attachment rows use endpoint URL');

$controllerClosedCount = substr_count($controller, 'failClosed');
check($controllerClosedCount >= 4, 'controller: closed assignment operations rejected');
check(str_contains($controller, 'reopenState'), 'controller: reopen uses idempotent state helper');
check(str_contains($model, "IF(status = 'reopened'") || str_contains($model, "\$state['status'] === 'reopened'"), 'model: repeated reopen keeps reopened_at');

// --- Static checks: private storage location ---
$upload = (string) file_get_contents(BASE_PATH . '/Helpers/AssignmentUpload.php');
check(str_contains($upload, "BASE_PATH . '/storage/assignments'"), 'storage: files stored outside public root');
check(!str_contains($upload, '/public/uploads'), 'storage: public upload folder not used');

echo "\nPassed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
