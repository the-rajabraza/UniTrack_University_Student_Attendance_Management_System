# Phase 2: Database Schema, Eloquent Models, Factories & Seeders

> **Goal**: Build the complete normalized MySQL 8.4 database schema (**11 domain tables** + Laravel system tables — omitting `notifications` since UniTrack uses Email-only alerts), PHP 8.3 Backed Enums, strictly typed Eloquent models with relationships and scopes, model factories, and realistic academic seeders.
> **Prerequisite**: Phase 1 Exit Gate passed.
> **Governing Blueprints**: [database-schema.md](../architecture/database-schema.md), [02-architecture-and-coding-standards.md](../rules/02-architecture-and-coding-standards.md)

---

## Sub-Phase 2.1: Backed PHP 8.3 Enums & Custom Domain Exceptions — [DONE]

### Objective
Eliminate magic strings and ambiguous return values by establishing strongly typed Enums and domain exceptions used throughout models, requests, services, and Blade views.

### Files to Create
- `app/Enums/UserRole.php` (`admin`, `teacher`, `student` + `label()`, `dashboardRoute()`, `badgeClasses()`)
- `app/Enums/AttendanceStatus.php` (`present`, `absent`, `late`, `leave` + `label()`, `shortCode()`, `countsAsAttended()`, `badgeClasses()`)
- `app/Enums/AttendanceAuditAction.php` (`created`, `updated`, `admin_override`, `leave_synced` + `label()`, `badgeClasses()`)
- `app/Enums/LeaveRequestStatus.php` (`pending`, `approved`, `rejected`, `cancelled` + `label()`, `badgeClasses()`, `isTerminal()`)
- `app/Enums/EnrollmentStatus.php` (`active`, `dropped`, `completed` + `label()`, `badgeClasses()`)
- `app/Enums/SemesterStatus.php` (`upcoming`, `active`, `archived` + `label()`, `badgeClasses()`)
- `app/Exceptions/AttendanceEditWindowExpiredException.php`
- `app/Exceptions/DuplicateEnrollmentException.php`
- `app/Exceptions/SectionCapacityExceededException.php`
- `app/Exceptions/InvalidDomainTransitionException.php`

### Verification
- Unit tests in `tests/Unit/Enums/` confirming every enum case value, `countsAsAttended()` mapping (`present`/`late`/`leave` = `true`, `absent` = `false`), and `dashboardRoute()`.

---

## Sub-Phase 2.2: Core MySQL Migrations, Foreign Keys & Performance Indexes — [DONE]

### Objective
Author clean, well-commented, reversible Laravel migrations in exact dependency order matching [database-schema.md](../architecture/database-schema.md).

### Migrations to Create / Customize (In Dependency Order)
1. `create_roles_table` (`roles`)
2. `create_departments_table` (`departments`)
3. `create_semesters_table` (`semesters`)
4. Customize `create_users_table` (`users` with `role_id` FK `RESTRICT`, `department_id` FK `SET NULL`, **`email` NULLABLE UNIQUE**, `roll_number` unique, `employee_id` unique, `phone`, `is_active`, `last_login_at`, plus `password_reset_tokens` and `sessions`)
5. `create_courses_table` (`courses` with `department_id` FK `RESTRICT`, `code` unique, `credit_hours` unsigned tinyInteger)
6. `create_sections_table` (`sections` with `course_id`, `semester_id`, `teacher_id`, unique `(course_id, semester_id, name)`, composite indexes)
7. `create_enrollments_table` (`enrollments` with `section_id`, `student_id`, `status`, `enrolled_at`, `last_shortage_notified_at`, unique `(section_id, student_id)`)
8. `create_class_sessions_table` (`class_sessions` with `section_id`, `created_by`, `session_date`, `start_time`, `end_time`, `topic`, `marked_at`, `is_locked`, unique `(section_id, session_date, start_time)`)
9. `create_attendances_table` (`attendances` with `class_session_id` FK `CASCADE`, `student_id` FK `RESTRICT`, `marked_by` FK `RESTRICT`, `status`, `remarks`, `marked_at`, unique `(class_session_id, student_id)`)
10. `create_attendance_audits_table` (`attendance_audits` append-only ledger with `created_at` only, no `updated_at`, composite indexes)
11. `create_leave_requests_table` (`leave_requests` with `student_id`, `section_id`, `from_date`, `to_date`, `reason`, `status`, `reviewed_by`, `reviewed_at`, `review_remarks`)

*(Note: Do **not** run `make:notifications-table` — UniTrack uses Email-only notifications strictly for users who have added an `email`.)*

### Implementation Rules
- Every migration must include a descriptive `down()` method dropping tables cleanly without FK errors.
- Explicitly name unique constraints and composite indexes (e.g., `uq_enrollments_section_student`, `idx_class_sessions_section_date`) for clear MySQL error diagnostics and query plan analysis.

### Verification
- `php artisan migrate:fresh` runs with zero warnings/errors on `unitrack_db`.
- `php artisan migrate:rollback && php artisan migrate` proves full reversibility.

---

