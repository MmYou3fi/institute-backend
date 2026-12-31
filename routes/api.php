<?php

declare(strict_types=1);

use Core\Response;
use Core\Router;
use Core\Database;
use Controllers\AuthController;
use Middlewares\AuthMiddleware;
use Controllers\LandingController;
use Controllers\InfoController;
use Middlewares\RoleMiddleware;
use Controllers\SlideController;
use Controllers\ContentController;
use Controllers\TeacherController;
use Controllers\StudentController;
use Controllers\ImportController;
use Controllers\ProfessorController;
use Controllers\LocationController;
use Controllers\ClassController;
use Controllers\ScheduleController;
use Controllers\TeacherPanelController;
use Controllers\DashboardController;
use Controllers\OnlineClassController;
use Controllers\ScoreController;
use Controllers\ExamController;
use Controllers\AssignmentController;
use Controllers\BackupController;
use Controllers\SupportTicketController;



Router::get('/api/health', function () {
   $result = Database::connection()->query('SELECT 1')->fetchColumn();

   Response::success([
      'status' => 'ok',
      'database' => (int) $result === 1 ? 'connected' : 'unknown',
   ], 'سرویس فعال است');
});

Router::post('/api/auth/login', [AuthController::class, 'login']);

Router::get('/api/auth/me', [AuthController::class, 'me'], [[AuthMiddleware::class, 'handle']]);
Router::post('/api/auth/change-password', [AuthController::class, 'changePassword'], [[AuthMiddleware::class, 'handle']]);

// Public landing page
Router::get('/api/public/landing', [LandingController::class, 'show']);

$admin = [[AuthMiddleware::class, 'handle'], RoleMiddleware::allow('admin')];

// Landing page management (admin only)
Router::put('/api/admin/info', [InfoController::class, 'update'], $admin);
Router::get('/api/admin/slides', [SlideController::class, 'index'], $admin);
Router::post('/api/admin/slides', [SlideController::class, 'store'], $admin);
Router::post('/api/admin/slides/{id}', [SlideController::class, 'update'], $admin);
Router::delete('/api/admin/slides/{id}', [SlideController::class, 'destroy'], $admin);
Router::get('/api/admin/contents', [ContentController::class, 'index'], $admin);
Router::post('/api/admin/contents', [ContentController::class, 'store'], $admin);
Router::post('/api/admin/contents/{id}', [ContentController::class, 'update'], $admin);
Router::delete('/api/admin/contents/{id}', [ContentController::class, 'destroy'], $admin);
// Teacher management (admin only)
Router::get('/api/admin/teachers', [TeacherController::class, 'index'], $admin);
Router::post('/api/admin/teachers', [TeacherController::class, 'store'], $admin);
Router::post('/api/admin/teachers/{id}', [TeacherController::class, 'update'], $admin);
Router::delete('/api/admin/teachers/{id}', [TeacherController::class, 'destroy'], $admin);
Router::post('/api/admin/teachers/{id}/reset-password', [TeacherController::class, 'resetPassword'], $admin);
Router::get('/api/admin/teachers/{id}/schedule', [TeacherController::class, 'schedule'], $admin);
// Student management (admin only)
Router::get('/api/admin/students', [StudentController::class, 'index'], $admin);
Router::post('/api/admin/students', [StudentController::class, 'store'], $admin);
Router::put('/api/admin/students/{id}', [StudentController::class, 'update'], $admin);
Router::delete('/api/admin/students/{id}', [StudentController::class, 'destroy'], $admin);
Router::post('/api/admin/students/{id}/reset-password', [StudentController::class, 'resetPassword'], $admin);
Router::get('/api/admin/students/{id}/schedule', [StudentController::class, 'schedule'], $admin);
// Excel import (admin only)
Router::get('/api/admin/import/{type}/template', [ImportController::class, 'template'], $admin);
Router::post('/api/admin/import/{type}', [ImportController::class, 'import'], $admin);
// Professors on the landing page (admin only)
Router::get('/api/admin/professors', [ProfessorController::class, 'index'], $admin);
Router::post('/api/admin/professors', [ProfessorController::class, 'store'], $admin);
Router::post('/api/admin/professors/{id}', [ProfessorController::class, 'update'], $admin);
Router::delete('/api/admin/professors/{id}', [ProfessorController::class, 'destroy'], $admin);
// Class locations (admin only)
Router::get('/api/admin/locations', [LocationController::class, 'index'], $admin);
Router::post('/api/admin/locations', [LocationController::class, 'store'], $admin);
Router::put('/api/admin/locations/{id}', [LocationController::class, 'update'], $admin);
Router::delete('/api/admin/locations/{id}', [LocationController::class, 'destroy'], $admin);
// Class management (admin only)
Router::post('/api/admin/classes', [ClassController::class, 'store'], $admin);
Router::put('/api/admin/classes/{id}', [ClassController::class, 'update'], $admin);
Router::get('/api/admin/classes', [ClassController::class, 'index'], $admin);
Router::get('/api/admin/classes/{id}', [ClassController::class, 'show'], $admin);
Router::delete('/api/admin/classes/{id}', [ClassController::class, 'destroy'], $admin);
$studentAccess = [[AuthMiddleware::class, 'handle'], RoleMiddleware::allow('student')];
$teacherAccess = [[AuthMiddleware::class, 'handle'], RoleMiddleware::allow('teacher')];

