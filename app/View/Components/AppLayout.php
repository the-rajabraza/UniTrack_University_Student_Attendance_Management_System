<?php

declare(strict_types=1);

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Renders UniTrack's Dark Cozy Academic fluid application shell (`layouts.app`).
 */
final class AppLayout extends Component
{
    /**
     * @param string|null                                   $title       Page & document title.
     * @param string|null                                   $subtitle    Optional concise page description.
     * @param list<array{label: string, url?: string|null}> $breadcrumbs Breadcrumb trail shown in topbar.
     */
    public function __construct(
        public readonly ?string $title = null,
        public readonly ?string $subtitle = null,
        public readonly array $breadcrumbs = [],
    ) {}

    public function render(): View
    {
        return view('layouts.app');
    }
}
