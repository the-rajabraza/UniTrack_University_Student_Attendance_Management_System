<?php

declare(strict_types=1);

use App\Enums\AttendanceAuditAction;
use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\SemesterStatus;
use App\Enums\UserRole;
use App\Exceptions\AttendanceEditWindowExpiredException;
use App\Exceptions\DuplicateEnrollmentException;
use App\Exceptions\InvalidDomainTransitionException;
use App\Exceptions\SectionCapacityExceededException;
use App\Models\User;

it('maps user roles to canonical labels, dashboard routes, and dark badge classes', function (): void {
    expect(UserRole::Admin->value)->toBe('admin')
        ->and(UserRole::Admin->label())->toBe('Administrator')
        ->and(UserRole::Admin->dashboardRoute())->toBe('admin.dashboard')
        ->and(UserRole::Teacher->dashboardRoute())->toBe('teacher.dashboard')
        ->and(UserRole::Student->dashboardRoute())->toBe('student.dashboard')
        ->and(UserRole::Student->badgeClasses())->toContain('emerald');
});

it('evaluates attendance status credit weights and mobile short codes accurately', function (): void {
    expect(AttendanceStatus::Present->countsAsAttended())->toBeTrue()
        ->and(AttendanceStatus::Present->shortCode())->toBe('P')
        ->and(AttendanceStatus::Late->countsAsAttended())->toBeTrue()
        ->and(AttendanceStatus::Late->shortCode())->toBe('L')
        ->and(AttendanceStatus::Leave->countsAsAttended())->toBeTrue()
        ->and(AttendanceStatus::Leave->shortCode())->toBe('LV')
        ->and(AttendanceStatus::Absent->countsAsAttended())->toBeFalse()
        ->and(AttendanceStatus::Absent->shortCode())->toBe('A');

    config()->set('unitrack.late_counts_as_present', false);
    expect(AttendanceStatus::Late->countsAsAttended())->toBeFalse();
});

it('identifies terminal leave request states and audit action labels cleanly', function (): void {
    expect(LeaveRequestStatus::Pending->isTerminal())->toBeFalse()
        ->and(LeaveRequestStatus::Approved->isTerminal())->toBeTrue()
        ->and(LeaveRequestStatus::Rejected->isTerminal())->toBeTrue()
        ->and(LeaveRequestStatus::Cancelled->isTerminal())->toBeTrue()
        ->and(AttendanceAuditAction::AdminOverride->label())->toBe('Admin Override')
        ->and(AttendanceAuditAction::LeaveSynced->value)->toBe('leave_synced')
        ->and(EnrollmentStatus::Active->label())->toBe('Active')
        ->and(SemesterStatus::Archived->label())->toBe('Archived');
});

it('formats descriptive messages across all custom domain exceptions', function (): void {
    expect(AttendanceEditWindowExpiredException::forSession(12, 24)->getMessage())
        ->toContain('#12')
        ->toContain('24-hour')
        ->and(AttendanceEditWindowExpiredException::sessionLocked(9)->getMessage())
        ->toContain('locked')
        ->and(DuplicateEnrollmentException::forStudentInSection('CSC-24S-050', 'BSE-6A')->getMessage())
        ->toContain('CSC-24S-050')
        ->and(SectionCapacityExceededException::forSection('BSE-6A', 45)->getMessage())
        ->toContain('45 seats')
        ->and(InvalidDomainTransitionException::fromTo('LeaveRequest', 'approved', 'cancelled')->getMessage())
        ->toContain('approved');
});

it('validates the canonical CSC-24S-050 student id regex strictly', function (): void {
    $validIds = ['CSC-24S-050', 'SEN-24F-001', 'BDS-25S-999', 'CSC-S24-007'];
    foreach ($validIds as $id) {
        expect(preg_match(User::STUDENT_ID_REGEX, $id))->toBe(1, "Expected {$id} to be valid");
    }

    $invalidIds = [
        'FA24-BSE-042', // wrong segment lengths
        'csc-24s-050',  // lowercase rejected before sanitization
        '123-24S-050',  // first 3 must be capital letters
        'CSC-ABC-050',  // middle segment lacks a digit
        'CSC-123-050',  // middle segment lacks a capital letter
        'CSC-24S-50',   // last segment must be 3 digits
        'CSC-24S-05A',  // last segment must be digits only
        'CSC24S050',    // missing hyphens
    ];
    foreach ($invalidIds as $id) {
        expect(preg_match(User::STUDENT_ID_REGEX, $id))->toBe(0, "Expected {$id} to be rejected");
    }
});