// Student panel
Router::get('/api/student/schedule', [ScheduleController::class, 'student'], $studentAccess);
// Teacher panel
Router::get('/api/teacher/schedule', [ScheduleController::class, 'teacher'], $teacherAccess);
// Whole institute schedule (admin only)
Router::get('/api/admin/schedule', [ScheduleController::class, 'admin'], $admin);
Router::get('/api/teacher/students', [TeacherPanelController::class, 'students'], $teacherAccess);
Router::get('/api/admin/dashboard', [DashboardController::class, 'show'], $admin);

// Online classes (teacher panel)
Router::get('/api/teacher/online-classes', [OnlineClassController::class, 'teacherIndex'], $teacherAccess);
Router::post('/api/teacher/online-classes/apply-link', [OnlineClassController::class, 'applyLink'], $teacherAccess);
Router::post('/api/teacher/online-classes/disable-all', [OnlineClassController::class, 'disableAll'], $teacherAccess);
Router::put('/api/teacher/online-classes/{classId}', [OnlineClassController::class, 'teacherUpdate'], $teacherAccess);
Router::patch('/api/teacher/online-classes/{classId}/status', [OnlineClassController::class, 'teacherStatus'], $teacherAccess);

// Online classes (student panel)
Router::get('/api/student/online-classes', [OnlineClassController::class, 'studentIndex'], $studentAccess);

// Online classes (admin panel)
Router::get('/api/admin/online-classes', [OnlineClassController::class, 'adminIndex'], $admin);
Router::put('/api/admin/online-classes/{classId}', [OnlineClassController::class, 'adminUpdate'], $admin);
Router::patch('/api/admin/online-classes/{classId}/status', [OnlineClassController::class, 'adminStatus'], $admin);
Router::post('/api/admin/online-classes/teachers/{teacherId}/disable-all', [OnlineClassController::class, 'adminDisableTeacher'], $admin);

// Scores (teacher panel)
Router::get('/api/teacher/scores', [ScoreController::class, 'teacherIndex'], $teacherAccess);
Router::post('/api/teacher/scores', [ScoreController::class, 'teacherStore'], $teacherAccess);
Router::get('/api/teacher/scores/assessments/{assessmentId}', [ScoreController::class, 'teacherShow'], $teacherAccess);
Router::put('/api/teacher/scores/assessments/{assessmentId}', [ScoreController::class, 'teacherUpdate'], $teacherAccess);
Router::patch('/api/teacher/scores/assessments/{assessmentId}/finalize', [ScoreController::class, 'teacherFinalize'], $teacherAccess);
Router::delete('/api/teacher/scores/assessments/{assessmentId}', [ScoreController::class, 'teacherDestroy'], $teacherAccess);

// Scores (student panel)
Router::get('/api/student/scores', [ScoreController::class, 'studentIndex'], $studentAccess);
Router::post('/api/student/scores/{scoreId}/protest', [ScoreController::class, 'studentProtest'], $studentAccess);

// Scores (admin panel)
Router::get('/api/admin/scores', [ScoreController::class, 'adminIndex'], $admin);
Router::get('/api/admin/scores/assessments/{assessmentId}', [ScoreController::class, 'adminShow'], $admin);
Router::put('/api/admin/scores/assessments/{assessmentId}', [ScoreController::class, 'adminUpdate'], $admin);
Router::delete('/api/admin/scores/assessments/{assessmentId}', [ScoreController::class, 'adminDestroy'], $admin);

