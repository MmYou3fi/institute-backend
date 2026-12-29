<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\HttpException;
use Core\Request;
use Core\Response;
use DateTimeImmutable;
use DateTimeZone;
use Helpers\ExamInput;
use Helpers\JalaliDate;
use Helpers\Pagination;
use Helpers\Validator;
use Models\Exam;
use Models\Score;
use PDOException;
use Throwable;

final class ExamController
{
    // ------------------------------------------------------------------
    // Teacher panel
    // ------------------------------------------------------------------

    public static function teacherIndex(Request $request): void
    {
        $teacherId = self::userId($request);

        Response::success([
            'courses' => Exam::teacherCourses($teacherId),
            'exams' => Exam::teacherExams($teacherId, self::search($request)),
        ], 'لیست آزمون‌های مدرس');
    }

    public static function teacherStore(Request $request): void
    {
        $teacherId = self::userId($request);
        $body = $request->body();
        $header = ExamInput::header($body);
        $classId = (int) $header['class_id'];

        $class = Score::classRow($classId);

        if ($class === null) {
            throw new HttpException('دوره یافت نشد', 404);
        }

        if ((int) $class['user_id'] !== $teacherId) {
            throw new HttpException('شما اجازه‌ی دسترسی به این دوره را ندارید', 403);
        }

        $questions = ExamInput::questions($body['questions'] ?? null, (float) $header['total_score']);

        $examId = self::transaction(function () use ($classId, $teacherId, $header, $questions): int {
            $lockedClass = Score::classRow($classId, true);

            if ($lockedClass === null) {
                throw new HttpException('دوره یافت نشد', 404);
            }

            if ((int) $lockedClass['user_id'] !== $teacherId) {
                throw new HttpException('شما اجازه‌ی دسترسی به این دوره را ندارید', 403);
            }

            $examId = Exam::create($header);

            foreach ($questions as $question) {
                $questionId = Exam::insertQuestion($examId, $question);

                foreach ($question['options'] as $option) {
                    Exam::insertOption($questionId, $option);
                }
            }

            return $examId;
        });

        Response::success([
            'exam_id' => $examId,
            'status' => 'draft',
            'questions_count' => count($questions),
            'title' => $header['title'],
        ], 'آزمون جدید با موفقیت ثبت شد', 201);
    }

    public static function teacherShow(Request $request, string $examId): void
    {
        $id = Validator::id($examId);
        $row = Exam::row($id) ?? throw new HttpException('آزمون یافت نشد', 404);
        self::assertOwned($row, self::userId($request));

        Response::success(Exam::shape($row, false), 'اطلاعات آزمون');
    }

    public static function teacherUpdate(Request $request, string $examId): void
    {
        self::updateExam($request, $examId, self::userId($request));
    }

    public static function adminUpdate(Request $request, string $examId): void
    {
        self::updateExam($request, $examId, null);
    }

    public static function teacherQuestions(Request $request, string $examId): void
    {
        self::showQuestions($examId, self::userId($request));
    }

    public static function adminQuestions(Request $request, string $examId): void
    {
        self::showQuestions($examId, null);
    }

    public static function teacherSaveQuestions(Request $request, string $examId): void
    {
        self::saveQuestions($request, $examId, self::userId($request));
    }

    public static function adminSaveQuestions(Request $request, string $examId): void
    {
        self::saveQuestions($request, $examId, null);
    }

    public static function teacherStatus(Request $request, string $examId): void
    {
        self::setStatus($request, $examId, self::userId($request));
    }

    public static function adminStatus(Request $request, string $examId): void
    {
        self::setStatus($request, $examId, null);
    }

    public static function teacherClose(Request $request, string $examId): void
    {
        self::closeExam($examId, self::userId($request));
    }

    public static function adminClose(Request $request, string $examId): void
    {
        self::closeExam($examId, null);
    }

    public static function teacherStatusView(Request $request, string $examId): void
    {
        self::showStatus($examId, self::userId($request));
    }

    public static function adminStatusView(Request $request, string $examId): void
    {
        self::showStatus($examId, null);
    }

    public static function teacherReactivate(Request $request, string $examId, string $attemptId): void
    {
        self::reactivate($request, $examId, $attemptId, self::userId($request));
    }

    public static function adminReactivate(Request $request, string $examId, string $attemptId): void
    {
        self::reactivate($request, $examId, $attemptId, null);
    }

