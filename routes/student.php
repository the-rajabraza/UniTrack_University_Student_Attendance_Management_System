<?php

declare(strict_types=1);

use App\Http\Controllers\Student\StudentAttendanceController;
use App\Http\Controllers\Student\StudentDashboardController;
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
