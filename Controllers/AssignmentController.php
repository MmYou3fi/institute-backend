<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\HttpException;
use Core\Request;
use Core\Response;
use Helpers\AssignmentInput;
use Helpers\AssignmentUpload;
use Helpers\JalaliDate;
use Helpers\Validator;
use Models\Assignment;
use Models\Score;
use Throwable;

final class AssignmentController
{
    // ------------------------------------------------------------------
    // Teacher panel
    // ------------------------------------------------------------------

    public static function teacherIndex(Request $request): void
    {
        $teacherId = self::userId($request);

        Response::success([
            'courses' => Assignment::teacherCourses($teacherId),
            'assignments' => Assignment::teacherAssignments(
                $teacherId,
                self::queryClassId($request),
                self::search($request)
            ),
        ], 'لیست تکالیف مدرس');
    }

    public static function teacherStore(Request $request): void
    {
        $teacherId = self::userId($request);
        $body = $request->body();
        $header = AssignmentInput::header($body);
        $classId = (int) $header['class_id'];

        $class = Score::classRow($classId);

        if ($class === null) {
            throw new HttpException('دوره یافت نشد', 404);
        }

        if ((int) $class['user_id'] !== $teacherId) {
            throw new HttpException('شما اجازه‌ی دسترسی به این دوره را ندارید', 403);
        }

        $files = AssignmentUpload::files(
            $request->file('attachments'),
            AssignmentUpload::KIND_ATTACHMENT,
            false
        );
        AssignmentUpload::assertCount(count($files), AssignmentUpload::KIND_ATTACHMENT);

        $stored = [];
        $rows = [];

        try {
            $assignmentId = self::transaction(function () use (
                &$stored,
                &$rows,
                $classId,
                $teacherId,
                $header,
                $files
            ): int {
                $lockedClass = Score::classRow($classId, true);

                if ($lockedClass === null) {
                    throw new HttpException('دوره یافت نشد', 404);
                }

                if ((int) $lockedClass['user_id'] !== $teacherId) {
                    throw new HttpException('شما اجازه‌ی دسترسی به این دوره را ندارید', 403);
                }

                $assignmentId = Assignment::create($header);

                if ($files !== []) {
                    $stored = AssignmentUpload::store(
                        AssignmentUpload::KIND_ATTACHMENT,
                        $files,
                        'attachments/' . $assignmentId
                    );
                    $sortOrder = 1;

                    foreach ($stored as $file) {
                        $attachmentId = Assignment::insertAttachment($assignmentId, $file, $sortOrder);
                        $rows[] = self::attachmentPayload($attachmentId, $file, $sortOrder);
                        $sortOrder++;
                    }
                }

                return $assignmentId;
            });
        } catch (Throwable $exception) {
            AssignmentUpload::deleteMany($stored);

            throw $exception;
        }

        Response::success([
            'assignment_id' => $assignmentId,
            'class_id' => $classId,
            'title' => $header['title'],
            'due_date' => $header['due_date'],
            'due_time' => $header['due_time'],
            'status' => 'active',
            'attachments' => $rows,
        ], 'تکلیف جدید با موفقیت ثبت شد', 201);
    }

    public static function teacherShow(Request $request, string $assignmentId): void
    {
        self::showAssignment($assignmentId, self::userId($request));
    }

    public static function teacherUpdate(Request $request, string $assignmentId): void
    {
        self::updateAssignment($request, $assignmentId, self::userId($request));
    }

    public static function teacherAddAttachments(Request $request, string $assignmentId): void
    {
        self::addAttachments($request, $assignmentId, self::userId($request));
    }

    public static function teacherDeleteAttachment(Request $request, string $assignmentId, string $attachmentId): void
    {
        self::deleteAttachment($assignmentId, $attachmentId, self::userId($request));
    }

    public static function teacherStatus(Request $request, string $assignmentId): void
    {
        self::setStatus($request, $assignmentId, self::userId($request));
    }

    public static function teacherClose(Request $request, string $assignmentId): void
    {
        self::closeAssignment($assignmentId, self::userId($request));
    }