    public static function teacherStudentAttempts(Request $request, string $examId, string $cId): void
    {
        self::showStudentAttempts($request, $examId, $cId, self::userId($request));
    }

    public static function adminStudentAttempts(Request $request, string $examId, string $cId): void
    {
        self::showStudentAttempts($request, $examId, $cId, null);
    }

    public static function teacherDestroy(Request $request, string $examId): void
    {
        self::destroyExam($examId, self::userId($request));
    }

    public static function adminDestroy(Request $request, string $examId): void
    {
        self::destroyExam($examId, null);
    }

    // ------------------------------------------------------------------
    // Shared teacher/admin operations
    // ------------------------------------------------------------------

    private static function updateExam(Request $request, string $examIdArg, ?int $teacherId): void
    {
        $id = Validator::id($examIdArg);
        $row = Exam::row($id) ?? throw new HttpException('آزمون یافت نشد', 404);

        if ($teacherId !== null) {
            self::assertOwned($row, $teacherId);
        }

        $body = $request->body();
        $merged = [
            'class_id' => (int) $row['class_id'],
            'title' => $row['title'],
            'description' => $row['description'],
            'date' => JalaliDate::fromGregorian(substr((string) $row['start_at'], 0, 10)),
            'start_time' => substr((string) $row['start_at'], 11, 5),
            'end_time' => substr((string) $row['end_at'], 11, 5),
            'duration_minutes' => (int) $row['duration_minutes'],
            'total_score' => Score::num($row['total_score']),
        ];

        foreach (array_keys($merged) as $key) {
            if (array_key_exists($key, $body)) {
                $merged[$key] = $body[$key];
            }
        }

        $header = ExamInput::header($merged);

        if ((int) $header['class_id'] !== (int) $row['class_id']) {
            self::assertClassAccess((int) $header['class_id'], $teacherId);
        }

        self::transaction(function () use ($id, $teacherId, $header): void {
            $locked = Exam::lock($id) ?? throw new HttpException('آزمون یافت نشد', 404);
            self::assertLockedOwned($locked, $teacherId);

            $classChanged = (int) $header['class_id'] !== (int) $locked['class_id'];
            $totalChanged = self::cents((float) $header['total_score'])
                !== self::cents((float) $locked['total_score']);

            if ((string) $locked['status'] === 'closed') {
                if ($classChanged) {
                    throw new HttpException('تغییر دوره‌ی آزمون اتمام‌یافته مجاز نیست', 409, [
                        'class_id' => 'آزمون اتمام‌یافته قابل انتقال به دوره‌ی دیگر نیست',
                    ]);
                }

                if ($totalChanged) {
                    throw new HttpException('تغییر نمره‌ی کل آزمون اتمام‌یافته مجاز نیست', 409, [
                        'total_score' => 'آزمون اتمام‌یافته قابل تغییر نمره‌ی کل نیست',
                    ]);
                }
            }

            if ($classChanged) {
                self::assertClassAccess((int) $header['class_id'], $teacherId);
            }

            if (self::cents(Exam::questionScoreSum($id)) !== self::cents((float) $header['total_score'])) {
                throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                    'total_score' => 'مجموع نمرات سؤالات باید دقیقاً برابر نمره‌ی کل آزمون باشد',
                ]);
            }

            Exam::update($id, $header);
        });

        $fresh = Exam::row($id) ?? throw new HttpException('آزمون یافت نشد', 404);

        Response::success(Exam::shape($fresh, $teacherId === null), 'اطلاعات آزمون ویرایش شد');
    }

    private static function showQuestions(string $examIdArg, ?int $teacherId): void
    {
        $id = Validator::id($examIdArg);
        $row = Exam::row($id) ?? throw new HttpException('آزمون یافت نشد', 404);

        if ($teacherId !== null) {
            self::assertOwned($row, $teacherId);
        }

        $questions = Exam::questionsWithOptions($id);

        Response::success([
            'exam_id' => $id,
            'questions' => $questions,
            'questions_count' => count($questions),
        ], 'لیست سوالات آزمون');
    }

    private static function saveQuestions(Request $request, string $examIdArg, ?int $teacherId): void
    {
        $id = Validator::id($examIdArg);
        $row = Exam::row($id) ?? throw new HttpException('آزمون یافت نشد', 404);

        if ($teacherId !== null) {
            self::assertOwned($row, $teacherId);
        }

        self::assertQuestionsEditable($row);

        $body = $request->body();
        $questions = ExamInput::questions($body['questions'] ?? null, (float) $row['total_score']);

        self::transaction(function () use ($id, $teacherId, $questions): void {
            $locked = Exam::lock($id) ?? throw new HttpException('آزمون یافت نشد', 404);
            self::assertLockedOwned($locked, $teacherId);
            self::assertQuestionsEditable($locked);

            Exam::syncQuestions($id, $questions);
        });

        $saved = Exam::questionsWithOptions($id);

        Response::success([
            'exam_id' => $id,
            'questions' => $saved,
            'questions_count' => count($saved),
        ], 'سوالات آزمون ذخیره شد');
    }

    private static function assertQuestionsEditable(array $exam): void
    {
        if ((string) $exam['status'] === 'closed') {
            throw new HttpException('ویرایش سوالات آزمون اتمام‌یافته مجاز نیست', 409, [
                'status' => 'آزمون اتمام‌یافته قابل ویرایش نیست',
            ]);
        }
    }

    private static function setStatus(Request $request, string $examIdArg, ?int $teacherId): void
    {
        $id = Validator::id($examIdArg);
        $row = Exam::row($id) ?? throw new HttpException('آزمون یافت نشد', 404);

        if ($teacherId !== null) {
            self::assertOwned($row, $teacherId);
        }

        $status = ExamInput::status($request->body());

        $result = self::transaction(function () use ($id, $teacherId, $status): array {
            $locked = Exam::lock($id) ?? throw new HttpException('آزمون یافت نشد', 404);
            self::assertLockedOwned($locked, $teacherId);

            if ((string) $locked['status'] === 'closed') {
                throw new HttpException('آزمون اتمام‌یافته قابل فعال‌سازی یا غیرفعال‌سازی مجدد نیست', 409, [
                    'status' => 'وضعیت آزمون اتمام‌یافته قابل تغییر نیست',
                ]);
            }

            if ($status === 'published' && Exam::questionCount($id) === 0) {
                throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                    'questions' => 'برای فعال‌سازی آزمون باید حداقل یک سوال ثبت شود',
                ]);
            }

            Exam::setStatus($id, $status);

            return [
                'exam_id' => $id,
                'status' => $status,
                'can_toggle_status' => true,
            ];
        });

        Response::success($result, 'وضعیت آزمون به‌روزرسانی شد');
    }

    private static function closeExam(string $examIdArg, ?int $teacherId): void
    {
        $id = Validator::id($examIdArg);

        $result = self::transaction(function () use ($id, $teacherId): array {
            $locked = Exam::lock($id) ?? throw new HttpException('آزمون یافت نشد', 404);

            $class = Score::classRow((int) $locked['class_id']);

            if ($class === null) {
                throw new HttpException('دوره یافت نشد', 404);
            }

            if ($teacherId !== null && (int) $class['user_id'] !== $teacherId) {
                throw new HttpException('شما اجازه‌ی دسترسی به این آزمون را ندارید', 403);
            }

            if ((string) $locked['status'] === 'closed' || $locked['score_id'] !== null) {
                throw new HttpException('این آزمون قبلاً اتمام یافته است', 409, [
                    'status' => 'آزمون اتمام‌یافته قابل اتمام مجدد نیست',
                ]);
            }

            $classId = (int) $locked['class_id'];
            $now = self::now();

            Exam::completeInProgressAttempts($id, $now);

            $assessmentId = Score::insertAssessment($classId, [
                'title' => $locked['title'],
                'max_score' => (float) $locked['total_score'],
                'date' => substr((string) $locked['start_at'], 0, 10),
                'note' => 'ثبت خودکار از آزمون آنلاین «' . $locked['title'] . '»',
            ]);

            $scores = Exam::scoresForClass($id, $classId, (float) $locked['total_score']);

            if ($scores !== []) {
                Score::insertScores($assessmentId, $classId, $scores);
            }

            Score::recalc($assessmentId);
            Exam::markClosed($id, $assessmentId);

            $assessment = Score::assessmentRow($assessmentId);

            return [
                'exam_id' => $id,
                'status' => 'closed',
                'score_id' => $assessmentId,
                'can_toggle_status' => false,
                'transferred_students_count' => count($scores),
                'average' => Score::num($assessment['average'] ?? 0),
                'highest_score' => Score::num($assessment['highest_score'] ?? 0),
            ];
        });

        Response::success($result, 'آزمون اتمام یافت و نمرات با موفقیت در بخش نمرات ثبت شدند');
    }

    private static function showStatus(string $examIdArg, ?int $teacherId): void
    {
        $id = Validator::id($examIdArg);
        $row = Exam::row($id) ?? throw new HttpException('آزمون یافت نشد', 404);

        if ($teacherId !== null) {
            self::assertOwned($row, $teacherId);
        }

        Response::success(Exam::statusView($row), 'وضعیت شرکت‌کنندگان آزمون');
    }

    private static function showStudentAttempts(
        Request $request,
        string $examIdArg,
        string $cIdArg,
        ?int $teacherId
    ): void {
        $id = Validator::id($examIdArg);
        $cId = Validator::id($cIdArg);
        $row = Exam::row($id) ?? throw new HttpException('آزمون یافت نشد', 404);

        if ($teacherId !== null) {
            self::assertOwned($row, $teacherId);
        }

        $includeExited = self::includeExited($request);
        $student = Exam::enrollmentRow($cId);

        if ($student === null || (int) $student['class_id'] !== (int) $row['class_id']) {
            throw new HttpException('زبان‌آموز در این آزمون یافت نشد', 404);
        }

        Response::success([
            'exam' => [
                'exam_id' => $id,
                'title' => $row['title'],
                'course_title' => $row['course_title'],
                'total_score' => Score::num($row['total_score']),
                'status' => (string) $row['status'],
            ],
            'student' => [
                'c_id' => (int) $student['c_id'],
                'user_id' => (int) $student['user_id'],
                'fullname' => $student['fullname'],
                'national_code' => $student['national_code'],
            ],
            'attempts' => Exam::attemptHistory($id, $cId, $includeExited),
        ], 'تاریخچه تلاش‌ها و پاسخ‌های زبان‌آموز');
    }

    private static function includeExited(Request $request): bool
    {
        $value = $request->query('include_exited');

        if ($value === null || $value === '') {
            return false;
        }

        if (in_array($value, ['1', 1, true], true)) {
            return true;
        }

        if (in_array($value, ['0', 0, false], true)) {
            return false;
        }

        throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
            'include_exited' => 'مقدار include_exited باید 0 یا 1 باشد',
        ]);
    }

    private static function reactivate(
        Request $request,
        string $examIdArg,
        string $attemptIdArg,
        ?int $teacherId
    ): void {
        $id = Validator::id($examIdArg);
        $attemptId = Validator::id($attemptIdArg);

        $row = Exam::row($id) ?? throw new HttpException('آزمون یافت نشد', 404);

        if ($teacherId !== null) {
            self::assertOwned($row, $teacherId);
        }

        $result = self::transaction(function () use ($id, $attemptId, $teacherId): array {
            $locked = Exam::lock($id) ?? throw new HttpException('آزمون یافت نشد', 404);
            self::assertLockedOwned($locked, $teacherId);

            if ((string) $locked['status'] === 'closed') {
                throw new HttpException('آزمون اتمام‌یافته قابل فعال‌سازی مجدد نیست', 409, [
                    'status' => 'آزمون اتمام‌یافته قابل فعال‌سازی مجدد نیست',
                ]);
            }

            $attempt = Exam::lockAttempt($id, $attemptId);

            if ($attempt === null) {
                throw new HttpException('تلاش یافت نشد', 404);
            }

            $status = (string) $attempt['status'];

            if ((int) $attempt['is_latest'] !== 1 || !in_array($status, ['completed', 'exited'], true)) {
                throw new HttpException('امکان فعال‌سازی مجدد این تلاش وجود ندارد', 409, [
                    'status' => 'فقط آخرین تلاش با وضعیت «تکمیل شده» یا «خارج شده» قابل فعال‌سازی مجدد است',
                ]);
            }

            if ((int) $attempt['retake_allowed'] === 1) {
                return [
                    'attempt_id' => $attemptId,
                    'attempt_no' => (int) $attempt['attempt_no'],
                    'retake_allowed' => true,
                    'reopened_at' => Score::iso($attempt['reopened_at']),
                ];
            }

            $now = self::now();
            Exam::allowRetake($attemptId, $now);

            return [
                'attempt_id' => $attemptId,
                'attempt_no' => (int) $attempt['attempt_no'],
                'retake_allowed' => true,
                'reopened_at' => Score::iso($now),
            ];
        });

        Response::success($result, 'آزمون مجدد با حفظ کامل نتیجه و پاسخ‌های تلاش قبلی فعال شد');
    }

    private static function destroyExam(string $examIdArg, ?int $teacherId): void
    {
        $id = Validator::id($examIdArg);

        self::transaction(function () use ($id, $teacherId): void {
            $locked = Exam::lock($id) ?? throw new HttpException('آزمون یافت نشد', 404);
            self::assertLockedOwned($locked, $teacherId);

            Exam::deleteExam($id);
        });

        Response::success(['exam_id' => $id], 'آزمون و داده‌های وابسته حذف شدند');
    }

    // ------------------------------------------------------------------
    // Student panel
    // ------------------------------------------------------------------

    public static function studentIndex(Request $request): void
    {
        $studentId = self::userId($request);

        Response::success([
            'exams' => Exam::studentExams($studentId, self::search($request), self::now()),
        ], 'لیست آزمون‌های من');
    }

    public static function studentStart(Request $request, string $examId): void
    {
        $studentId = self::userId($request);
        $id = Validator::id($examId);

        try {
            $result = self::transaction(function () use ($id, $studentId): array {
            $locked = Exam::lock($id) ?? throw new HttpException('آزمون یافت نشد', 404);

            $cId = Exam::findEnrollment((int) $locked['class_id'], $studentId);

            if ($cId === null) {
                throw new HttpException('شما عضو این دوره نیستید', 403);
            }

            if ((string) $locked['status'] !== 'published') {
                throw new HttpException('امکان ورود به این آزمون وجود ندارد', 403, [
                    'status' => 'این آزمون فعال نیست',
                ]);
            }

            $now = self::nowObject();
            $nowText = $now->format('Y-m-d H:i:s');
            $startAt = (string) $locked['start_at'];
            $endAt = (string) $locked['end_at'];

            if ($nowText < $startAt || $nowText > $endAt) {
                throw new HttpException('در حال حاضر امکان ورود به آزمون وجود ندارد', 403, [
                    'time' => 'زمان برگزاری آزمون فرا نرسیده یا به پایان رسیده است',
                ]);
            }

            $duration = (int) $locked['duration_minutes'];
            $attempt = Exam::attemptForUpdate($id, $cId);

            if ($attempt === null) {
                $attemptId = Exam::createAttempt($id, $cId, $nowText, 1);
                $startedAt = $nowText;
            } elseif ((string) $attempt['status'] === 'in_progress') {
                if (Exam::remainingSeconds((string) $attempt['started_at'], $endAt, $duration, $now) <= 0) {
                    Exam::completeAttempt((int) $attempt['attempt_id'], $nowText);

                    return ['expired' => true];
                }

                $attemptId = (int) $attempt['attempt_id'];
                $startedAt = (string) $attempt['started_at'];
            } elseif ((int) $attempt['retake_allowed'] === 1) {
                // Keep the previous attempt and its answers. Archive it and open a new version.
                Exam::archiveAttempt((int) $attempt['attempt_id']);
                $attemptId = Exam::createAttempt($id, $cId, $nowText, (int) $attempt['attempt_no'] + 1);
                $startedAt = $nowText;
            } else {
                throw new HttpException('امکان ورود مجدد به این آزمون وجود ندارد', 403, [
                    'status' => 'وضعیت تلاش شما در این آزمون «خارج شده» یا «تکمیل شده» است',
                ]);
            }

            $remaining = Exam::remainingSeconds($startedAt, $endAt, $duration, $now);
            $course = Score::classRow((int) $locked['class_id']);
            $selected = Exam::selectedOptions($attemptId);

            return [
                'data' => [
                    'attempt_id' => $attemptId,
                    'exam_id' => $id,
                    'title' => $locked['title'],
                    'course_title' => $course['title'] ?? '',
                    'duration_minutes' => $duration,
                    'total_score' => Score::num($locked['total_score']),
                    'started_at' => Score::iso($startedAt),
                    'remaining_seconds' => $remaining,
                    'questions' => Exam::studentQuestions($id, $selected),
                ],
            ];
            });

            if (!empty($result['expired'])) {
                throw new HttpException('زمان آزمون به پایان رسیده است', 403, [
                    'remaining_seconds' => 'زمان آزمون شما به پایان رسیده است',
                ]);
            }

            Response::success($result['data'], 'جلسه آزمون با موفقیت باز شد');
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23000') {
                throw new HttpException('درخواست شروع آزمون هم‌زمان است؛ لطفاً دوباره تلاش کنید', 409);
            }

            throw $exception;
        }
    }

    public static function studentAnswer(Request $request, string $examId): void
    {
        $studentId = self::userId($request);
        $id = Validator::id($examId);
        $input = ExamInput::answer($request->body());

        $result = self::transaction(function () use ($id, $studentId, $input): array {
            $locked = Exam::lock($id) ?? throw new HttpException('آزمون یافت نشد', 404);

            $cId = Exam::findEnrollment((int) $locked['class_id'], $studentId);

            if ($cId === null) {
                throw new HttpException('شما عضو این دوره نیستید', 403);
            }

            $attempt = Exam::attemptForUpdate($id, $cId);

            if ($attempt === null) {
                throw new HttpException('ابتدا آزمون را شروع کنید', 403);
            }

            if ((string) $attempt['status'] !== 'in_progress') {
                throw new HttpException('امکان ثبت پاسخ وجود ندارد', 403, [
                    'status' => 'وضعیت تلاش شما در این آزمون «خارج شده» یا «تکمیل شده» است',
                ]);
            }

            if ((string) $locked['status'] !== 'published') {
                throw new HttpException('امکان ثبت پاسخ وجود ندارد', 403, [
                    'status' => 'این آزمون فعال نیست',
                ]);
            }

            $now = self::nowObject();
            $nowText = $now->format('Y-m-d H:i:s');
            $remaining = Exam::remainingSeconds(
                (string) $attempt['started_at'],
                (string) $locked['end_at'],
                (int) $locked['duration_minutes'],
                $now
            );

            if ($remaining <= 0) {
                Exam::completeAttempt((int) $attempt['attempt_id'], $nowText);

                return ['expired' => true];
            }

            $question = Exam::questionForExam($id, $input['question_id']);

            if ($question === null) {
                throw new HttpException('سوال یافت نشد', 404);
            }

            $option = Exam::optionForQuestion($input['question_id'], $input['selected_option_id']);

            if ($option === null) {
                throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                    'selected_option_id' => 'گزینه‌ی انتخاب‌شده برای این سوال معتبر نیست',
                ]);
            }

            $isCorrect = (int) $option['is_correct'] === 1;
            $earned = $isCorrect ? (float) $question['score'] : 0.0;

            Exam::upsertAnswer(
                (int) $attempt['attempt_id'],
                $input['question_id'],
                $input['selected_option_id'],
                $isCorrect,
                $earned
            );
            Exam::recalcAutoScore((int) $attempt['attempt_id']);

            return [
                'data' => [
                    'question_id' => $input['question_id'],
                    'selected_option_id' => $input['selected_option_id'],
                    'remaining_seconds' => $remaining,
                ],
            ];
        });

        if (!empty($result['expired'])) {
            throw new HttpException('زمان آزمون به پایان رسیده است', 409, [
                'remaining_seconds' => 'زمان آزمون شما به پایان رسیده است',
            ]);
        }

        Response::success($result['data'], 'پاسخ ذخیره شد');
    }

    public static function studentExit(Request $request, string $examId): void
    {
        $studentId = self::userId($request);
        $id = Validator::id($examId);

        $result = self::transaction(function () use ($id, $studentId): array {
            $locked = Exam::lock($id) ?? throw new HttpException('آزمون یافت نشد', 404);

            $cId = Exam::findEnrollment((int) $locked['class_id'], $studentId);

            if ($cId === null) {
                throw new HttpException('شما عضو این دوره نیستید', 403);
            }

            $attempt = Exam::attemptForUpdate($id, $cId);

            if ($attempt === null) {
                throw new HttpException('تلاش یافت نشد', 404);
            }

            $status = (string) $attempt['status'];

            if ($status === 'in_progress') {
                Exam::exitAttempt((int) $attempt['attempt_id']);
                $status = 'exited';
            }

            return [
                'attempt_id' => (int) $attempt['attempt_id'],
                'status' => $status,
            ];
        });

        Response::success($result, 'وضعیت خروج ثبت شد');
    }

    public static function studentSubmit(Request $request, string $examId): void
    {
        $studentId = self::userId($request);
        $id = Validator::id($examId);

        $result = self::transaction(function () use ($id, $studentId): array {
            $locked = Exam::lock($id) ?? throw new HttpException('آزمون یافت نشد', 404);

            $cId = Exam::findEnrollment((int) $locked['class_id'], $studentId);

            if ($cId === null) {
                throw new HttpException('شما عضو این دوره نیستید', 403);
            }

            $attempt = Exam::attemptForUpdate($id, $cId);

            if ($attempt === null) {
                throw new HttpException('تلاش یافت نشد', 404);
            }

            $status = (string) $attempt['status'];

            if ($status === 'completed') {
                throw new HttpException('این آزمون قبلاً به اتمام رسیده است', 409, [
                    'status' => 'وضعیت تلاش شما در این آزمون «تکمیل شده» است',
                ]);
            }

            if ($status === 'exited') {
                throw new HttpException('امکان ثبت نهایی آزمون وجود ندارد', 403, [
                    'status' => 'وضعیت تلاش شما در این آزمون «خارج شده» است',
                ]);
            }

            $now = self::now();
            $attemptId = (int) $attempt['attempt_id'];

            Exam::recalcAutoScore($attemptId);
            Exam::completeAttempt($attemptId, $now);

            return [
                'attempt_id' => $attemptId,
                'exam_id' => $id,
                'status' => 'completed',
                'submitted_at' => Score::iso($now),
            ];
        });

        Response::success($result, 'آزمون با موفقیت به اتمام رسید');
    }

    // ------------------------------------------------------------------
    // Admin panel
    // ------------------------------------------------------------------

    public static function adminIndex(Request $request): void
    {
        $page = Pagination::fromRequest($request);
        $perPage = min($page['per_page'], 100);

        $result = Exam::adminExams(self::search($request), $perPage, $page['offset']);

        Response::success([
            'exams' => $result['items'],
            'total' => $result['total'],
            'page' => $page['page'],
            'per_page' => $perPage,
        ], 'لیست آزمون‌های موسسه');
    }

    public static function adminShow(Request $request, string $examId): void
    {
        $id = Validator::id($examId);
        $row = Exam::row($id) ?? throw new HttpException('آزمون یافت نشد', 404);

        Response::success(Exam::shape($row, true), 'اطلاعات آزمون');
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private static function userId(Request $request): int
    {
        return (int) $request->user['user_id'];
    }

    private static function search(Request $request): string
    {
        $search = $request->query('search');

        return is_string($search) ? mb_substr(trim($search), 0, 100, 'UTF-8') : '';
    }

    private static function assertOwned(array $row, int $teacherId): void
    {
        if ((int) $row['teacher_id'] !== $teacherId) {
            throw new HttpException('شما اجازه‌ی دسترسی به این آزمون را ندارید', 403);
        }
    }

    private static function assertLockedOwned(array $lockedExam, ?int $teacherId): void
    {
        if ($teacherId === null) {
            return;
        }

        $class = Score::classRow((int) $lockedExam['class_id']);

        if ($class === null || (int) $class['user_id'] !== $teacherId) {
            throw new HttpException('شما اجازه‌ی دسترسی به این آزمون را ندارید', 403);
        }
    }

    private static function assertClassAccess(int $classId, ?int $teacherId): void
    {
        $class = Score::classRow($classId);

        if ($class === null) {
            throw new HttpException('دوره یافت نشد', 404);
        }

        if ($teacherId !== null && (int) $class['user_id'] !== $teacherId) {
            throw new HttpException('شما اجازه‌ی دسترسی به این دوره را ندارید', 403);
        }
    }

    private static function cents(float $value): int
    {
        return (int) round($value * 100);
    }

    private static function nowObject(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('Asia/Tehran'));
    }

    private static function now(): string
    {
        return self::nowObject()->format('Y-m-d H:i:s');
    }

    private static function transaction(callable $work): mixed
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $result = $work();
            $pdo->commit();

            return $result;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }
}
