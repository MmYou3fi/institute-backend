<?php

declare(strict_types=1);

// Database-free tests for the online exam feature.
// Run from the project root: php tools/exam-dbless-test.php

use Core\HttpException;
use Helpers\ExamInput;
use Helpers\JalaliDate;
use Models\Exam;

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

function expect422(callable $work, array $expectedKeys, string $name): void
{
    try {
        $work();
        check(false, $name . ' (no exception)');
    } catch (HttpException $exception) {
        $keys = array_keys($exception->getErrors());
        $ok = $exception->getStatusCode() === 422 && array_diff($expectedKeys, $keys) === [];
        check($ok, $name);
    }
}

function validHeader(array $override = []): array
{
    return array_merge([
        'class_id' => 12,
        'title' => 'آزمون پایان ترم',
        'description' => 'توضیح آزمون',
        'date' => '1405/10/05',
        'start_time' => '16:00',
        'end_time' => '17:30',
        'duration_minutes' => 45,
        'total_score' => 20,
    ], $override);
}

function validQuestions(): array
{
    return [
        [
            'question_text' => 'Which word is a synonym for rapid?',
            'question_type' => 'multiple_choice',
            'score' => 12,
            'sort_order' => 1,
            'options' => [
                ['option_text' => 'Slow', 'is_correct' => false, 'sort_order' => 1],
                ['option_text' => 'Quick', 'is_correct' => true, 'sort_order' => 2],
                ['option_text' => 'Heavy', 'is_correct' => false, 'sort_order' => 3],
                ['option_text' => 'Quiet', 'is_correct' => false, 'sort_order' => 4],
            ],
        ],
        [
            'question_text' => 'Present Perfect is used for a specific past time.',
            'question_type' => 'true_false',
            'score' => 8,
            'sort_order' => 2,
            'options' => [
                ['option_text' => 'درست', 'is_correct' => false, 'sort_order' => 1],
                ['option_text' => 'نادرست', 'is_correct' => true, 'sort_order' => 2],
            ],
        ],
    ];
}

// --- ExamInput::header ---
$header = ExamInput::header(validHeader());
$gregorian = JalaliDate::toGregorian('1405/10/05');
check($header['class_id'] === 12, 'header: class_id parsed');
check($header['start_at'] === $gregorian . ' 16:00:00', 'header: start_at built in Tehran time');
check($header['end_at'] === $gregorian . ' 17:30:00', 'header: end_at built in Tehran time');
check($header['total_score'] === 20.0, 'header: total_score numeric');
check($header['description'] === 'توضیح آزمون', 'header: description kept');

$persian = ExamInput::header(validHeader([
    'class_id' => '۱۲',
    'title' => '  آزمون   ویژه  ',
    'start_time' => '۸:۰۵',
    'end_time' => '۹:۳۰',
    'duration_minutes' => '۴۵',
    'total_score' => '۲۰.۵',
    'description' => '   ',
]));
check($persian['class_id'] === 12, 'header: Persian digits in class_id');
check($persian['title'] === 'آزمون ویژه', 'header: title normalized');
check($persian['start_at'] === $gregorian . ' 08:05:00', 'header: single digit time normalized');
check($persian['duration_minutes'] === 45, 'header: Persian digits in duration');
check($persian['total_score'] === 20.5, 'header: Persian digits in total_score');
check($persian['description'] === null, 'header: blank description becomes null');

expect422(fn () => ExamInput::header(validHeader(['end_time' => '16:00'])), ['end_time'], 'header: end_time equal to start_time rejected');
expect422(fn () => ExamInput::header(validHeader(['end_time' => '15:00'])), ['end_time'], 'header: end_time before start_time rejected');
expect422(fn () => ExamInput::header(validHeader(['date' => '1405/13/01'])), ['date'], 'header: invalid Jalali date rejected');
expect422(fn () => ExamInput::header(validHeader(['duration_minutes' => 0])), ['duration_minutes'], 'header: zero duration rejected');
expect422(fn () => ExamInput::header(validHeader(['total_score' => 0])), ['total_score'], 'header: zero total_score rejected');
expect422(fn () => ExamInput::header(validHeader(['title' => '   '])), ['title'], 'header: blank title rejected');
expect422(fn () => ExamInput::header(validHeader(['start_time' => '24:00'])), ['start_time'], 'header: invalid time rejected');
expect422(fn () => ExamInput::header(validHeader(['class_id' => 0])), ['class_id'], 'header: invalid class_id rejected');

