# Phase 3: Authentication (Breeze), Student Self-Registration & RBAC

> **Goal**: Install and harden Laravel Breeze (Blade stack) under Bun, implement multi-layer Role-Based Access Control (Middleware + Gates + Policies), enable strictly locked **Student self-registration**, and style all authentication views in UniTrack's dark cozy blue & white academic theme.
> **Prerequisite**: Phase 2 Exit Gate passed.
> **Governing Rules**: [03-security-and-validation.md](../rules/03-security-and-validation.md), [04-ui-ux-dark-theme-system.md](../rules/04-ui-ux-dark-theme-system.md)

---

## Sub-Phase 3.1: Laravel Breeze (Blade Stack) Installation & Bun Lockfile Hygiene — [DONE]

### Objective
Scaffold official Laravel Breeze Blade authentication without introducing Bootstrap or leaving behind `npm` artifacts.

### Steps
1. Install Laravel Breeze via Composer:
   - `composer require laravel/breeze --dev`
2. Run Blade + Pest scaffolding:
   - `php artisan breeze:install blade --pest`
3. Immediately enforce the **Bun-Only** policy:
   - Remove `package-lock.json` if Breeze generated it.
   - Verify `package.json` retains `tailwindcss` (`^4.0`), `@tailwindcss/vite`, `alpinejs`, and `chart.js` (remove any legacy Tailwind v3 PostCSS artifacts if Breeze added them so Tailwind CSS v4 remains pure).
   - Run `bun install && bun run build`.
4. Ensure Breeze auth controllers and requests follow `declare(strict_types=1);` and UniTrack PHPDoc standards.

### Verification
- Breeze auth routes (`login`, `register`, `logout`, `password.request`, `password.reset`, `profile.edit`) appear in `php artisan route:list`.
- `bun run build` passes cleanly; no `package-lock.json` present.

---

## Sub-Phase 3.2: RBAC Middleware, Role Dispatcher, Gates & Resource Policies — [DONE]

### Objective
Enforce zero-trust role separation and fine-grained IDOR prevention across Admin, Teacher, and Student portals.

### Files to Create / Update
- `app/Http/Middleware/EnsureAccountIsActive.php`:
  - Checks `$request->user()?->is_active`; if `false`, logs user out, invalidates session, regenerates CSRF token, and redirects to `login` with flash alert.
- `app/Http/Middleware/EnsureUserHasRole.php`:
  - Accepts variadic slugs (`role:admin`, `role:teacher`, `role:admin,teacher`).
  - Returns `403 Forbidden` if user's role slug is not permitted.
- Register middleware aliases (`active`, `role`) in `bootstrap/app.php`.
- Role-aware `/dashboard` dispatcher route in `routes/web.php`:
  - Redirects `admin -> admin.dashboard`, `teacher -> teacher.dashboard`, `student -> student.dashboard`.
- Gates in `AppServiceProvider`:
  - `manage-academic-catalog`, `override-attendance`, `view-university-reports`, `mark-attendance`.
- Policies (`app/Policies/`):
  - `UserPolicy`, `DepartmentPolicy`, `SemesterPolicy`, `CoursePolicy`, `SectionPolicy`, `EnrollmentPolicy`, `ClassSessionPolicy`, `AttendancePolicy`, `LeaveRequestPolicy`.
  - Key IDOR rules:
    - `SectionPolicy::view`: Admin OR assigned Teacher (`$section->teacher_id === $user->id`) OR actively enrolled Student.
    - `ClassSessionPolicy::markAttendance`: Admin OR assigned Teacher within 24h edit window (`! $session->is_locked && $session->isWithinEditWindow()`).
    - `LeaveRequestPolicy::review`: Admin OR assigned Teacher of `$leaveRequest->section`.
    - `LeaveRequestPolicy::cancel`: Student owner ONLY when status is `pending`.

### Verification
- Pest feature tests verify:
  - Student requesting `/admin/*` or `/teacher/*` receives `403`.
  - Teacher requesting `/admin/*` or `/student/*` receives `403`.
  - Deactivated user is forcibly logged out and blocked from login.
  - `/dashboard` routes each role to its dedicated portal.

---

## Sub-Phase 3.3: Hardened Student Self-Registration, Identifier Login & Profile Security — [DONE]

### Objective
Customize Breeze login & registration so users authenticate smoothly via **Roll Number, Employee ID, or optional Email**, students can self-register cleanly with `email` optional while making privilege escalation mathematically impossible, and users can add/update/remove their optional `email` on Profile settings to control email notifications.

