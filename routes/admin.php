<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\EnrollmentController;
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