    public static function teacherStatusView(Request $request, string $assignmentId): void
    {
        self::showStatus($assignmentId, self::userId($request));
    }

    public static function teacherStudentSubmissions(Request $request, string $assignmentId, string $cId): void
    {
        self::studentVersions($assignmentId, $cId, self::userId($request));
    }

    public static function teacherReopen(Request $request, string $assignmentId, string $cId): void
    {
        self::reopen($assignmentId, $cId, self::userId($request));
    }

    public static function teacherDestroy(Request $request, string $assignmentId): void
    {
        self::destroy($assignmentId, self::userId($request));
    }

    // ------------------------------------------------------------------
    // Admin panel (POST /api/admin/assignments does not exist)
    // ------------------------------------------------------------------

    public static function adminIndex(Request $request): void
    {
        Response::success([
            'assignments' => Assignment::adminAssignments(
                self::queryClassId($request),
                self::search($request)
            ),
        ], 'لیست تکالیف موسسه');
    }

    public static function adminShow(Request $request, string $assignmentId): void
    {
        self::showAssignment($assignmentId, null);
    }

    public static function adminUpdate(Request $request, string $assignmentId): void
    {
        self::updateAssignment($request, $assignmentId, null);
    }

    public static function adminAddAttachments(Request $request, string $assignmentId): void
    {
        self::addAttachments($request, $assignmentId, null);
    }

    public static function adminDeleteAttachment(Request $request, string $assignmentId, string $attachmentId): void
    {
        self::deleteAttachment($assignmentId, $attachmentId, null);
    }

    public static function adminStatus(Request $request, string $assignmentId): void
    {
        self::setStatus($request, $assignmentId, null);
    }

    public static function adminClose(Request $request, string $assignmentId): void
    {
        self::closeAssignment($assignmentId, null);
    }

    public static function adminStatusView(Request $request, string $assignmentId): void
    {
        self::showStatus($assignmentId, null);
    }

    public static function adminStudentSubmissions(Request $request, string $assignmentId, string $cId): void
    {
        self::studentVersions($assignmentId, $cId, null);
    }

    public static function adminReopen(Request $request, string $assignmentId, string $cId): void
    {
        self::reopen($assignmentId, $cId, null);
    }

    public static function adminDestroy(Request $request, string $assignmentId): void
    {
        self::destroy($assignmentId, null);
    }

    // ------------------------------------------------------------------
    // Student panel
    // ------------------------------------------------------------------

    public static function studentIndex(Request $request): void
    {
        $studentId = self::userId($request);

        Response::success([
            'courses' => Assignment::studentCourses($studentId),
            'assignments' => Assignment::studentAssignments(
                $studentId,
                self::queryClassId($request),
                self::search($request),
                self::now()
            ),
        ], 'لیست تکالیف زبان‌آموز');
    }

