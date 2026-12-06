<?php

declare(strict_types=1);

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\User;
use App\Repositories\Contracts\CourseRepositoryInterface;
use App\Repositories\Contracts\DepartmentRepositoryInterface;
use App\Repositories\Contracts\EnrollmentRepositoryInterface;
use App\Repositories\Contracts\RoleRepositoryInterface;
use App\Repositories\Contracts\SectionRepositoryInterface;
use App\Repositories\Contracts\SemesterRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Eloquent\EloquentCourseRepository;
use App\Repositories\Eloquent\EloquentDepartmentRepository;
use App\Repositories\Eloquent\EloquentEnrollmentRepository;
use App\Repositories\Eloquent\EloquentRoleRepository;
use App\Repositories\Eloquent\EloquentSectionRepository;
use App\Repositories\Eloquent\EloquentSemesterRepository;
use App\Repositories\Eloquent\EloquentUserRepository;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
});

it('resolves all 7 core catalog and user repository interfaces from the container', function (): void {
    expect(app(RoleRepositoryInterface::class))->toBeInstanceOf(EloquentRoleRepository::class)
        ->and(app(UserRepositoryInterface::class))->toBeInstanceOf(EloquentUserRepository::class)
        ->and(app(DepartmentRepositoryInterface::class))->toBeInstanceOf(EloquentDepartmentRepository::class)
        ->and(app(SemesterRepositoryInterface::class))->toBeInstanceOf(EloquentSemesterRepository::class)
        ->and(app(CourseRepositoryInterface::class))->toBeInstanceOf(EloquentCourseRepository::class)
        ->and(app(SectionRepositoryInterface::class))->toBeInstanceOf(EloquentSectionRepository::class)
        ->and(app(EnrollmentRepositoryInterface::class))->toBeInstanceOf(EloquentEnrollmentRepository::class);
});

it('allows an admin to list, filter, create with/without email, update, reset password, and toggle user status', function (): void {
    $admin = User::factory()->admin()->create();
    $department = Department::factory()->create(['code' => 'CSC', 'is_active' => true]);

    // Create Teacher without optional email
    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'role' => UserRole::Teacher->value,
            'name' => 'Prof. Salman Ahmed',
            'employee_id' => 'fac-2040',
            'department_id' => $department->id,
            'email' => '',
            'phone' => '+92 300 5551234',
            'password' => 'StrongPass@123',
            'password_confirmation' => 'StrongPass@123',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('success');

    $teacher = User::query()->where('employee_id', 'FAC-2040')->firstOrFail();
    expect($teacher->isTeacher())->toBeTrue()
        ->and($teacher->email)->toBeNull()
        ->and($teacher->hasNotificationEmail())->toBeFalse()
        ->and($teacher->roll_number)->toBeNull();

    // Create Student with strict CSC-24S-050 format and email
    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'role' => UserRole::Student->value,
            'name' => 'Zainab Noor',
            'roll_number' => 'csc-24s-088',
            'department_id' => $department->id,
            'email' => 'ZAINAB@UNITRACK.EDU',
            'phone' => '',
            'password' => 'StrongPass@123',
            'password_confirmation' => 'StrongPass@123',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.users.index'));

    $student = User::query()->where('roll_number', 'CSC-24S-088')->firstOrFail();
    expect($student->isStudent())->toBeTrue()
        ->and($student->email)->toBe('zainab@unitrack.edu');

    // Filter index cleanly without lazy loading violations
    $this->actingAs($admin)
        ->get(route('admin.users.index', ['search' => 'CSC-24S-088', 'role' => 'student', 'status' => 'active']))
        ->assertOk()
        ->assertSee('Zainab Noor')
        ->assertDontSee('Prof. Salman Ahmed');

    // Admin updates email-less teacher & resets password
    $this->actingAs($admin)
        ->put(route('admin.users.update', $teacher), [
            'role' => UserRole::Teacher->value,
            'name' => 'Dr. Salman Ahmed',
            'employee_id' => 'FAC-2040',
            'department_id' => $department->id,
            'email' => 'salman@unitrack.edu',
            'phone' => '+923005551234',
            'password' => 'ResetPass@2026!',
            'password_confirmation' => 'ResetPass@2026!',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.users.index'));

    $teacher->refresh();
    expect($teacher->name)->toBe('Dr. Salman Ahmed')
        ->and($teacher->email)->toBe('salman@unitrack.edu')
        ->and(Hash::check('ResetPass@2026!', (string) $teacher->password))->toBeTrue();

    // Toggle active status on another user
    $this->actingAs($admin)
        ->patch(route('admin.users.toggle-status', $teacher))
        ->assertRedirect(route('admin.users.index'));

    expect($teacher->refresh()->is_active)->toBeFalse();
});

it('blocks admin self-deactivation, self-demotion, non-admin access, and invalid input types', function (): void {
    $admin = User::factory()->admin()->create(['employee_id' => 'ADM-0001']);
    $teacher = User::factory()->teacher()->create();
    $department = Department::factory()->create(['is_active' => true]);

    // Non-admin blocked with 403
    $this->actingAs($teacher)
        ->get(route('admin.users.index'))
        ->assertForbidden();

    // Admin cannot toggle own active status (Policy -> 403)
    $this->actingAs($admin)
        ->patch(route('admin.users.toggle-status', $admin))
        ->assertForbidden();

    // Admin cannot demote self via update
    $this->actingAs($admin)
        ->put(route('admin.users.update', $admin), [
            'role' => UserRole::Teacher->value,
            'name' => $admin->name,
            'employee_id' => 'ADM-0001',
            'department_id' => $department->id,
            'is_active' => '1',
        ])
        ->assertSessionHas('error');

    expect($admin->fresh()?->isAdmin())->toBeTrue();

    // Reject invalid types: digits in name, malformed Student ID, letters in phone, weak password
    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'role' => UserRole::Student->value,
            'name' => 'Student123',
            'roll_number' => 'INVALID-ID',
            'department_id' => $department->id,
            'phone' => 'phone-text',
            'password' => 'weak',
            'password_confirmation' => 'weak',
        ])
        ->assertSessionHasErrors(['name', 'roll_number', 'phone', 'password']);
});