// --- ExamInput::questions ---
$questions = ExamInput::questions(validQuestions(), 20.0);
check(count($questions) === 2, 'questions: two valid questions accepted');
check($questions[0]['options'][1]['is_correct'] === true, 'questions: is_correct parsed');
check($questions[0]['score'] === 12.0 && $questions[1]['score'] === 8.0, 'questions: scores parsed');

$exact = validQuestions();
$exact[0]['score'] = 10.5;
$exact[1]['score'] = 9.5;
$parsed = ExamInput::questions($exact, 20.0);
check(count($parsed) === 2, 'questions: decimal scores summing exactly to total_score accepted');

expect422(fn () => ExamInput::questions(validQuestions(), 21.0), ['questions'], 'questions: sum not equal total_score rejected');
expect422(fn () => ExamInput::questions(validQuestions(), 19.99), ['questions'], 'questions: sum above total_score rejected');

$fiveOptions = validQuestions();
$fiveOptions[0]['options'][] = ['option_text' => 'Extra', 'is_correct' => false];
expect422(fn () => ExamInput::questions($fiveOptions, 20.0), ['questions.0.options'], 'questions: multiple_choice with 5 options rejected');

$noCorrect = validQuestions();
$noCorrect[0]['options'][1]['is_correct'] = false;
expect422(fn () => ExamInput::questions($noCorrect, 20.0), ['questions.0.options'], 'questions: no correct option rejected');

$twoCorrect = validQuestions();
$twoCorrect[0]['options'][0]['is_correct'] = true;
expect422(fn () => ExamInput::questions($twoCorrect, 20.0), ['questions.0.options'], 'questions: two correct options rejected');

$threeTrueFalse = validQuestions();
$threeTrueFalse[1]['options'][] = ['option_text' => 'Maybe', 'is_correct' => false];
expect422(fn () => ExamInput::questions($threeTrueFalse, 20.0), ['questions.1.options'], 'questions: true_false with 3 options rejected');

$empty = validQuestions();
$empty[0]['question_text'] = '  ';
expect422(fn () => ExamInput::questions($empty, 20.0), ['questions.0.question_text'], 'questions: blank question_text rejected');

$zeroScore = validQuestions();
$zeroScore[0]['score'] = 0;
expect422(fn () => ExamInput::questions($zeroScore, 20.0), ['questions.0.score'], 'questions: zero question score rejected');

$badType = validQuestions();
$badType[0]['question_type'] = 'essay';
expect422(fn () => ExamInput::questions($badType, 20.0), ['questions.0.question_type'], 'questions: invalid question_type rejected');

$dupQuestion = validQuestions();
$dupQuestion[0]['question_id'] = 5;
$dupQuestion[1]['question_id'] = 5;
expect422(fn () => ExamInput::questions($dupQuestion, 20.0), ['questions.1.question_id'], 'questions: duplicate question_id rejected');

$dupOption = validQuestions();
$dupOption[0]['options'][0]['option_id'] = 7;
$dupOption[0]['options'][1]['option_id'] = 7;
expect422(fn () => ExamInput::questions($dupOption, 20.0), ['questions.0.options.1.option_id'], 'questions: duplicate option_id rejected');

expect422(fn () => ExamInput::questions([], 20.0), ['questions'], 'questions: empty list rejected');
expect422(fn () => ExamInput::questions('x', 20.0), ['questions'], 'questions: non-list rejected');

$withIds = validQuestions();
$withIds[0]['question_id'] = 100;
$withIds[0]['options'][0]['option_id'] = 1000;
$withIds[0]['options'][1]['option_id'] = 1001;
$parsedIds = ExamInput::questions($withIds, 20.0);
check($parsedIds[0]['question_id'] === 100 && $parsedIds[0]['options'][1]['option_id'] === 1001, 'questions: existing ids kept');

