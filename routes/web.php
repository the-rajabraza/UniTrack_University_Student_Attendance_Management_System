<?php

declare(strict_types=1);

use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Shared Web Routes
|--------------------------------------------------------------------------
|
| Root landing redirect, role-aware `/dashboard` dispatcher, and authenticated
| profile management (guarded by `auth` and `active` middleware).
|
*/

Route::get('/', [DashboardRedirectController::class, 'home'])->name('home');

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/dashboard', [DashboardRedirectController::class, 'dashboard'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__ . '/auth.php';