### Files to Create / Modify
- `app/Http/Requests/Auth/LoginRequest.php` (uses `SanitizesInput`):
  - Accepts a single `login` input (**Roll Number**, **Employee ID**, or **Email**) + `password`.
  - If `login` contains `@`, authenticates against lowercase `email` (where `email IS NOT NULL`); otherwise authenticates against uppercase `roll_number` OR `employee_id`.
  - Applies rate limiter keyed on `login|ip`.
- `app/Http/Requests/Auth/StudentRegisterRequest.php` (uses `SanitizesInput`):
  - Validates strictly:
    - `name`: person-name regex (no digits or HTML tags), `min:2|max:120`
    - `roll_number`: **required**, strict `CSC-24S-050` Student ID format (`size:11`, `regex:/^[A-Z]{3}-(?:[0-9]{2}[A-Z]|[A-Z][0-9]{2})-[0-9]{3}$/`), unique `users.roll_number`
    - `department_id`: `required|integer|exists:departments,id,is_active,1`
    - `email`: **optional** (`nullable`), normalized lowercase `email:rfc`, `max:191`, unique `users.email` (when provided)
    - `phone`: nullable, digits + optional leading `+`, `regex:/^\+?[0-9]{10,15}$/`
    - `password`: `confirmed`, `Password::min(8)->mixedCase()->numbers()->symbols()`
- `app/Http/Controllers/Auth/RegisteredUserController.php`:
  - Resolves `UserRole::Student` server-side via `RoleRepositoryInterface` (ignores any client `role` / `role_id` / `is_active` payload).
  - Creates active student (with `email = null` if omitted), logs in, regenerates session, redirects to `student.dashboard`.
- `app/Http/Controllers/Auth/AuthenticatedSessionController.php`:
  - Blocks inactive users on login with clear message; records `last_login_at` timestamp on successful login; regenerates session.
- `app/Http/Requests/ProfileUpdateRequest.php`:
  - Allows updating only `name`, `email` (**nullable** — adding an email opts into email notifications; clearing it stops all emails), and `phone` (strictly blocks changing `role_id`, `roll_number`, `employee_id`, `department_id`, or `is_active`).

### Verification
- Pest feature tests prove:
  - Valid Student self-registration works **both with an email and without an email (`email = null`)**, assigns `UserRole::Student`, and redirects to `student.dashboard`.
  - Users can log in via `roll_number`, `employee_id`, or `email` (when set).
  - Spoofing `role_id=1` (Admin) or `is_active=false` during registration is ignored/blocked; account is STILL `student`.
  - Weak passwords, digits in `name`, invalid `roll_number`, malformed optional `email`, or letters in `phone` return `422` validation errors.
  - Profile update can add/clear optional `email` cleanly and cannot escalate `role_id` or alter `roll_number`.

---

## Sub-Phase 3.4: Dark Cozy Auth UI, Rate Limiters & Auth Verification — [DONE]

### Objective
Redesign Breeze's default light auth screens into UniTrack's cohesive **Dark Cozy Academic Blue & White** theme and enable authentication rate limiters.

### Files to Create / Update
- `resources/views/layouts/guest.blade.php`:
  - Centered midnight-slate academic auth shell with UniTrack brand crest, subtitle (*University Student Attendance Management System*), cozy elevated card, responsive across 320px–2560px.
- Auth Blade Views (`resources/views/auth/`):
  - `login.blade.php` (single clean `Roll Number, Employee ID, or Email` field, password show/hide toggle via Alpine.js, remember-me, forgot password, student registration link)
  - `register.blade.php` (Student self-registration with active Department selector, required auto-uppercase Roll Number input, **optional Email field with cozy helper note explaining Email-only alerts**, phone digits-only filter, password strength criteria checklist)
  - `forgot-password.blade.php` (notes cleanly that accounts without an email on file should contact an Administrator for password reset), `reset-password.blade.php`, `confirm-password.blade.php`
- Rate limiters in `AppServiceProvider`:
  - `login` (5/min), `register` (5/hr per IP), `password-reset` (5/hr).

### Verification
- Feature tests verify rate limiting returns `429 Too Many Requests` after threshold breaches.
- `bun run build` compiles dark auth views with zero Tailwind errors.

---

## Phase 3 Exit Gate

- [x] Breeze Blade installed cleanly under Bun with zero `npm` lockfiles or Bootstrap artifacts.
- [x] `EnsureAccountIsActive` and `EnsureUserHasRole` middleware + all 9 Policies implemented and registered.
- [x] Student self-registration forces `student` role server-side and validates all fields strictly.
- [x] All auth pages follow the Dark Cozy Blue & White academic theme and render cleanly on mobile and desktop.
- [x] `./vendor/bin/pint --test`, `./vendor/bin/pest`, and `bun run build` all exit `0`.