    public static function studentSubmit(Request $request, string $assignmentId): void
    {
        $studentId = self::userId($request);
        $id = Validator::id($assignmentId);
        $row = Assignment::row($id) ?? throw new HttpException('تکلیف یافت نشد', 404);

        if ((string) $row['status'] === 'closed') {
            throw new HttpException('تکلیف یافت نشد', 404);
        }

        $cId = Assignment::findEnrollment((int) $row['class_id'], $studentId);

        if ($cId === null) {
            throw new HttpException('شما عضو این دوره نیستید', 403);
        }

        $now = self::now();

        if ((string) $row['status'] !== 'active') {
            throw new HttpException('امکان ارسال این تکلیف وجود ندارد', 403, [
                'status' => 'این تکلیف غیرفعال است',
            ]);
        }

        if ($now > (string) $row['due_at']) {
            throw new HttpException('امکان ارسال این تکلیف وجود ندارد', 403, [
                'due_at' => 'مهلت ارسال این تکلیف به پایان رسیده است',
            ]);
        }

        $state = Assignment::stateFor($id, $cId);

        if ($state !== null && (string) $state['status'] === 'submitted') {
            throw new HttpException('این تکلیف قبلاً ارسال شده است', 403, [
                'status' => 'برای ارسال مجدد باید مدرس امکان ارسال را فعال کند',
            ]);
        }

        $files = AssignmentUpload::files(
            $request->file('files'),
            AssignmentUpload::KIND_SUBMISSION,
            true
        );
        AssignmentUpload::assertCount(count($files), AssignmentUpload::KIND_SUBMISSION);

        $stored = [];
        $saveError = null;

        try {
            $data = self::transaction(function () use (
                &$stored,
                $id,
                $cId,
                $studentId,
                $files
            ): array {
                $locked = Assignment::lock($id) ?? throw new HttpException('تکلیف یافت نشد', 404);

                if ((string) $locked['status'] === 'closed') {
                    throw new HttpException('تکلیف یافت نشد', 404);
                }

                $enrollment = Assignment::findEnrollment((int) $locked['class_id'], $studentId);

                if ($enrollment === null || $enrollment !== $cId) {
                    throw new HttpException('شما عضو این دوره نیستید', 403);
                }

                $now = self::now();

                if ((string) $locked['status'] !== 'active') {
                    throw new HttpException('امکان ارسال این تکلیف وجود ندارد', 403, [
                        'status' => 'این تکلیف غیرفعال است',
                    ]);
                }

                if ($now > (string) $locked['due_at']) {
                    throw new HttpException('امکان ارسال این تکلیف وجود ندارد', 403, [
                        'due_at' => 'مهلت ارسال این تکلیف به پایان رسیده است',
                    ]);
                }

                $state = Assignment::lockState($id, $cId);

                if ($state !== null && (string) $state['status'] === 'submitted') {
                    throw new HttpException('این تکلیف قبلاً ارسال شده است', 403, [
                        'status' => 'برای ارسال مجدد باید مدرس امکان ارسال را فعال کند',
                    ]);
                }

                $version = Assignment::maxVersion($id, $cId) + 1;
                $submissionId = Assignment::insertSubmission($id, $cId, $version, $now);
                $stored = AssignmentUpload::store(
                    AssignmentUpload::KIND_SUBMISSION,
                    $files,
                    'submissions/' . $id
                );

                $savedFiles = [];

                foreach ($stored as $file) {
                    $fileId = Assignment::insertSubmissionFile($submissionId, $file);
                    $savedFiles[] = [
                        'file_id' => $fileId,
                        'file_url' => Assignment::submissionFileUrl($fileId),
                        'file_name' => $file['file_name'],
                        'mime_type' => $file['mime_type'],
                        'file_size' => $file['file_size'],
                        'created_at' => Score::iso($now),
                    ];
                }

                Assignment::markSubmitted($id, $cId, $now);

                return [
                    'submission_id' => $submissionId,
                    'assignment_id' => $id,
                    'version_num' => $version,
                    'my_status' => 'submitted',
                    'submitted_at' => Score::iso($now),
                    'files' => $savedFiles,
                ];
            });
        } catch (Throwable $exception) {
            $saveError = $exception;
            AssignmentUpload::deleteMany($stored);
        }

        if ($saveError !== null) {
            throw $saveError;
        }

        Response::success($data, 'تکلیف شما با موفقیت ثبت شد', 201);
    }

    public static function studentSubmissions(Request $request, string $assignmentId): void
    {
        $studentId = self::userId($request);
        $id = Validator::id($assignmentId);
        $row = Assignment::row($id) ?? throw new HttpException('تکلیف یافت نشد', 404);

        if ((string) $row['status'] === 'closed') {
            throw new HttpException('تکلیف یافت نشد', 404);
        }

        $cId = Assignment::findEnrollment((int) $row['class_id'], $studentId);

        if ($cId === null) {
            throw new HttpException('شما عضو این دوره نیستید', 403);
        }

        $state = Assignment::stateFor($id, $cId);

        Response::success([
            'assignment_id' => $id,
            'my_status' => $state === null ? 'pending' : (string) $state['status'],
            'versions' => Assignment::versions($id, $cId),
        ], 'فایل‌های ارسالی من');
    }

