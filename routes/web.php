<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Shared Web Routes
|--------------------------------------------------------------------------
|
| Public landing / root redirect and authenticated cross-role routes
| (role-aware `/dashboard` dispatcher and `/profile` added in Phase 3).
|
*/

Route::view('/', 'welcome')->name('welcome');