// --- ExamInput::answer / status / extendMinutes ---
$answer = ExamInput::answer(['question_id' => '3', 'selected_option_id' => '11']);
check($answer === ['question_id' => 3, 'selected_option_id' => 11], 'answer: ids parsed');
expect422(fn () => ExamInput::answer(['question_id' => 0, 'selected_option_id' => null]), ['question_id', 'selected_option_id'], 'answer: invalid ids rejected');

check(ExamInput::status(['status' => 'published']) === 'published', 'status: published accepted');
check(ExamInput::status(['status' => 'draft']) === 'draft', 'status: draft accepted');
expect422(fn () => ExamInput::status(['status' => 'closed']), ['status'], 'status: closed rejected');
expect422(fn () => ExamInput::status([]), ['status'], 'status: missing rejected');

check(ExamInput::extendMinutes([]) === null, 'extend: missing is null');
check(ExamInput::extendMinutes(['extend_minutes' => null]) === null, 'extend: null is null');
check(ExamInput::extendMinutes(['extend_minutes' => '۱۵']) === 15, 'extend: Persian digits accepted');
expect422(fn () => ExamInput::extendMinutes(['extend_minutes' => 0]), ['extend_minutes'], 'extend: zero rejected');
expect422(fn () => ExamInput::extendMinutes(['extend_minutes' => -5]), ['extend_minutes'], 'extend: negative rejected');
expect422(fn () => ExamInput::extendMinutes(['extend_minutes' => 'abc']), ['extend_minutes'], 'extend: non numeric rejected');

// --- Exam::remainingSeconds ---
$tz = new DateTimeZone('Asia/Tehran');
$now = new DateTimeImmutable('2026-12-20 10:10:00', $tz);
check(
    Exam::remainingSeconds('2026-12-20 10:00:00', '2026-12-20 12:00:00', 45, $now) === 2100,
    'timer: duration cap used when exam end is later'
);
check(
    Exam::remainingSeconds('2026-12-20 11:40:00', '2026-12-20 12:00:00', 45, new DateTimeImmutable('2026-12-20 11:50:00', $tz)) === 600,
    'timer: exam end_at cap used when it is earlier'
);
check(
    Exam::remainingSeconds('2026-12-20 09:00:00', '2026-12-20 12:00:00', 45, $now) === 0,
    'timer: expired returns zero'
);
check(
    Exam::remainingSeconds('2026-12-20 10:00:00', '2026-12-20 12:00:00', 10, $now) === 0,
    'timer: exact deadline returns zero'
);

// --- Exam::reactivatedStart ---
$start = '2026-12-20 09:00:00';
$end = '2026-12-20 12:00:00';
$now = new DateTimeImmutable('2026-12-20 10:15:00', $tz);
$newStart = Exam::reactivatedStart($start, 45, $end, 15, $now);
check(
    Exam::remainingSeconds($newStart, $end, 45, $now) === 900,
    'reactivate: expired attempt gets exactly extend_minutes'
);

$nowRunning = new DateTimeImmutable('2026-12-20 09:25:00', $tz);
$newRunning = Exam::reactivatedStart($start, 45, $end, 15, $nowRunning);
check(
    Exam::remainingSeconds($newRunning, $end, 45, $nowRunning) === 2100,
    'reactivate: running attempt keeps current remaining and adds extend_minutes'
);

$endSoon = '2026-12-20 09:50:00';
$nowCapped = new DateTimeImmutable('2026-12-20 09:40:00', $tz);
$newCapped = Exam::reactivatedStart($start, 45, $endSoon, 30, $nowCapped);
check(
    Exam::remainingSeconds($newCapped, $endSoon, 45, $nowCapped) === 600,
    'reactivate: extension is capped by exams.end_at'
);

$noChange = Exam::reactivatedStart($start, 45, '2026-12-20 09:00:00', 15, $now);
check($noChange === $start, 'reactivate: past exams.end_at keeps started_at unchanged');

$nowCappedAlready = new DateTimeImmutable('2026-12-20 09:20:00', $tz);
$alreadyCapped = Exam::reactivatedStart($start, 60, '2026-12-20 09:30:00', 15, $nowCappedAlready);
check($alreadyCapped === $start, 'reactivate: no change when exam end cap already limits remaining');