    // ------------------------------------------------------------------
    // Protected file downloads (any authenticated role, ownership checked)
    // ------------------------------------------------------------------

    public static function downloadSubmissionFile(Request $request, string $fileId): void
    {
        $id = Validator::id($fileId);
        $file = Assignment::submissionFileRow($id) ?? throw new HttpException('فایل یافت نشد', 404);
        $role = self::role($request);
        $userId = self::userId($request);

        if ($role === 'admin') {
            self::sendFile($file);
        }

        if ($role === 'teacher') {
            if ((int) $file['teacher_id'] !== $userId) {
                throw new HttpException('شما اجازه‌ی دسترسی به این فایل را ندارید', 403);
            }

            self::sendFile($file);
        }

        if ($role === 'student') {
            if ((int) $file['student_user_id'] !== $userId) {
                throw new HttpException('شما اجازه‌ی دسترسی به این فایل را ندارید', 403);
            }

            if ((string) $file['assignment_status'] === 'closed') {
                throw new HttpException('فایل یافت نشد', 404);
            }

            self::sendFile($file);
        }

        throw new HttpException('شما اجازه‌ی دسترسی به این فایل را ندارید', 403);
    }

    public static function downloadAttachment(Request $request, string $attachmentId): void
    {
        $id = Validator::id($attachmentId);
        $file = Assignment::attachmentFileRow($id) ?? throw new HttpException('فایل یافت نشد', 404);
        $role = self::role($request);
        $userId = self::userId($request);

        if ($role === 'admin') {
            self::sendFile($file);
        }

        if ($role === 'teacher') {
            if ((int) $file['teacher_id'] !== $userId) {
                throw new HttpException('شما اجازه‌ی دسترسی به این فایل را ندارید', 403);
            }

            self::sendFile($file);
        }

        if ($role === 'student') {
            if ((string) $file['assignment_status'] === 'closed') {
                throw new HttpException('فایل یافت نشد', 404);
            }

            if (Assignment::findEnrollment((int) $file['class_id'], $userId) === null) {
                throw new HttpException('شما اجازه‌ی دسترسی به این فایل را ندارید', 403);
            }

            self::sendFile($file);
        }

        throw new HttpException('شما اجازه‌ی دسترسی به این فایل را ندارید', 403);
    }

    // ------------------------------------------------------------------
    // Shared teacher/admin operations
    // ------------------------------------------------------------------

    private static function showAssignment(string $assignmentIdArg, ?int $teacherId): void
    {
        $id = Validator::id($assignmentIdArg);
        $row = self::findAssignment($id);
        self::assertOwned($row, $teacherId);

        Response::success(Assignment::detail($row, $teacherId === null), 'جزئیات تکلیف');
    }

    private static function updateAssignment(Request $request, string $assignmentIdArg, ?int $teacherId): void
    {
        $id = Validator::id($assignmentIdArg);
        $row = self::findAssignment($id);
        self::assertOwned($row, $teacherId);

        $body = $request->body();
        $merged = [
            'class_id' => (int) $row['class_id'],
            'title' => $row['title'],
            'description' => $row['description'],
            'due_date' => JalaliDate::fromGregorian($row['due_date_greg']),
            'due_time' => $row['due_time'],
        ];

        foreach (array_keys($merged) as $key) {
            if (array_key_exists($key, $body)) {
                $merged[$key] = $body[$key];
            }
        }

        $header = AssignmentInput::header($merged);

        if ((int) $header['class_id'] !== (int) $row['class_id']) {
            self::assertClassAccess((int) $header['class_id'], $teacherId);
        }

        self::transaction(function () use ($id, $teacherId, $header): void {
            $locked = Assignment::lock($id) ?? throw new HttpException('تکلیف یافت نشد', 404);
            self::assertLockedOwned($locked, $teacherId);
            self::assertNotClosed($locked);

            if ((int) $header['class_id'] !== (int) $locked['class_id']) {
                if (Assignment::submissionCountForAssignment($id) > 0) {
                    throw new HttpException('تغییر دوره‌ی تکلیف پس از ثبت ارسال زبان‌آموز مجاز نیست', 409, [
                        'class_id' => 'برای این تکلیف ارسال ثبت شده است و دوره قابل تغییر نیست',
                    ]);
                }

                self::assertClassAccess((int) $header['class_id'], $teacherId);
            }

            Assignment::update($id, $header);
        });

        $fresh = Assignment::row($id) ?? throw new HttpException('تکلیف یافت نشد', 404);

        Response::success(Assignment::detail($fresh, $teacherId === null), 'اطلاعات تکلیف ویرایش شد');
    }

