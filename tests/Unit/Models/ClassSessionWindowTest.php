<?php

declare(strict_types=1);

use App\Models\ClassSession;
use Carbon\Carbon;

afterEach(function (): void {
    Carbon::setTestNow();
});

it('evaluates exact 24-hour teacher edit window boundaries to the second', function (): void {
    $markedAt = Carbon::parse('2026-10-15 10:00:00');
    $session = new ClassSession([
        'marked_at' => $markedAt,
        'is_locked' => false,
    ]);

    // 23h 59m 59s -> editable
    expect($session->isWithinEditWindow($markedAt->copy()->addHours(23)->addMinutes(59)->addSeconds(59)))->toBeTrue();

    // Exact 24h 00m 00s -> inclusive boundary still editable
    expect($session->isWithinEditWindow($markedAt->copy()->addHours(24)))->toBeTrue();

    // 24h 00m 01s -> window expired
    expect($session->isWithinEditWindow($markedAt->copy()->addHours(24)->addSecond()))->toBeFalse();
});

it('blocks editing immediately when manually locked and falls back to created_at before initial marking', function (): void {
    $createdAt = Carbon::parse('2026-10-15 08:00:00');
    $unmarkedSession = new ClassSession(['marked_at' => null, 'is_locked' => false]);
    $unmarkedSession->created_at = $createdAt;

    expect($unmarkedSession->editWindowExpiresAt()->toDateTimeString())->toBe('2026-10-16 08:00:00')
        ->and($unmarkedSession->isWithinEditWindow($createdAt->copy()->addHours(12)))->toBeTrue()
        ->and($unmarkedSession->isWithinEditWindow($createdAt->copy()->addHours(24)->addSecond()))->toBeFalse();

    $lockedSession = new ClassSession([
        'marked_at' => $createdAt,
        'is_locked' => true,
    ]);

    expect($lockedSession->isWithinEditWindow($createdAt->copy()->addMinutes(5)))->toBeFalse();
});