## Sub-Phase 2.3: Eloquent Models, Relationships, Casts & Immutability Guards — [DONE]

### Objective
Implement all 11 Eloquent domain models with strict `$fillable` allowlists, Backed Enum casts, complete typed relationships, query scopes, and ORM-level audit immutability.

### Files to Create / Update
- `app/Models/Role.php` (`users()` HasMany)
- `app/Models/Department.php` (`users()`, `courses()`, `scopeActive()`)
- `app/Models/Semester.php` (`sections()`, `scopeActive()`, `scopeCurrent()`)
- `app/Models/User.php` (`Notifiable`, `role()`, `department()`, `taughtSections()`, `enrollments()`, `enrolledSections()`, `attendances()`, `leaveRequests()`, helper methods `roleSlug()`, `isAdmin()`, `isTeacher()`, `isStudent()`, `hasRole(UserRole ...$roles)`, `hasNotificationEmail(): bool`)
- `app/Models/Course.php` (`department()`, `sections()`, `scopeActive()`)
- `app/Models/Section.php` (`course()`, `semester()`, `teacher()`, `enrollments()`, `students()`, `classSessions()`, `leaveRequests()`, `scopeActive()`, `scopeForTeacher()`)
- `app/Models/Enrollment.php` (`section()`, `student()`, `scopeActive()`)
- `app/Models/ClassSession.php` (`section()`, `creator()`, `attendances()`, `isWithinEditWindow()`, `editWindowExpiresAt()`)
- `app/Models/Attendance.php` (`classSession()`, `student()`, `marker()`, `audits()`)
- `app/Models/AttendanceAudit.php` (`UPDATED_AT = null`, `attendance()`, `actor()`, **`booted()` throws `LogicException` on `updating` and `deleting`** to guarantee ledger immutability!)
- `app/Models/LeaveRequest.php` (`student()`, `section()`, `reviewer()`, `scopePending()`, `scopeForTeacher()`)

### Verification
- Unit/Feature model tests verify:
  - All relationships resolve properly with eager loading (zero `LazyLoadingViolationException`).
  - Attempting to update or delete an `AttendanceAudit` throws `LogicException`.
  - Mass-assigning unlisted attributes throws `MassAssignmentException` in dev/test strict mode.

---

## Sub-Phase 2.4: Factories & Realistic University Demo Seeders — [DONE]

### Objective
Build rich, realistic factories (with helpful state methods) and idempotent database seeders for instant local testing, UI development, and university project demonstration.

### Files to Create
- Factories (`database/factories/`):
  - `RoleFactory`, `DepartmentFactory`, `SemesterFactory`, `UserFactory` (states: `admin()`, `teacher()`, `student()`, `withoutEmail()`, `inactive()`), `CourseFactory`, `SectionFactory`, `EnrollmentFactory`, `ClassSessionFactory`, `AttendanceFactory`, `AttendanceAuditFactory`, `LeaveRequestFactory`.
- Seeders (`database/seeders/`):
  - `RoleSeeder` (idempotent `firstOrCreate` for `admin`, `teacher`, `student` — required in both dev & production!)
  - `AcademicDemoSeeder` (dev/demo only):
    - 3 Departments (`CS` Computer Science, `SE` Software Engineering, `DS` Data Science)
    - 2 Semesters (`SPR-2026` archived, `FALL-2026` active & current)
    - 1 Admin (`ADM-0001` / `admin@unitrack.edu`), 4 Teachers (`FAC-1001`..`FAC-1004`, with & without optional email), 30 Students (`CSC-24S-001`..`BDS-25S-030` matching strict `XXX-24S-000` format, majority with emails and ~6 intentionally with `email = null` so optional-email login and silent notification skipping are testable out-of-the-box!)
    - 6 Courses (including `SEN-304 Web Engineering`), 6 active Sections, realistic Enrollments
    - 10–15 historical `ClassSession` records per section + realistic `Attendance` records (intentionally leaving ~5 students below `75%` so shortage watchlists, charts, and warnings demonstrate realistically!) + matching `AttendanceAudit` rows + sample `LeaveRequest` records (`pending`, `approved`, `rejected`).
  - `DatabaseSeeder` invoking `RoleSeeder` always and `AcademicDemoSeeder` when not in production.

### Verification
- `php artisan migrate:fresh --seed` completes cleanly on `unitrack_db`.
- Re-running `php artisan db:seed --class=RoleSeeder` is 100% idempotent (no duplicate role errors).

---

## Phase 2 Exit Gate

- [x] All 6 Backed Enums and 4 Domain Exceptions created and tested.
- [x] All 11 domain tables + Laravel system tables migrate cleanly and roll back cleanly (no `notifications` table).
- [x] All 11 Eloquent models have strict `$fillable`, typed relationships, Enum casts, and full PHPDoc.
- [x] `AttendanceAudit` immutability verified by automated Pest test.
- [x] Realistic demo data seeds cleanly via `php artisan migrate:fresh --seed`.
- [x] `./vendor/bin/pint --test` and `./vendor/bin/pest` both exit `0`.