    private static function addAttachments(Request $request, string $assignmentIdArg, ?int $teacherId): void
    {
        $id = Validator::id($assignmentIdArg);
        $row = self::findAssignment($id);
        self::assertOwned($row, $teacherId);

        if ((string) $row['status'] === 'closed') {
            self::failClosed();
        }

        $files = AssignmentUpload::files(
            $request->file('attachments'),
            AssignmentUpload::KIND_ATTACHMENT,
            true
        );

        $stored = [];
        $rows = [];

        try {
            $result = self::transaction(function () use (
                &$stored,
                &$rows,
                $id,
                $teacherId,
                $files
            ): array {
                $locked = Assignment::lock($id) ?? throw new HttpException('تکلیف یافت نشد', 404);
                self::assertLockedOwned($locked, $teacherId);
                self::assertNotClosed($locked);

                AssignmentUpload::assertCount(
                    count($files),
                    AssignmentUpload::KIND_ATTACHMENT,
                    Assignment::attachmentCount($id)
                );

                $stored = AssignmentUpload::store(
                    AssignmentUpload::KIND_ATTACHMENT,
                    $files,
                    'attachments/' . $id
                );
                $sortOrder = Assignment::nextSortOrder($id);

                foreach ($stored as $file) {
                    $attachmentId = Assignment::insertAttachment($id, $file, $sortOrder);
                    $rows[] = self::attachmentPayload($attachmentId, $file, $sortOrder);
                    $sortOrder++;
                }

                return [
                    'assignment_id' => $id,
                    'attachments' => $rows,
                ];
            });
        } catch (Throwable $exception) {
            AssignmentUpload::deleteMany($stored);

            throw $exception;
        }

        Response::success($result, 'تصویر پیوست با موفقیت اضافه شد', 201);
    }

    private static function deleteAttachment(string $assignmentIdArg, string $attachmentIdArg, ?int $teacherId): void
    {
        $id = Validator::id($assignmentIdArg);
        $attachmentId = Validator::id($attachmentIdArg);
        $row = self::findAssignment($id);
        self::assertOwned($row, $teacherId);

        if ((string) $row['status'] === 'closed') {
            self::failClosed();
        }

        $fileUrl = null;

        self::transaction(function () use (&$fileUrl, $id, $attachmentId, $teacherId): void {
            $locked = Assignment::lock($id) ?? throw new HttpException('تکلیف یافت نشد', 404);
            self::assertLockedOwned($locked, $teacherId);
            self::assertNotClosed($locked);

            $attachment = Assignment::attachmentRow($id, $attachmentId)
                ?? throw new HttpException('تصویر پیوست یافت نشد', 404);

            $fileUrl = (string) $attachment['file_url'];
            Assignment::deleteAttachment($attachmentId);
        });

        AssignmentUpload::deleteStored($fileUrl);

        Response::success(['deleted_attachment_id' => $attachmentId], 'تصویر پیوست حذف شد');
    }

    private static function setStatus(Request $request, string $assignmentIdArg, ?int $teacherId): void
    {
        $id = Validator::id($assignmentIdArg);
        $row = self::findAssignment($id);
        self::assertOwned($row, $teacherId);
        $status = AssignmentInput::status($request->body());

        self::transaction(function () use ($id, $teacherId, $status): void {
            $locked = Assignment::lock($id) ?? throw new HttpException('تکلیف یافت نشد', 404);
            self::assertLockedOwned($locked, $teacherId);
            self::assertNotClosed($locked);
            Assignment::setStatus($id, $status);
        });

        $message = $status === 'inactive'
            ? 'تکلیف غیرفعال شد و امکان ارسال بسته گردید'
            : 'تکلیف فعال شد و امکان ارسال باز گردید';

        Response::success([
            'assignment_id' => $id,
            'status' => $status,
        ], $message);
    }

