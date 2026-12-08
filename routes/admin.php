<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AttendanceAuditController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\ClassSessionController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\EnrollmentController;
use App\Http\Controllers\Admin\LeaveReviewController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SectionController;
use App\Http\Controllers\Admin\SemesterController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Administrator Portal Routes (`/admin`, name prefix `admin.`)
|--------------------------------------------------------------------------
|
| Protected globally in `bootstrap/app.php` by `['web', 'auth', 'active', 'role:admin']`.
|
*/

Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');

// Phase 5.2 — User Management
Route::resource('users', UserController::class)->except(['show', 'destroy']);
Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])
    ->name('users.toggle-status');

// Phase 5.3 — Academic Catalog (Departments, Semesters, Courses)
Route::resource('departments', DepartmentController::class)->except(['show']);
Route::resource('semesters', SemesterController::class)->except(['show']);
Route::resource('courses', CourseController::class)->except(['show']);

// Phase 5.4 — Sections, Teacher Assignment & Student Enrollments
Route::resource('sections', SectionController::class);
Route::post('/sections/{section}/enrollments', [EnrollmentController::class, 'store'])
    ->name('sections.enrollments.store');
Route::patch('/sections/{section}/enrollments/{enrollment}/status', [EnrollmentController::class, 'updateStatus'])
    ->name('sections.enrollments.update-status');

// Phase 6.2 & 6.4 — Admin Class Session Controls, Attendance Override & Global Audit Viewer
Route::get('/sections/{section}/sessions/create', [ClassSessionController::class, 'create'])
    ->name('sections.sessions.create');
Route::post('/sections/{section}/sessions', [ClassSessionController::class, 'store'])
    ->name('sections.sessions.store');
Route::patch('/sessions/{session}/toggle-lock', [ClassSessionController::class, 'toggleLock'])
    ->name('sessions.toggle-lock');
Route::delete('/sessions/{session}', [ClassSessionController::class, 'destroy'])
    ->name('sessions.destroy');
Route::get('/sessions/{session}/attendance', [AttendanceController::class, 'edit'])
    ->name('sessions.attendance.edit');
Route::post('/sessions/{session}/attendance', [AttendanceController::class, 'store'])
    ->name('sessions.attendance.store');
Route::get('/audits', [AttendanceAuditController::class, 'index'])
    ->name('audits.index');

// Phase 7.2 — Global Leave Request Supervision & Decision
Route::get('/leaves', [LeaveReviewController::class, 'index'])->name('leaves.index');
Route::patch('/leaves/{leaveRequest}/decide', [LeaveReviewController::class, 'decide'])
    ->name('leaves.decide');

// Phase 8.3 & 8.4 — University Reports, Shortage Watchlist & Throttled CSV/PDF Exports
Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
Route::get('/reports/shortages', [ReportController::class, 'shortages'])->name('reports.shortages');
Route::middleware('throttle:exports')->group(static function (): void {
    Route::get('/reports/export/csv', [ReportController::class, 'exportCsv'])->name('reports.export.csv');
    Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');
    Route::get('/reports/shortages/export/csv', [ReportController::class, 'exportShortagesCsv'])->name('reports.shortages.export.csv');
    Route::get('/reports/shortages/export/pdf', [ReportController::class, 'exportShortagesPdf'])->name('reports.shortages.export.pdf');
});
