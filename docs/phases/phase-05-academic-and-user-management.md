# Phase 5: Academic Structure, User Management & Enrollment Modules

> **Goal**: Implement the complete Repository + Service + Thin Controller + Dark Responsive UI modules for Administrators to manage Users (Admins, Teachers, Students), Departments, Semesters, Courses, Sections, Teacher Assignments, and Student Enrollments.
> **Prerequisite**: Phase 4 Exit Gate passed.
> **Governing Blueprints**: [system-architecture.md](../architecture/system-architecture.md), [database-schema.md](../architecture/database-schema.md), [02-architecture-and-coding-standards.md](../rules/02-architecture-and-coding-standards.md), [03-security-and-validation.md](../rules/03-security-and-validation.md)

---

## Sub-Phase 5.1: Repository Contracts & Eloquent Implementations (Core Catalog & Users) — [DONE]

### Objective
Build and bind all catalog and user repositories so Services and Controllers stay 100% decoupled from raw Eloquent queries.

### Files to Create
- Contracts (`app/Repositories/Contracts/`):
  - `RoleRepositoryInterface.php`
  - `UserRepositoryInterface.php`
  - `DepartmentRepositoryInterface.php`
  - `SemesterRepositoryInterface.php`
  - `CourseRepositoryInterface.php`
  - `SectionRepositoryInterface.php`
  - `EnrollmentRepositoryInterface.php`
- Eloquent Implementations (`app/Repositories/Eloquent/`):
  - `EloquentRoleRepository.php`
  - `EloquentUserRepository.php` (search by name/email/roll/employee ID, filter by role/department/active, eager-load `role`, `department`)
  - `EloquentDepartmentRepository.php` (eager counts `courses_count`, `users_count`)
  - `EloquentSemesterRepository.php` (with `sections_count`, current semester helper)
  - `EloquentCourseRepository.php` (filter by department/active, eager-load `department`, `sections_count`)
  - `EloquentSectionRepository.php` (filter by semester/course/department/teacher, eager-load `course.department`, `semester`, `teacher`, `activeEnrollments` count)
  - `EloquentEnrollmentRepository.php` (section roster with student details, student active sections, duplicate existence check, bulk insert helper)
- Bind all interfaces in `App\Providers\RepositoryServiceProvider`.

### Verification
- Container resolution test confirms every interface resolves to its concrete Eloquent repository.
- Query tests verify zero `LazyLoadingViolationException` under strict Eloquent mode.

---

## Sub-Phase 5.2: Admin User Management CRUD (Admins, Teachers & Students) — [DONE]

### Objective
Enable Administrators to create, search, filter, edit, and activate/deactivate Admins, Teachers, and Students cleanly while protecting referential integrity and self-lockout.

### Files to Create
- Service: `app/Services/User/UserManagementService.php`
  - Handles role-specific identifier rules (`roll_number` required for Students; `employee_id` required for Teachers/Admins).
  - Prevents an Admin from deactivating or demoting their own currently logged-in account!
  - Wraps writes in `DB::transaction()`.
- Form Requests (`app/Http/Requests/Admin/`):
  - `StoreUserRequest.php`, `UpdateUserRequest.php` (both using `SanitizesInput`, enforcing person-name regex, **optional nullable unique `email`**, uppercase code format for required `roll_number`/`employee_id`, digits-only phone, strong password on create / optional admin password reset on update for accounts without email).
- Controller: `app/Http/Controllers/Admin/UserController.php` (thin resource controller + `toggleStatus` PATCH action).
- Routes in `routes/admin.php`: `admin.users.*` + `admin.users.toggle-status`.
- Dark Responsive Views (`resources/views/admin/users/`):
  - `index.blade.php` (filter bar: search, role, department, status; desktop table + mobile stacked cards; status toggle modal)
  - `create.blade.php` & `edit.blade.php` (Alpine dynamically toggles Roll Number vs Employee ID fields when Role changes, using strict type-locked input components!).

### Verification
- Pest feature tests cover Admin CRUD for Teacher/Student/Admin (both with and without optional `email`), duplicate email/roll/employee ID rejection, Admin password reset, self-deactivation prevention, non-admin `403`, and invalid input type rejections (`422`).

---

## Sub-Phase 5.3: Departments, Semesters & Courses CRUD — [DONE]

