<?php

declare(strict_types=1);

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Renders UniTrack's Dark Cozy Academic authenticated portal layout (`layouts.app`).
 */
final class AppLayout extends Component
{
    public function __construct(
        public readonly ?string $title = null,
    ) {}

    public function render(): View
    {
        return view('layouts.app');
    }
}