    private static function closeAssignment(string $assignmentIdArg, ?int $teacherId): void
    {
        $id = Validator::id($assignmentIdArg);

        $result = self::transaction(function () use ($id, $teacherId): array {
            $locked = Assignment::lock($id) ?? throw new HttpException('تکلیف یافت نشد', 404);
            self::assertLockedOwned($locked, $teacherId);

            if ((string) $locked['status'] === 'closed') {
                throw new HttpException('این تکلیف قبلاً اتمام یافته است', 409, [
                    'status' => 'تکلیف اتمام‌یافته قابل اتمام مجدد نیست',
                ]);
            }

            $now = self::now();
            Assignment::close($id, $now);

            return [
                'assignment_id' => $id,
                'status' => 'closed',
                'closed_at' => Score::iso($now),
            ];
        });

        Response::success($result, 'تکلیف اتمام یافت و از پنل زبان‌آموزان مخفی شد');
    }

    private static function showStatus(string $assignmentIdArg, ?int $teacherId): void
    {
        $id = Validator::id($assignmentIdArg);
        $row = self::findAssignment($id);
        self::assertOwned($row, $teacherId);

        Response::success(Assignment::statusView($row), 'وضعیت ارسال زبان‌آموزان');
    }

    private static function studentVersions(string $assignmentIdArg, string $cIdArg, ?int $teacherId): void
    {
        $id = Validator::id($assignmentIdArg);
        $cId = Validator::id($cIdArg);
        $row = self::findAssignment($id);
        self::assertOwned($row, $teacherId);

        $enrollment = Assignment::enrollment($cId, (int) $row['class_id'])
            ?? throw new HttpException('ثبت‌نام زبان‌آموز یافت نشد', 404);

        Response::success([
            'assignment_id' => $id,
            'student' => [
                'c_id' => (int) $enrollment['c_id'],
                'user_id' => (int) $enrollment['user_id'],
                'fullname' => $enrollment['fullname'],
            ],
            'versions' => Assignment::versions($id, $cId),
        ], 'تاریخچه ارسال‌های زبان‌آموز');
    }

    private static function reopen(string $assignmentIdArg, string $cIdArg, ?int $teacherId): void
    {
        $id = Validator::id($assignmentIdArg);
        $cId = Validator::id($cIdArg);
        $row = self::findAssignment($id);
        self::assertOwned($row, $teacherId);

        $result = self::transaction(function () use ($id, $cId, $teacherId): array {
            $locked = Assignment::lock($id) ?? throw new HttpException('تکلیف یافت نشد', 404);
            self::assertLockedOwned($locked, $teacherId);
            self::assertNotClosed($locked);

            if (Assignment::enrollment($cId, (int) $locked['class_id']) === null) {
                throw new HttpException('ثبت‌نام زبان‌آموز یافت نشد', 404);
            }

            if (Assignment::submissionCountForStudent($id, $cId) === 0) {
                throw new HttpException('امکان فعال‌سازی مجدد وجود ندارد', 409, [
                    'c_id' => 'این زبان‌آموز هنوز هیچ ارسالی ثبت نکرده است',
                ]);
            }

            $state = Assignment::lockState($id, $cId);
            $alreadyReopened = $state !== null
                && (string) $state['status'] === 'reopened'
                && $state['reopened_at'] !== null;
            $reopenedAt = Assignment::reopenState($id, $cId, self::now());

            return [
                'assignment_id' => $id,
                'c_id' => $cId,
                'status' => 'reopened',
                'reopened_at' => Score::iso($reopenedAt),
                'unchanged' => $alreadyReopened,
            ];
        });

        $unchanged = (bool) $result['unchanged'];
        unset($result['unchanged']);

        Response::success(
            $result,
            $unchanged
                ? 'امکان ارسال مجدد برای این زبان‌آموز از قبل فعال است'
                : 'امکان ارسال مجدد برای این زبان‌آموز با حفظ ارسال‌های قبلی فعال شد'
        );
    }

