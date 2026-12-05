<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case & Database Isolation
|--------------------------------------------------------------------------
|
| Feature tests run against the isolated MySQL 8.4 `unitrack_test` database
| wrapped in `RefreshDatabase`. Unit tests bind `Tests\TestCase` so container
| configuration (`config('unitrack.*')`) is available without touching MySQL
| unless explicitly needed.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->in('Unit');
