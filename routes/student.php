<?php

declare(strict_types=1);

use App\Http\Controllers\Student\StudentAttendanceController;
use App\Http\Controllers\Student\StudentDashboardController;
use App\Http\Controllers\Student\StudentLeaveController;
use App\Http\Controllers\Student\StudentReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Student Portal Routes (`/student`, name prefix `student.`)
|--------------------------------------------------------------------------
|
| Protected globally in `bootstrap/app.php` by `['web', 'auth', 'active', 'role:student']`.
|
*/

Route::get('/dashboard', StudentDashboardController::class)->name('dashboard');

// Phase 6.4 — Personal Attendance Standing & Lecture History
Route::get('/attendance', [StudentAttendanceController::class, 'index'])->name('attendance.index');
Route::get('/attendance/sections/{section}', [StudentAttendanceController::class, 'showSection'])
    ->name('attendance.show');

// Phase 7.1 — Student Leave Request Submission & Pending Cancellation
Route::get('/leaves', [StudentLeaveController::class, 'index'])->name('leaves.index');
Route::get('/leaves/create', [StudentLeaveController::class, 'create'])->name('leaves.create');
Route::post('/leaves', [StudentLeaveController::class, 'store'])
    ->middleware('throttle:leave-submit')
    ->name('leaves.store');
Route::patch('/leaves/{leaveRequest}/cancel', [StudentLeaveController::class, 'cancel'])
    ->name('leaves.cancel');

// Phase 8.4 — Personal Attendance CSV & PDF Downloads (Rate-Limited)
Route::middleware('throttle:exports')->group(static function (): void {
    Route::get('/reports/export/csv', [StudentReportController::class, 'exportCsv'])->name('reports.export.csv');
    Route::get('/reports/export/pdf', [StudentReportController::class, 'exportPdf'])->name('reports.export.pdf');
});