### Objective
Deliver clean Admin management for the academic hierarchy (`Department -> Course` and `Semester`).

### Files to Create
- Services (`app/Services/Academic/`):
  - `DepartmentService.php` (prevents deleting a department that still owns courses/users — recommends deactivation instead)
  - `SemesterService.php` (when marking a semester `is_current = true`, atomically clears `is_current` on other semesters inside `DB::transaction()`)
  - `CourseService.php` (validates unique uppercase course code and credit hours `1..6`)
- Form Requests (`app/Http/Requests/Admin/`):
  - `StoreDepartmentRequest`, `UpdateDepartmentRequest` (strict alphanumeric uppercase `code`)
  - `StoreSemesterRequest`, `UpdateSemesterRequest` (`end_date` strictly `after:start_date`, `Rule::enum(SemesterStatus::class)`)
  - `StoreCourseRequest`, `UpdateCourseRequest` (strict course code regex `SEN-304`, strictly integer `credit_hours` `1..6`)
- Controllers (`app/Http/Controllers/Admin/`):
  - `DepartmentController`, `SemesterController`, `CourseController`
- Views (`resources/views/admin/departments/`, `semesters/`, `courses/`):
  - Clean index, create, and edit pages using `<x-form.code-input>`, `<x-form.numeric-input>`, `<x-form.date-input>`, and responsive cards/tables.

### Verification
- Pest feature tests verify:
  - Setting a new current semester unsets the previous one atomically.
  - Submitting text (`"three"`) or out-of-range (`0` or `9`) for `credit_hours` returns `422`.
  - Submitting `end_date <= start_date` for a semester returns `422`.
  - Deleting a department with courses is gracefully blocked with a user-friendly warning.

---

## Sub-Phase 5.4: Sections, Teacher Assignment & Student Enrollments — [DONE]

### Objective
Enable Administrators to instantiate course sections per semester, assign active Teachers, and enroll/drop Students (individually or in bulk) with capacity and duplicate safeguards.

### Files to Create
- Services (`app/Services/Academic/`):
  - `SectionService.php` (enforces unique `(course_id, semester_id, name)`, verifies assigned `teacher_id` holds `UserRole::Teacher` and is active)
  - `EnrollmentService.php` (enforces active `UserRole::Student`, checks section `capacity` limit, rejects/skips duplicates via `DuplicateEnrollmentException`, supports **bulk enrollment** of multiple students in a single transaction, and supports status transition `active -> dropped` or re-activation without destroying historical attendance records!)
- Form Requests (`app/Http/Requests/Admin/`):
  - `StoreSectionRequest`, `UpdateSectionRequest` (`capacity` strictly integer `1..500`, `teacher_id` validated against active teachers)
  - `StoreEnrollmentRequest` (single or `student_ids[]` array validated against active students), `UpdateEnrollmentStatusRequest`
- Controllers (`app/Http/Controllers/Admin/`):
  - `SectionController` (index, create, store, show with roster, edit, update, destroy)
  - `EnrollmentController` (store/bulk-enroll on section, update status `active`/`dropped`)
- Views (`resources/views/admin/sections/`):
  - `index.blade.php` (filter by semester, department, teacher; shows enrollment occupancy bar e.g. `34 / 50`)
  - `create.blade.php`, `edit.blade.php`
  - `show.blade.php` (Section Command View: course/teacher summary + enrolled student roster + quick **Bulk Enroll Students** modal/panel with instant search & multi-select checkboxes!)

### Verification
- Pest feature tests verify:
  - Assigning a Student or Admin as `teacher_id` fails validation (`422`).
  - Enrolling a student beyond `section.capacity` throws/returns graceful error.
  - Enrolling the same student twice in the same section is blocked cleanly.
  - Bulk-enrolling 10 students works atomically in one transaction and displays accurate count.

---

## Phase 5 Exit Gate

- [x] All 7 catalog/user repository interfaces & Eloquent implementations bound and N+1-free.
- [x] Full Admin CRUD working for Users, Departments, Semesters, Courses, Sections, Teacher Assignments, and Single/Bulk Enrollments.
- [x] Every input uses strict type-locked controls client-side and sanitized `FormRequest` validation server-side.
- [x] Responsive dark UI verified on mobile and desktop viewports.
- [x] `./vendor/bin/pint --test`, `./vendor/bin/pest`, and `bun run build` all exit `0`.
