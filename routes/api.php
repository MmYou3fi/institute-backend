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
use Controllers\StatisticController;
use Controllers\TeacherCourseController;
use Controllers\UploadController;
use Controllers\OnlineClassController;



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
Router::get('/api/public/statistics', [StatisticController::class, 'publicIndex']);
Router::get('/api/public/sitemap', [LandingController::class, 'sitemap']);
Router::get('/sitemap.xml', [LandingController::class, 'sitemap']);

$admin = [[AuthMiddleware::class, 'handle'], RoleMiddleware::allow('admin')];

// Landing page management (admin only)
Router::get('/api/admin/landing', [LandingController::class, 'adminShow'], $admin);
Router::put('/api/admin/info', [InfoController::class, 'update'], $admin);
Router::get('/api/admin/slides', [SlideController::class, 'index'], $admin);
Router::post('/api/admin/slides', [SlideController::class, 'store'], $admin);
Router::post('/api/admin/slides/{id}', [SlideController::class, 'update'], $admin);
Router::delete('/api/admin/slides/{id}', [SlideController::class, 'destroy'], $admin);
Router::get('/api/admin/contents', [ContentController::class, 'index'], $admin);
Router::post('/api/admin/contents', [ContentController::class, 'store'], $admin);
Router::post('/api/admin/contents/{id}', [ContentController::class, 'update'], $admin);
Router::delete('/api/admin/contents/{id}', [ContentController::class, 'destroy'], $admin);
// Landing statistics (admin only)
Router::get('/api/admin/statistics', [StatisticController::class, 'index'], $admin);
Router::post('/api/admin/statistics', [StatisticController::class, 'store'], $admin);
Router::put('/api/admin/statistics/{id}', [StatisticController::class, 'update'], $admin);
Router::delete('/api/admin/statistics/{id}', [StatisticController::class, 'destroy'], $admin);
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
Router::get('/api/admin/classes/{id}/sessions', [ClassController::class, 'sessions'], $admin);
Router::delete('/api/admin/classes/{id}', [ClassController::class, 'destroy'], $admin);
Router::post('/api/admin/uploads', [UploadController::class, 'store'], $admin);
$studentAccess = [[AuthMiddleware::class, 'handle'], RoleMiddleware::allow('student')];
$teacherAccess = [[AuthMiddleware::class, 'handle'], RoleMiddleware::allow('teacher')];

// Student panel
Router::get('/api/student/schedule', [ScheduleController::class, 'student'], $studentAccess);
Router::get('/api/student/courses', [ScheduleController::class, 'courses'], $studentAccess);
// Teacher panel
Router::get('/api/teacher/schedule', [ScheduleController::class, 'teacher'], $teacherAccess);
Router::get('/api/teacher/overview', [TeacherCourseController::class, 'overview'], $teacherAccess);
Router::get('/api/teacher/sessions', [TeacherCourseController::class, 'sessions'], $teacherAccess);
Router::patch(
    '/api/teacher/courses/{courseId}/sessions/{sessionId}',
    [TeacherCourseController::class, 'registerSession'],
    $teacherAccess
);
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