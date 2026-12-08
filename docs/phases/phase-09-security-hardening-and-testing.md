# Phase 9: Security Hardening, Full Pest Suite, Pint & Responsive QA

> **Goal**: Conduct a ruthless senior-level security audit, fill any remaining unit & feature test gaps in Pest (covering RBAC, IDOR, sanitization, type-locked validation, temporal edit windows, and exports), verify zero N+1 queries, enforce 100% Pint cleanliness, and QA every screen across mobile, tablet, and desktop viewports.
> **Prerequisite**: Phase 8 Exit Gate passed.
> **Governing Rules**: [03-security-and-validation.md](../rules/03-security-and-validation.md), [04-ui-ux-dark-theme-system.md](../rules/04-ui-ux-dark-theme-system.md), [05-testing-performance-and-git.md](../rules/05-testing-performance-and-git.md)

---

## Sub-Phase 9.1: End-to-End Security, Sanitization & OWASP Penetration Checklist — [DONE]

### Objective
Audit every route, controller, Blade template, model, and export against OWASP Top 10 and UniTrack's security rules before finalizing the codebase.

### Audit & Verification Steps
1. **Zero Unsafe Blade Output**: Grep all `resources/views/**/*.blade.php` for `{!!` — confirm zero unescaped user/database values exist anywhere.
2. **Zero Raw SQL Interpolation**: Grep `app/` for `DB::raw`, `whereRaw`, `orderByRaw`, `selectRaw` — confirm every dynamic clause uses parameter bindings or strict allowlists.
3. **Zero Unprotected Models**: Inspect every file in `app/Models/` — confirm explicit `$fillable`, zero `$guarded = []`, and immutable `AttendanceAudit` guards.
4. **Zero Unprotected Routes**: Inspect `php artisan route:list` — confirm every `/admin/*`, `/teacher/*`, and `/student/*` route carries `auth`, `active`, and exact `role:*` middleware, and every state-changing endpoint uses `POST`/`PUT`/`PATCH`/`DELETE` with CSRF protection.
5. **Input Type-Lock Verification**: Confirm every numeric field (`credit_hours`, `capacity`, `per_page`, IDs), phone field, person-name field, academic code field, date/time range, and enum selection rejects malformed/script/wrong-type inputs both client-side and server-side (`422`).
6. **Security Headers & Cookies**: Verify `SecurityHeaders` middleware headers, `HttpOnly` + `SameSite=Lax` + encrypted session cookies, and rate limiters on auth, leave submission, and exports.
7. **Exception & Logging Review**: Confirm custom error pages (`403`, `404`, `419`, `429`, `500`) render cleanly with `APP_DEBUG=false` and no stack traces, credentials, or SQL errors leak to users.

### Verification
- Document any findings fixed during the audit and add regression Pest tests for every fix.

---

## Sub-Phase 9.2: Comprehensive Pest Unit Test Suite — [DONE]

### Objective
Verify complete, rock-solid unit test coverage for all domain math, services, DTOs, enums, sanitizers, and export guards.

### Unit Test Files (`tests/Unit/`)
- `Enums/DomainEnumsTest.php` — all enum cases, labels, attendance weights, terminal leave states.
- `Requests/SanitizesInputTest.php` — whitespace trimming, HTML tag stripping, control character removal, email lowercasing, academic code uppercasing.
- `Services/AttendanceCalculationServiceTest.php` — 0 sessions, exact `75.00%`, `74.99%` shortage, `Late` = 100%, `Leave` = 100%, recovery class formula, safe absence buffer formula, boundary large counts.
- `Services/CsvExportServiceTest.php` — UTF-8 BOM, quoting commas/newlines, neutralizing `=`, `+`, `-`, `@`, `\t`, `\r` formula-injection strings.
- `Models/ClassSessionWindowTest.php` — `23h 59m 59s` editable vs `24h 00m 01s` locked, manual lock override behavior.
- `Models/AttendanceAuditImmutabilityTest.php` — attempting `update()` or `delete()` throws `LogicException`.

### Verification
- `./vendor/bin/pest tests/Unit` passes 100% in under a few seconds.

---

## Sub-Phase 9.3: Comprehensive Pest Feature, RBAC & IDOR Test Suite — [DONE]

