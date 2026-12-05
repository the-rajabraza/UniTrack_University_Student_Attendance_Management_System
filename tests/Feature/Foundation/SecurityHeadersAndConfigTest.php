<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;

it('attaches defensive security headers to web responses', function (): void {
    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
});

it('attaches strict-transport-security header over https requests', function (): void {
    $response = $this->get('https://unitrack.test/login');

    $response->assertOk()
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
});

it('exposes expected unitrack domain configuration invariants', function (): void {
    expect(config('unitrack.shortage_threshold'))->toBe(75.0)
        ->and(config('unitrack.teacher_edit_window_hours'))->toBe(24)
        ->and(config('unitrack.late_counts_as_present'))->toBeTrue()
        ->and(config('unitrack.approved_leave_counts_as_present'))->toBeTrue()
        ->and(config('unitrack.notifications.channel'))->toBe('mail');
});

it('enforces eloquent strict mode in testing to catch n+1 and mass-assignment bugs', function (): void {
    expect(Model::preventsLazyLoading())->toBeTrue()
        ->and(Model::preventsSilentlyDiscardingAttributes())->toBeTrue()
        ->and(Model::preventsAccessingMissingAttributes())->toBeTrue();
});
