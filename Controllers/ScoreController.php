<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\HttpException;
use Core\Request;
use Core\Response;
use Helpers\JalaliDate;
use Helpers\Pagination;
use Helpers\ScoreInput;
use Helpers\Validator;
use Models\Score;
use Throwable;

final class ScoreController
{
    // ------------------------------------------------------------------
    // Teacher panel
    // ------------------------------------------------------------------

    public static function teacherIndex(Request $request): void
    {
        $teacherId = self::userId($request);

        Response::success([
            'courses' => Score::teacherCourses($teacherId),
        ], 'لیست دوره‌ها و نمرات مدرس');
    }

    public static function teacherStore(Request $request): void
    {
        $teacherId = self::userId($request);
        $body = $request->body();
        $errors = [];

        $classId = ScoreInput::positiveId($body['class_id'] ?? null);

        if ($classId === null) {
            $errors['class_id'] = 'شناسه‌ی دوره الزامی است';
        } else {
            $class = Score::classRow($classId);

            if ($class === null) {
                throw new HttpException('دوره یافت نشد', 404);
            }

            if ((int) $class['user_id'] !== $teacherId) {
                throw new HttpException('شما اجازه‌ی دسترسی به این دوره را ندارید', 403);
            }
        }

        $fields = ScoreInput::assessmentFields($body, $errors, false);
        $maxScore = $fields['max_score'] ?? null;

        $scores = $maxScore !== null
            ? ScoreInput::parseScores($body['scores'] ?? null, $maxScore, $errors)
            : [];

        if ($errors !== []) {
            ScoreInput::fail($errors);
        }

        $assessmentId = self::transaction(function () use ($classId, $teacherId, $fields, $scores): int {
            $class = Score::classRow((int) $classId, true);

            if ($class === null) {
                throw new HttpException('دوره یافت نشد', 404);
            }

            if ((int) $class['user_id'] !== $teacherId) {
                throw new HttpException('شما اجازه‌ی دسترسی به این دوره را ندارید', 403);
            }

            $students = Score::classStudents((int) $classId, true);

            if ($students === []) {
                throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                    'scores' => 'این دوره هیچ زبان‌آموزی ندارد',
                ]);
            }

            $submitted = array_map(static fn (array $row): int => (int) $row['user_id'], $scores);
            sort($submitted);
            sort($students);

            if ($submitted !== $students) {
                throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                    'scores' => 'نمره‌ی تمام زبان‌آموزان فعلی دوره باید ثبت شود و ارسال زبان‌آموز غیرعضو مجاز نیست',
                ]);
            }

            $assessmentId = Score::insertAssessment((int) $classId, $fields);
            Score::insertScores($assessmentId, (int) $classId, $scores);
            Score::recalc($assessmentId);

            return $assessmentId;
        });

        $data = Score::summary($assessmentId) ?? [];
        $data['class_id'] = (int) $classId;

        Response::success($data, 'نمرات با موفقیت ثبت شدند', 201);
    }

    public static function teacherShow(Request $request, string $assessmentId): void
    {
        $teacherId = self::userId($request);
        $id = Validator::id($assessmentId);
        $row = self::findAssessment($id);

        if ((int) $row['teacher_id'] !== $teacherId) {
            throw new HttpException('شما اجازه‌ی دسترسی به این ارزیابی را ندارید', 403);
        }

        Response::success([
            'assessment_id' => (int) $row['assessment_id'],
            'class_id' => (int) $row['class_id'],
            'course_title' => $row['course_title'],
            'title' => $row['title'],
            'date' => JalaliDate::fromGregorian($row['date']),
            'max_score' => Score::num($row['max_score']),
            'average' => Score::num($row['average']),
            'highest_score' => Score::num($row['highest_score']),
            'note' => $row['note'],
            'is_finalized' => $row['finalized_at'] !== null,
            'finalized_at' => Score::iso($row['finalized_at']),
            'entries' => Score::entries($id),
        ], 'جزئیات نمرات ارزیابی');
    }

    public static function teacherUpdate(Request $request, string $assessmentId): void
    {
        $teacherId = self::userId($request);
        $id = Validator::id($assessmentId);
        $row = self::findAssessment($id);

        if ((int) $row['teacher_id'] !== $teacherId) {
            throw new HttpException('شما اجازه‌ی دسترسی به این ارزیابی را ندارید', 403);
        }

        $body = $request->body();
        $errors = [];

        $fields = ScoreInput::assessmentFields($body, $errors, true);
        $maxScore = $fields['max_score'] ?? (float) $row['max_score'];

        $scores = array_key_exists('scores', $body)
            ? ScoreInput::parseEntries($body['scores'], $maxScore, $errors, 'scores', true, false)
            : null;

        if ($errors !== []) {
            ScoreInput::fail($errors);
        }

        self::transaction(function () use ($id, $fields, $scores): void {
            if (Score::lockAssessment($id) === null) {
                throw new HttpException('ارزیابی یافت نشد', 404);
            }

            if ($fields !== []) {
                Score::updateAssessmentFields($id, $fields);
            }

            if ($scores !== null) {
                $existing = Score::lockScores($id);

                foreach ($scores as $index => $item) {
                    if (
                        !isset($existing[$item['score_id']])
                        || $existing[$item['score_id']]['user_id'] !== $item['user_id']
                    ) {
                        throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                            'scores.' . $index => 'این نمره متعلق به این ارزیابی و این زبان‌آموز نیست',
                        ]);
                    }
                }

                foreach ($scores as $item) {
                    Score::updateScoreValue($item['score_id'], (float) $item['score']);
                }
            }

            Score::recalc($id);
        });

        $fresh = Score::assessmentRow($id);

        if ($fresh === null) {
            throw new HttpException('ارزیابی یافت نشد', 404);
        }

        Response::success([
            'assessment_id' => $id,
            'title' => $fresh['title'],
            'date' => JalaliDate::fromGregorian($fresh['date']),
            'max_score' => Score::num($fresh['max_score']),
            'average' => Score::num($fresh['average']),
            'highest_score' => Score::num($fresh['highest_score']),
            'note' => $fresh['note'],
            'updated_at' => Score::iso($fresh['updated_at']),
        ], 'تغییرات نمرات با موفقیت ثبت شد');
    }

    public static function teacherFinalize(Request $request, string $assessmentId): void
    {
        $teacherId = self::userId($request);
        $id = Validator::id($assessmentId);

        $result = self::transaction(function () use ($id, $teacherId): array {
            $locked = Score::lockAssessment($id);

            if ($locked === null) {
                throw new HttpException('ارزیابی یافت نشد', 404);
            }

            $class = Score::classRow((int) $locked['class_id']);

            if ($class === null || (int) $class['user_id'] !== $teacherId) {
                throw new HttpException('شما اجازه‌ی دسترسی به این ارزیابی را ندارید', 403);
            }

            return Score::finalize($id);
        });

        Response::success([
            'assessment_id' => $id,
            'status_summary' => 'finalized',
            'is_finalized' => true,
            'finalized_at' => Score::iso($result['finalized_at']),
            'affected_rows' => $result['affected'],
        ], 'نمرات این ارزیابی به صورت نهایی ثبت شدند');
    }

    public static function teacherDestroy(Request $request, string $assessmentId): void
    {
        $teacherId = self::userId($request);
        $id = Validator::id($assessmentId);

        self::transaction(function () use ($id, $teacherId): void {
            $locked = Score::lockAssessment($id);

            if ($locked === null) {
                throw new HttpException('ارزیابی یافت نشد', 404);
            }

            $class = Score::classRow((int) $locked['class_id']);

            if ($class === null || (int) $class['user_id'] !== $teacherId) {
                throw new HttpException('شما اجازه‌ی دسترسی به این ارزیابی را ندارید', 403);
            }

            Score::deleteAssessment($id);
        });

        Response::success([
            'assessment_id' => $id,
        ], 'ارزیابی و نمرات مرتبط حذف شدند');
    }

    // ------------------------------------------------------------------
    // Student panel
    // ------------------------------------------------------------------

    public static function studentIndex(Request $request): void
    {
        $studentId = self::userId($request);

        Response::success([
            'courses' => Score::studentCourses($studentId),
        ], 'لیست نمرات دوره‌های من');
    }

    public static function studentProtest(Request $request, string $scoreId): void
    {
        $studentId = self::userId($request);
        $id = Validator::id($scoreId);
        $body = $request->body();

        $data = self::transaction(function () use ($id, $studentId, $body): array {
            $meta = Score::scoreRow($id);

            if ($meta === null) {
                throw new HttpException('نمره یافت نشد', 404);
            }

            if ((int) $meta['user_id'] !== $studentId) {
                throw new HttpException('شما اجازه‌ی دسترسی به این نمره را ندارید', 403);
            }

            // Fixed lock order: assessment row first, then score row.
            Score::lockAssessment((int) $meta['assessment_id']);

            $score = Score::lockScore($id);

            if ($score === null) {
                throw new HttpException('نمره یافت نشد', 404);
            }

            if ((int) $score['user_id'] !== $studentId) {
                throw new HttpException('شما اجازه‌ی دسترسی به این نمره را ندارید', 403);
            }

            if ($score['status'] !== 'initial') {
                throw new HttpException('امکان ثبت اعتراض برای این نمره وجود ندارد', 409, [
                    'status' => 'این نمره قبلاً در وضعیت معترض شده یا ثبت نهایی قرار گرفته است',
                ]);
            }

            $errors = [];
            $protest = ScoreInput::protest($body['protest'] ?? null, $errors);

            if ($errors !== [] || $protest === null) {
                ScoreInput::fail($errors);
            }

            $protestedAt = Score::setProtest($id, $protest);

            return [
                'score_id' => $id,
                'assessment_id' => (int) $score['assessment_id'],
                'status' => 'protested',
                'can_protest' => false,
                'protest' => $protest,
                'protested_at' => Score::iso($protestedAt),
            ];
        });

        Response::success($data, 'اعتراض شما با موفقیت ثبت شد', 201);
    }

    // ------------------------------------------------------------------
    // Admin panel
    // ------------------------------------------------------------------

    public static function adminIndex(Request $request): void
    {
        $page = Pagination::fromRequest($request);
        $perPage = min($page['per_page'], 100);

        $search = $request->query('search');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100, 'UTF-8') : '';

        $result = Score::adminCourses($search, $perPage, $page['offset']);

        Response::success([
            'courses' => $result['items'],
            'total' => $result['total'],
            'page' => $page['page'],
            'per_page' => $perPage,
        ], 'لیست دوره‌ها و نمرات ثبت‌شده');
    }

    public static function adminShow(Request $request, string $assessmentId): void
    {
        $id = Validator::id($assessmentId);
        $row = self::findAssessment($id);

        Response::success([
            'assessment_id' => (int) $row['assessment_id'],
            'class_id' => (int) $row['class_id'],
            'course_title' => $row['course_title'],
            'teacher_name' => $row['teacher_name'],
            'title' => $row['title'],
            'date' => JalaliDate::fromGregorian($row['date']),
            'max_score' => Score::num($row['max_score']),
            'average' => Score::num($row['average']),
            'highest_score' => Score::num($row['highest_score']),
            'note' => $row['note'],
            'finalized_at' => Score::iso($row['finalized_at']),
            'created_at' => Score::iso($row['created_at']),
            'updated_at' => Score::iso($row['updated_at']),
            'entries' => Score::entries($id),
        ], 'جزئیات ارزیابی دوره');
    }

    public static function adminUpdate(Request $request, string $assessmentId): void
    {
        $id = Validator::id($assessmentId);
        $row = self::findAssessment($id);

        $body = $request->body();
        $errors = [];

        $fields = ScoreInput::assessmentFields($body, $errors, true);
        $maxScore = $fields['max_score'] ?? (float) $row['max_score'];

        $entries = array_key_exists('entries', $body)
            ? ScoreInput::parseEntries($body['entries'], $maxScore, $errors, 'entries', false, true)
            : null;

        if ($errors !== []) {
            ScoreInput::fail($errors);
        }

        self::transaction(function () use ($id, $fields, $entries): void {
            if (Score::lockAssessment($id) === null) {
                throw new HttpException('ارزیابی یافت نشد', 404);
            }

            if ($fields !== []) {
                Score::updateAssessmentFields($id, $fields);
            }

            if ($entries !== null) {
                $existing = Score::lockScores($id);

                foreach ($entries as $index => $item) {
                    if (
                        !isset($existing[$item['score_id']])
                        || $existing[$item['score_id']]['user_id'] !== $item['user_id']
                    ) {
                        throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                            'entries.' . $index => 'این نمره متعلق به این ارزیابی و این زبان‌آموز نیست',
                        ]);
                    }
                }

                foreach ($entries as $item) {
                    Score::updateEntry($item['score_id'], $item['score'] ?? null, $item['status'] ?? null);
                }
            }

            Score::recalc($id);
            Score::syncFinalized($id);
        });

        $fresh = Score::assessmentRow($id);

        if ($fresh === null) {
            throw new HttpException('ارزیابی یافت نشد', 404);
        }

        Response::success([
            'assessment_id' => $id,
            'average' => Score::num($fresh['average']),
            'highest_score' => Score::num($fresh['highest_score']),
            'updated_at' => Score::iso($fresh['updated_at']),
        ], 'نمرات دوره توسط مدیریت ویرایش شد');
    }

    public static function adminDestroy(Request $request, string $assessmentId): void
    {
        $id = Validator::id($assessmentId);

        self::transaction(function () use ($id): void {
            if (Score::lockAssessment($id) === null) {
                throw new HttpException('ارزیابی یافت نشد', 404);
            }

            Score::deleteAssessment($id);
        });

        Response::success([
            'assessment_id' => $id,
        ], 'ارزیابی مورد نظر با موفقیت حذف شد');
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private static function userId(Request $request): int
    {
        return (int) $request->user['user_id'];
    }

    private static function findAssessment(int $assessmentId): array
    {
        return Score::assessmentWithClass($assessmentId)
            ?? throw new HttpException('ارزیابی یافت نشد', 404);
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
