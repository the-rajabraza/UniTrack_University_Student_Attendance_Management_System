<?php

declare(strict_types=1);

use App\Http\Controllers\Teacher\AttendanceAuditController;
use App\Http\Controllers\Teacher\AttendanceController;
use App\Http\Controllers\Teacher\ClassSessionController;
use App\Http\Controllers\Teacher\LeaveReviewController;
use App\Http\Controllers\Teacher\TeacherDashboardController;
use App\Http\Controllers\Teacher\TeacherReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Teacher Portal Routes (`/teacher`, name prefix `teacher.`)
|--------------------------------------------------------------------------
|
| Protected globally in `bootstrap/app.php` by `['web', 'auth', 'active', 'role:teacher']`.
|
*/

Route::get('/dashboard', TeacherDashboardController::class)->name('dashboard');

// Phase 6.2 — Assigned Sections & Class Session Scheduling
Route::get('/sections', [ClassSessionController::class, 'index'])->name('sections.index');
Route::get('/sections/{section}', [ClassSessionController::class, 'showSection'])->name('sections.show');
Route::get('/sections/{section}/sessions/create', [ClassSessionController::class, 'create'])
    ->name('sections.sessions.create');
Route::post('/sections/{section}/sessions', [ClassSessionController::class, 'store'])
    ->name('sections.sessions.store');
Route::get('/sessions/{session}/edit', [ClassSessionController::class, 'edit'])->name('sessions.edit');
Route::put('/sessions/{session}', [ClassSessionController::class, 'update'])->name('sessions.update');
Route::delete('/sessions/{session}', [ClassSessionController::class, 'destroy'])->name('sessions.destroy');

// Phase 6.3 — Sub-60s Bulk Section Attendance Marking & 24h Edits
Route::get('/sessions/{session}/attendance', [AttendanceController::class, 'edit'])
    ->name('sessions.attendance.edit');
Route::post('/sessions/{session}/attendance', [AttendanceController::class, 'store'])
    ->name('sessions.attendance.store');

// Phase 6.4 — Section-Scoped Immutable Audit History
Route::get('/audits', [AttendanceAuditController::class, 'index'])->name('audits.index');

// Phase 7.2 — Teacher Leave Review Queue & Automatic Attendance Sync
Route::get('/leaves', [LeaveReviewController::class, 'index'])->name('leaves.index');
Route::patch('/leaves/{leaveRequest}/decide', [LeaveReviewController::class, 'decide'])
    ->name('leaves.decide');

// Phase 8.3 & 8.4 — Section-Scoped Class Reports, Shortage Watchlist & Throttled Exports
Route::get('/reports', [TeacherReportController::class, 'index'])->name('reports.index');
Route::get('/reports/shortages', [TeacherReportController::class, 'shortages'])->name('reports.shortages');
Route::middleware('throttle:exports')->group(static function (): void {
    Route::get('/reports/export/csv', [TeacherReportController::class, 'exportCsv'])->name('reports.export.csv');
    Route::get('/reports/export/pdf', [TeacherReportController::class, 'exportPdf'])->name('reports.export.pdf');
    Route::get('/reports/shortages/export/csv', [TeacherReportController::class, 'exportShortagesCsv'])->name('reports.shortages.export.csv');
    Route::get('/reports/shortages/export/pdf', [TeacherReportController::class, 'exportShortagesPdf'])->name('reports.shortages.export.pdf');
});