check(
    Exam::reactivatedStart('2026-12-20 10:15:00', 45, $end, 0, $now) === '2026-12-20 10:15:00',
    'reactivate: zero extend changes nothing'
);

// --- Exam::shapeAttemptHistory (v1.1) ---
$historyQuestions = [
    [
        'question_id' => 1, 'question_text' => 'Q1', 'question_type' => 'multiple_choice',
        'score' => 5, 'sort_order' => 1,
        'options' => [
            ['option_id' => 11, 'option_text' => 'A', 'is_correct' => true, 'sort_order' => 1],
            ['option_id' => 12, 'option_text' => 'B', 'is_correct' => false, 'sort_order' => 2],
        ],
    ],
    [
        'question_id' => 2, 'question_text' => 'Q2', 'question_type' => 'true_false',
        'score' => 5, 'sort_order' => 2,
        'options' => [
            ['option_id' => 21, 'option_text' => 'درست', 'is_correct' => true, 'sort_order' => 1],
            ['option_id' => 22, 'option_text' => 'نادرست', 'is_correct' => false, 'sort_order' => 2],
        ],
    ],
    [
        'question_id' => 3, 'question_text' => 'Q3', 'question_type' => 'true_false',
        'score' => 5, 'sort_order' => 3,
        'options' => [
            ['option_id' => 31, 'option_text' => 'درست', 'is_correct' => true, 'sort_order' => 1],
            ['option_id' => 32, 'option_text' => 'نادرست', 'is_correct' => false, 'sort_order' => 2],
        ],
    ],
];
$historyAttempts = [
    [
        'attempt_id' => 7009, 'attempt_no' => 2, 'is_latest' => 1, 'status' => 'completed',
        'started_at' => '2026-12-20 16:50:00', 'submitted_at' => '2026-12-20 17:12:00',
        'auto_score' => '10.00', 'final_score' => '10.00',
    ],
    [
        'attempt_id' => 7004, 'attempt_no' => 1, 'is_latest' => 0, 'status' => 'completed',
        'started_at' => '2026-12-20 16:04:00', 'submitted_at' => '2026-12-20 16:28:00',
        'auto_score' => '5.00', 'final_score' => null,
    ],
];
$historyAnswers = [
    7009 => [
        1 => ['attempt_id' => 7009, 'question_id' => 1, 'selected_option_id' => 11, 'is_correct' => 1, 'earned_score' => '5.00'],
        2 => ['attempt_id' => 7009, 'question_id' => 2, 'selected_option_id' => 22, 'is_correct' => 0, 'earned_score' => '0.00'],
    ],
    7004 => [
        1 => ['attempt_id' => 7004, 'question_id' => 1, 'selected_option_id' => 12, 'is_correct' => 0, 'earned_score' => '0.00'],
    ],
];
$shaped = Exam::shapeAttemptHistory($historyAttempts, $historyQuestions, $historyAnswers);

