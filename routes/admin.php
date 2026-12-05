<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AdminDashboardController;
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