    private static function destroy(string $assignmentIdArg, ?int $teacherId): void
    {
        $id = Validator::id($assignmentIdArg);
        $files = [];

        self::transaction(function () use (&$files, $id, $teacherId): void {
            $locked = Assignment::lock($id) ?? throw new HttpException('تکلیف یافت نشد', 404);
            self::assertLockedOwned($locked, $teacherId);
            self::assertNotClosed($locked);

            $files = Assignment::storedFilesForAssignment($id);
            Assignment::deleteAssignment($id);
        });

        AssignmentUpload::deleteMany($files);

        Response::success(['deleted_assignment_id' => $id], 'تکلیف و فایل‌های مرتبط حذف شدند');
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private static function userId(Request $request): int
    {
        return (int) ($request->user['user_id'] ?? 0);
    }

    private static function role(Request $request): string
    {
        return (string) ($request->user['role'] ?? '');
    }

    private static function search(Request $request): string
    {
        $search = $request->query('search');

        return is_string($search) ? mb_substr(trim($search), 0, 100, 'UTF-8') : '';
    }

    private static function queryClassId(Request $request): ?int
    {
        $value = $request->query('class_id');

        if ($value === null || $value === '') {
            return null;
        }

        $classId = AssignmentInput::positiveId($value);

        if ($classId === null) {
            AssignmentInput::fail(['class_id' => 'شناسه‌ی دوره نامعتبر است']);
        }

        return $classId;
    }

    private static function findAssignment(int $assignmentId): array
    {
        return Assignment::row($assignmentId)
            ?? throw new HttpException('تکلیف یافت نشد', 404);
    }

    private static function assertOwned(array $row, ?int $teacherId): void
    {
        if ($teacherId !== null && (int) $row['teacher_id'] !== $teacherId) {
            throw new HttpException('شما اجازه‌ی دسترسی به این تکلیف را ندارید', 403);
        }
    }

    private static function assertLockedOwned(array $lockedAssignment, ?int $teacherId): void
    {
        if ($teacherId === null) {
            return;
        }

        $class = Score::classRow((int) $lockedAssignment['class_id']);

        if ($class === null || (int) $class['user_id'] !== $teacherId) {
            throw new HttpException('شما اجازه‌ی دسترسی به این تکلیف را ندارید', 403);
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

    private static function assertNotClosed(array $lockedAssignment): void
    {
        if ((string) $lockedAssignment['status'] === 'closed') {
            self::failClosed();
        }
    }

    private static function failClosed(): never
    {
        throw new HttpException('تکلیف اتمام‌یافته قابل تغییر نیست', 409, [
            'status' => 'تکلیف اتمام‌یافته فقط قابل مشاهده‌ی وضعیت است',
        ]);
    }

    private static function attachmentPayload(int $attachmentId, array $file, int $sortOrder): array
    {
        return [
            'attachment_id' => $attachmentId,
            'file_url' => Assignment::attachmentFileUrl($attachmentId),
            'file_name' => $file['file_name'],
            'mime_type' => $file['mime_type'],
            'file_size' => $file['file_size'],
            'sort_order' => $sortOrder,
        ];
    }

    private static function sendFile(array $file): never
    {
        $path = AssignmentUpload::diskPath($file['file_url'] ?? null);

        if ($path === null) {
            throw new HttpException('فایل یافت نشد', 404);
        }

        $content = file_get_contents($path);

        if ($content === false) {
            throw new HttpException('خواندن فایل ممکن نشد', 500);
        }

        $mime = (string) ($file['mime_type'] ?? 'application/octet-stream');

        Response::download(
            $content,
            AssignmentUpload::headerFilename((string) ($file['file_name'] ?? 'file')),
            $mime
        );
    }

    private static function now(): string
    {
        return date('Y-m-d H:i:s');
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