// Online exams (teacher panel)
Router::get('/api/teacher/exams', [ExamController::class, 'teacherIndex'], $teacherAccess);
Router::post('/api/teacher/exams', [ExamController::class, 'teacherStore'], $teacherAccess);
Router::get('/api/teacher/exams/{examId}', [ExamController::class, 'teacherShow'], $teacherAccess);
Router::put('/api/teacher/exams/{examId}', [ExamController::class, 'teacherUpdate'], $teacherAccess);
Router::get('/api/teacher/exams/{examId}/questions', [ExamController::class, 'teacherQuestions'], $teacherAccess);
Router::put('/api/teacher/exams/{examId}/questions', [ExamController::class, 'teacherSaveQuestions'], $teacherAccess);
Router::patch('/api/teacher/exams/{examId}/status', [ExamController::class, 'teacherStatus'], $teacherAccess);
Router::post('/api/teacher/exams/{examId}/close', [ExamController::class, 'teacherClose'], $teacherAccess);
Router::get('/api/teacher/exams/{examId}/status', [ExamController::class, 'teacherStatusView'], $teacherAccess);
Router::get('/api/teacher/exams/{examId}/students/{cId}/attempts', [ExamController::class, 'teacherStudentAttempts'], $teacherAccess);
Router::post('/api/teacher/exams/{examId}/attempts/{attemptId}/reactivate', [ExamController::class, 'teacherReactivate'], $teacherAccess);
Router::delete('/api/teacher/exams/{examId}', [ExamController::class, 'teacherDestroy'], $teacherAccess);

// Online exams (student panel)
Router::get('/api/student/exams', [ExamController::class, 'studentIndex'], $studentAccess);
Router::post('/api/student/exams/{examId}/start', [ExamController::class, 'studentStart'], $studentAccess);
Router::put('/api/student/exams/{examId}/answers', [ExamController::class, 'studentAnswer'], $studentAccess);
Router::post('/api/student/exams/{examId}/exit', [ExamController::class, 'studentExit'], $studentAccess);
Router::post('/api/student/exams/{examId}/submit', [ExamController::class, 'studentSubmit'], $studentAccess);

// Online exams (admin panel) - POST /api/admin/exams does not exist
Router::get('/api/admin/exams', [ExamController::class, 'adminIndex'], $admin);
Router::get('/api/admin/exams/{examId}', [ExamController::class, 'adminShow'], $admin);
Router::put('/api/admin/exams/{examId}', [ExamController::class, 'adminUpdate'], $admin);
Router::get('/api/admin/exams/{examId}/questions', [ExamController::class, 'adminQuestions'], $admin);
Router::put('/api/admin/exams/{examId}/questions', [ExamController::class, 'adminSaveQuestions'], $admin);
Router::patch('/api/admin/exams/{examId}/status', [ExamController::class, 'adminStatus'], $admin);
Router::post('/api/admin/exams/{examId}/close', [ExamController::class, 'adminClose'], $admin);
Router::get('/api/admin/exams/{examId}/status', [ExamController::class, 'adminStatusView'], $admin);
Router::get('/api/admin/exams/{examId}/students/{cId}/attempts', [ExamController::class, 'adminStudentAttempts'], $admin);
Router::post('/api/admin/exams/{examId}/attempts/{attemptId}/reactivate', [ExamController::class, 'adminReactivate'], $admin);
Router::delete('/api/admin/exams/{examId}', [ExamController::class, 'adminDestroy'], $admin);