### Objective
Verify every user journey and security boundary end-to-end against MySQL `unitrack_test`.

### Feature Test Files (`tests/Feature/`)
- `Auth/AuthenticationAndRegistrationTest.php` — login, logout, password reset, inactive account kickout, **Student self-registration (role lock against privilege escalation)**, rate limit `429`.
- `Auth/RbacBoundaryTest.php` — exhaustive matrix ensuring Guest -> login redirect, Student -> blocked from `/admin` & `/teacher` (`403`), Teacher -> blocked from `/admin` & `/student` (`403`), Admin -> full admin access.
- `Admin/AcademicCrudTest.php` — Users, Departments, Semesters (single current atomicity), Courses, Sections, Teacher role validation, Single/Bulk Enrollments, capacity limits, strict input validation rejections (`422` on letters in numeric fields, invalid codes, invalid dates).
- `Attendance/AttendanceWorkflowTest.php` — session creation, bulk marking, unenrolled student rejection, Teacher IDOR `403`, 24h edit window expiry, Admin override requiring reason, immutable audit ledger assertions.
- `Leave/LeaveWorkflowTest.php` — enrolled-only submission, overlap rejection, cancel pending, Teacher approve -> transactional `attendances` sync + `leave_synced` audit + student notification, Teacher reject -> untouched attendance, Teacher IDOR `403`.
- `Notifications/ShortageNotificationTest.php` — `< 75%` real-time **Email-only (`['mail']`)** dispatch for users with an `email`, strictly **zero** emails/notifications dispatched when `email` is `null`, 24h cooldown deduplication, recovery reset & re-alert, and leave-decision email gating.
- `Reports/DashboardAndExportTest.php` — Admin/Teacher/Student dashboards, report filters, Teacher scoping (zero cross-section leakage), CSV & PDF downloads, export rate limiting.

### Verification
- Full suite `./vendor/bin/pest` passes 100% with zero skipped tests and zero warnings.

---

## Sub-Phase 9.4: Laravel Pint, N+1 Query Profiling & Multi-Viewport Responsive QA — [DONE]

### Objective
Guarantee spotless code formatting, scalable query counts, fast asset bundles, and polished dark-theme UX across every device class.

### Steps
1. **Formatting & Linting**:
   - Run `./vendor/bin/pint` and confirm `./vendor/bin/pint --test` exits `0`.
   - Audit PHP files for complete `declare(strict_types=1);` and accurate PHPDoc comments.
2. **Database & Query Performance Audit**:
   - Confirm `Model::shouldBeStrict(true)` is active across all Pest runs (guarantees zero lazy-loading N+1 queries and zero mass-assignment discards).
   - Inspect MySQL `EXPLAIN` plans on key queries (shortage report, section attendance summary, audit log pagination) verifying composite indexes are used cleanly.
3. **Frontend & Responsive QA Matrix** (Test in desktop & mobile browser dev tools):
   - **Compact Phone (`360×800`)**: Auth pages, Mobile slide-over drawer, Sub-60s Bulk Attendance Marking (44px tap targets, sticky save bar), Student course cards, Leave request form, Reports mobile card view — **zero horizontal overflow**.
   - **Tablet (`768×1024`)**: Adaptive grids, Chart.js resizing, form layouts.
   - **Laptop (`1366×768` / `1440×900`)**: Persistent sidebar, crisp data tables, multi-column KPI & chart dashboards.
   - **Large Desktop (`1920×1080` / `2560×1440`)**: Centered `max-w-[1600px]` fluid shell, balanced whitespace, no stretched inputs or warped charts.
4. **Asset Bundle Check**:
   - Run `bun run build` and verify clean output sizes and separate `charts.js` chunk.

---

## Phase 9 Exit Gate

- [x] All 7 security & OWASP checklist items audited and verified clean.
- [x] Complete Pest Unit + Feature + RBAC + IDOR test suite passes 100% against `unitrack_test`.
- [x] `./vendor/bin/pint --test` exits `0` with zero formatting diffs.
- [x] Zero N+1 queries and verified responsive rendering across `360px`, `768px`, `1440px`, and `1920px+`.
- [x] `bun run build` exits `0`.
