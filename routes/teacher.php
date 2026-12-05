<?php

declare(strict_types=1);

use App\Http\Controllers\Teacher\TeacherDashboardController;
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
