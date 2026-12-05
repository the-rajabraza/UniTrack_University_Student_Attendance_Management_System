<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\AttendanceAudit;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\LeaveRequest;
use App\Models\Role;
use App\Models\Section;
use App\Models\Semester;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Schema;

it('seeds canonical roles idempotently without duplicating rows', function (): void {
    $this->seed(RoleSeeder::class);
    $this->seed(RoleSeeder::class);

    expect(Role::query()->count())->toBe(3)
        ->and(Role::query()->pluck('slug')->all())
        ->toEqualCanonicalizing(['admin', 'teacher', 'student']);
});

it('seeds the full realistic academic dataset with CSC-24S-050 student ids and optional emails', function (): void {
    $this->seed(DatabaseSeeder::class);

    expect(Department::query()->count())->toBe(3)
        ->and(Semester::query()->count())->toBe(2)
        ->and(Course::query()->where('code', 'SEN-304')->exists())->toBeTrue()
        ->and(Section::query()->count())->toBe(6)
        ->and(Enrollment::query()->count())->toBeGreaterThanOrEqual(60)
        ->and(ClassSession::query()->count())->toBe(72)
        ->and(Attendance::query()->count())->toBeGreaterThan(500)
        ->and(AttendanceAudit::query()->count())->toBeGreaterThanOrEqual(Attendance::query()->count())
        ->and(LeaveRequest::query()->count())->toBe(9)
        ->and(Schema::hasTable('notifications'))->toBeFalse();

    $students = User::query()->withRole(UserRole::Student)->get();
    expect($students)->toHaveCount(30)
        ->and($students->contains('roll_number', 'CSC-24S-050'))->toBeTrue()
        ->and($students->whereNull('email')->count())->toBe(6)
        ->and($students->whereNotNull('email')->count())->toBe(24);

    foreach ($students as $student) {
        expect(preg_match(User::STUDENT_ID_REGEX, (string) $student->roll_number))
            ->toBe(1, "Seeded student roll_number {$student->roll_number} did not match CSC-24S-050 pattern");
    }
});