it('blocks changing a user role once academic records are linked while still allowing role correction on fresh accounts', function (): void {
    $admin = User::factory()->admin()->create();
    $department = Department::factory()->create(['is_active' => true]);

    // 1. Enrolled Student cannot be changed to Teacher
    $enrolledStudent = User::factory()->student()->create(['department_id' => $department->id]);
    $section = Section::factory()->create();
    Enrollment::factory()->create([
        'section_id' => $section->id,
        'student_id' => $enrolledStudent->id,
        'status' => EnrollmentStatus::Active,
    ]);

    $this->actingAs($admin)
        ->put(route('admin.users.update', $enrolledStudent), [
            'role' => UserRole::Teacher->value,
            'name' => $enrolledStudent->name,
            'employee_id' => 'FAC-9001',
            'department_id' => $department->id,
            'is_active' => '1',
        ])
        ->assertSessionHas('error');

    expect($enrolledStudent->fresh()?->isStudent())->toBeTrue();

    // 2. Teacher assigned to a section cannot be changed to Student
    $assignedTeacher = User::factory()->teacher()->create(['department_id' => $department->id]);
    Section::factory()->create(['teacher_id' => $assignedTeacher->id]);

    $this->actingAs($admin)
        ->put(route('admin.users.update', $assignedTeacher), [
            'role' => UserRole::Student->value,
            'name' => $assignedTeacher->name,
            'roll_number' => 'CSC-24S-901',
            'department_id' => $department->id,
            'is_active' => '1',
        ])
        ->assertSessionHas('error');

    expect($assignedTeacher->fresh()?->isTeacher())->toBeTrue();

    // 3. Brand-new user with zero linked records can still have their role corrected
    $freshUser = User::factory()->student()->create(['department_id' => $department->id]);

    $this->actingAs($admin)
        ->put(route('admin.users.update', $freshUser), [
            'role' => UserRole::Teacher->value,
            'name' => $freshUser->name,
            'employee_id' => 'FAC-9002',
            'department_id' => $department->id,
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('success');

    expect($freshUser->fresh()?->isTeacher())->toBeTrue()
        ->and($freshUser->fresh()?->employee_id)->toBe('FAC-9002')
        ->and($freshUser->fresh()?->roll_number)->toBeNull();
});