check(count($shaped) === 2, 'history: both versions returned');
check($shaped[0]['attempt_id'] === 7009 && $shaped[0]['attempt_no'] === 2, 'history: attempt 2 metadata');
check($shaped[0]['is_latest'] === true && $shaped[1]['is_latest'] === false, 'history: is_latest flag per version');
check($shaped[0]['started_at'] === '2026-12-20T16:50:00+03:30', 'history: started_at ISO with Tehran offset');
check($shaped[0]['submitted_at'] === '2026-12-20T17:12:00+03:30', 'history: submitted_at ISO with Tehran offset');
check($shaped[1]['final_score'] === null, 'history: null final_score stays null');
check($shaped[0]['summary'] === ['total_questions' => 3, 'correct_count' => 1, 'wrong_count' => 1, 'unanswered_count' => 1], 'history: summary counts');
check($shaped[0]['answers'][0]['result_status'] === 'correct', 'history: correct answer marked');
check($shaped[0]['answers'][0]['is_correct'] === true && $shaped[0]['answers'][0]['earned_score'] === 5, 'history: correct answer score');
check($shaped[0]['answers'][0]['correct_option_id'] === 11 && $shaped[0]['answers'][0]['selected_option_id'] === 11, 'history: correct and selected option ids');
check($shaped[0]['answers'][0]['options'][0]['is_selected'] === true && $shaped[0]['answers'][0]['options'][0]['is_correct'] === true, 'history: option flags');
check($shaped[0]['answers'][1]['result_status'] === 'wrong' && $shaped[0]['answers'][1]['earned_score'] === 0, 'history: wrong answer marked');
check($shaped[0]['answers'][1]['selected_option_id'] === 22 && $shaped[0]['answers'][1]['correct_option_id'] === 21, 'history: wrong answer option ids');
check($shaped[0]['answers'][2]['result_status'] === 'unanswered', 'history: missing answer is unanswered');
check($shaped[0]['answers'][2]['selected_option_id'] === null && $shaped[0]['answers'][2]['is_correct'] === false, 'history: unanswered flags');
check($shaped[0]['answers'][2]['earned_score'] === 0, 'history: unanswered earns zero');
check($shaped[0]['answers'][2]['options'][0]['is_selected'] === false, 'history: no option selected when unanswered');
check($shaped[1]['summary'] === ['total_questions' => 3, 'correct_count' => 0, 'wrong_count' => 1, 'unanswered_count' => 2], 'history: version 1 uses only its own answers');

// --- Static / security checks ---
$migration = (string) file_get_contents(BASE_PATH . '/database/migrations/2026_12_20_online_exams.sql');
foreach (['exams', 'exam_questions', 'exam_options', 'exam_attempts', 'exam_answers'] as $table) {
    check(str_contains($migration, "CREATE TABLE IF NOT EXISTS {$table}"), "migration: table {$table} created");
}
check(preg_match('/\b(DROP TABLE|ALTER TABLE|DELETE FROM|TRUNCATE|UPDATE\s+\w+\s+SET|INSERT INTO)\b/i', $migration) !== 1, 'migration: no destructive statement');

$schema = (string) file_get_contents(BASE_PATH . '/database/schema.sql');
foreach (['exams', 'exam_questions', 'exam_options', 'exam_attempts', 'exam_answers'] as $table) {
    check(str_contains($schema, "CREATE TABLE IF NOT EXISTS {$table}"), "schema: table {$table} added");
}

$routes = (string) file_get_contents(BASE_PATH . '/routes/api.php');
check(preg_match("#Router::post\\('/api/admin/exams'#", $routes) !== 1, 'routes: POST /api/admin/exams absent');
check(str_contains($routes, "Router::post('/api/teacher/exams'"), 'routes: teacher create present');
check(substr_count($routes, "ExamController::class") === 28, 'routes: 28 online exam routes registered');
check(str_contains($routes, "Router::get('/api/teacher/exams/{examId}/students/{cId}/attempts', [ExamController::class, 'teacherStudentAttempts'], \$teacherAccess);"), 'routes: teacher attempts route present');
check(str_contains($routes, "Router::get('/api/admin/exams/{examId}/students/{cId}/attempts', [ExamController::class, 'adminStudentAttempts'], \$admin);"), 'routes: admin attempts route present');

$v11Migration = (string) file_get_contents(BASE_PATH . '/database/migrations/2026_12_29_online_exam_attempt_versions.sql');
foreach (['attempt_no', 'is_latest', 'retake_allowed', 'reopened_at'] as $column) {
    check(str_contains($v11Migration, 'ADD COLUMN ' . $column), "migration v1.1: column {$column} added");
}
check(str_contains($v11Migration, 'uq_exam_attempts_exam_cid_no (exam_id, c_id, attempt_no)'), 'migration v1.1: new unique key');
check(str_contains($v11Migration, 'idx_exam_attempts_exam_cid_latest (exam_id, c_id, is_latest)'), 'migration v1.1: latest index');
check(str_contains($v11Migration, 'chk_exam_attempts_no CHECK (attempt_no >= 1)'), 'migration v1.1: attempt_no check');
check(preg_match('/\b(DROP TABLE|DELETE FROM|TRUNCATE|INSERT INTO)\b/i', $v11Migration) !== 1, 'migration v1.1: no destructive statement');
check(!str_contains($v11Migration, 'CREATE TABLE'), 'migration v1.1: no new table');
foreach (['attempt_no', 'is_latest', 'retake_allowed', 'reopened_at', 'chk_exam_attempts_no'] as $token) {
    check(str_contains($schema, $token), "schema: exam_attempts has {$token}");
}
check(str_contains($schema, 'UNIQUE KEY uq_exam_attempts_exam_cid_no (exam_id, c_id, attempt_no)'), 'schema: versioned unique key');
check(!str_contains($schema, 'uq_exam_attempts_exam_enrollment'), 'schema: old unique key removed');

