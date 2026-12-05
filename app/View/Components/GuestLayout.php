<?php

declare(strict_types=1);

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Renders UniTrack's Dark Cozy Academic authentication layout (`layouts.guest`).
 */
final class GuestLayout extends Component
{
    public function __construct(
        public readonly ?string $title = null,
        public readonly string $maxWidth = 'max-w-md',
    ) {}

    public function render(): View
    {
        return view('layouts.guest');
    }
}