// Assignments (teacher panel)
Router::get('/api/teacher/assignments', [AssignmentController::class, 'teacherIndex'], $teacherAccess);
Router::post('/api/teacher/assignments', [AssignmentController::class, 'teacherStore'], $teacherAccess);
Router::get('/api/teacher/assignments/{assignmentId}', [AssignmentController::class, 'teacherShow'], $teacherAccess);
Router::put('/api/teacher/assignments/{assignmentId}', [AssignmentController::class, 'teacherUpdate'], $teacherAccess);
Router::post('/api/teacher/assignments/{assignmentId}/attachments', [AssignmentController::class, 'teacherAddAttachments'], $teacherAccess);
Router::delete('/api/teacher/assignments/{assignmentId}/attachments/{attachmentId}', [AssignmentController::class, 'teacherDeleteAttachment'], $teacherAccess);
Router::patch('/api/teacher/assignments/{assignmentId}/status', [AssignmentController::class, 'teacherStatus'], $teacherAccess);
Router::post('/api/teacher/assignments/{assignmentId}/close', [AssignmentController::class, 'teacherClose'], $teacherAccess);
Router::get('/api/teacher/assignments/{assignmentId}/status', [AssignmentController::class, 'teacherStatusView'], $teacherAccess);
Router::get('/api/teacher/assignments/{assignmentId}/students/{cId}/submissions', [AssignmentController::class, 'teacherStudentSubmissions'], $teacherAccess);
Router::post('/api/teacher/assignments/{assignmentId}/students/{cId}/reopen', [AssignmentController::class, 'teacherReopen'], $teacherAccess);
Router::delete('/api/teacher/assignments/{assignmentId}', [AssignmentController::class, 'teacherDestroy'], $teacherAccess);

// Assignments (student panel)
Router::get('/api/student/assignments', [AssignmentController::class, 'studentIndex'], $studentAccess);
Router::post('/api/student/assignments/{assignmentId}/submissions', [AssignmentController::class, 'studentSubmit'], $studentAccess);
Router::get('/api/student/assignments/{assignmentId}/submissions', [AssignmentController::class, 'studentSubmissions'], $studentAccess);

// Assignments (admin panel) - POST /api/admin/assignments does not exist
Router::get('/api/admin/assignments', [AssignmentController::class, 'adminIndex'], $admin);
Router::get('/api/admin/assignments/{assignmentId}', [AssignmentController::class, 'adminShow'], $admin);
Router::put('/api/admin/assignments/{assignmentId}', [AssignmentController::class, 'adminUpdate'], $admin);
Router::post('/api/admin/assignments/{assignmentId}/attachments', [AssignmentController::class, 'adminAddAttachments'], $admin);
Router::delete('/api/admin/assignments/{assignmentId}/attachments/{attachmentId}', [AssignmentController::class, 'adminDeleteAttachment'], $admin);
Router::patch('/api/admin/assignments/{assignmentId}/status', [AssignmentController::class, 'adminStatus'], $admin);
Router::post('/api/admin/assignments/{assignmentId}/close', [AssignmentController::class, 'adminClose'], $admin);
Router::get('/api/admin/assignments/{assignmentId}/status', [AssignmentController::class, 'adminStatusView'], $admin);
Router::get('/api/admin/assignments/{assignmentId}/students/{cId}/submissions', [AssignmentController::class, 'adminStudentSubmissions'], $admin);
Router::post('/api/admin/assignments/{assignmentId}/students/{cId}/reopen', [AssignmentController::class, 'adminReopen'], $admin);
Router::delete('/api/admin/assignments/{assignmentId}', [AssignmentController::class, 'adminDestroy'], $admin);

// Assignments (protected private file downloads for any authenticated role)
Router::get('/api/files/submissions/{fileId}', [AssignmentController::class, 'downloadSubmissionFile'], [[AuthMiddleware::class, 'handle']]);
Router::get('/api/files/attachments/{attachmentId}', [AssignmentController::class, 'downloadAttachment'], [[AuthMiddleware::class, 'handle']]);

// Backup and restore (admin only)
Router::get('/api/admin/backup/logs', [BackupController::class, 'logs'], $admin);
Router::get('/api/admin/backup/logs/{backupCode}', [BackupController::class, 'show'], $admin);
Router::post('/api/admin/backup/export', [BackupController::class, 'export'], $admin);
Router::post('/api/admin/backup/restore/validate', [BackupController::class, 'validateRestore'], $admin);
Router::post('/api/admin/backup/restore', [BackupController::class, 'restore'], $admin);

// Support tickets (admin only)
Router::post('/api/admin/support/tickets', [SupportTicketController::class, 'store'], $admin);
Router::get('/api/admin/support/tickets', [SupportTicketController::class, 'index'], $admin);
Router::get('/api/admin/support/tickets/{ticketCode}', [SupportTicketController::class, 'show'], $admin);
Router::get('/api/admin/support/tickets/{ticketCode}/attachments/{attachmentId}', [SupportTicketController::class, 'attachment'], $admin);