$controller = (string) file_get_contents(BASE_PATH . '/Controllers/ExamController.php');
$studentPart = substr(
    $controller,
    strpos($controller, '// Student panel') ?: 0,
    (strpos($controller, '// Admin panel') ?: strlen($controller)) - (strpos($controller, '// Student panel') ?: 0)
);
check(!str_contains($studentPart, "'is_correct' =>"), 'security: student responses have no is_correct key');
check(!str_contains($studentPart, "'earned_score'"), 'security: student responses have no earned_score');

$model = (string) file_get_contents(BASE_PATH . '/Models/Exam.php');
$studentQuestionsStart = strpos($model, 'public static function studentQuestions');
$studentQuestionsBody = $studentQuestionsStart === false ? '' : substr($model, $studentQuestionsStart, 2200);
check(!str_contains($studentQuestionsBody, 'is_correct'), 'security: studentQuestions query has no is_correct');
check(!str_contains($studentQuestionsBody, 'earned_score'), 'security: studentQuestions query has no earned_score');

// --- v1.1 model checks ---
check(str_contains($model, 'public static function allowRetake'), 'model v1.1: allowRetake exists');
check(str_contains($model, 'public static function archiveAttempt'), 'model v1.1: archiveAttempt exists');
check(str_contains($model, 'public static function attemptHistory'), 'model v1.1: attemptHistory exists');
check(str_contains($model, 'public static function shapeAttemptHistory'), 'model v1.1: shapeAttemptHistory exists');
check(str_contains($model, 'ea.is_latest = 1'), 'model v1.1: queries filter latest attempt');
check(str_contains($model, 'retake_allowed = 1, reopened_at = :now'), 'model v1.1: reactivate only sets retake permission');
check(!str_contains($model, 'final_score = NULL'), 'model v1.1: reactivate does not reset scores');
check(str_contains($model, 'is_latest = 0, retake_allowed = 0'), 'model v1.1: new attempt archives the old one');
$allowRetakeStart = strpos($model, 'public static function allowRetake');
$allowRetakeBody = $allowRetakeStart === false ? '' : substr($model, $allowRetakeStart, 400);
check(!str_contains($allowRetakeBody, 'status =') && !str_contains($allowRetakeBody, 'auto_score'), 'model v1.1: allowRetake leaves status and scores untouched');

// The latest-attempt join must exist in the close transfer and score views.
check(substr_count($model, 'AND ea.is_latest = 1') >= 2, 'model v1.1: score transfer and status use latest attempt');

$teacherMethods = [
    'teacherIndex', 'teacherStore', 'teacherShow', 'teacherUpdate', 'teacherQuestions',
    'teacherSaveQuestions', 'teacherStatus', 'teacherClose', 'teacherStatusView',
    'teacherReactivate', 'teacherStudentAttempts', 'teacherDestroy',
];
$studentMethods = ['studentIndex', 'studentStart', 'studentAnswer', 'studentExit', 'studentSubmit'];
$adminMethods = [
    'adminIndex', 'adminShow', 'adminUpdate', 'adminQuestions', 'adminSaveQuestions',
    'adminStatus', 'adminClose', 'adminStatusView', 'adminReactivate', 'adminStudentAttempts', 'adminDestroy',
];
$reflection = new ReflectionClass(Controllers\ExamController::class);
foreach (array_merge($teacherMethods, $studentMethods, $adminMethods) as $method) {
    check($reflection->hasMethod($method) && $reflection->getMethod($method)->isPublic(), "controller: {$method} exists");
}

echo "\nPassed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
