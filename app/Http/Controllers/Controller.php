<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

/**
 * Base UniTrack HTTP Controller providing Policy authorization helpers (`$this->authorize()`).
 */
abstract class Controller
{
    use AuthorizesRequests;
}
