# Rule 05: Testing (Pest), Performance, Scalability & Git Workflow

> **Test Runner**: **Pest** (`./vendor/bin/pest` / `php artisan test`)
> **Formatter**: **Laravel Pint** (`./vendor/bin/pint --test`)
> **Quality Ethos**: Every feature is considered **incomplete** until automated Pest tests pass, Pint is clean, queries are N+1-free, and both mobile and desktop layouts verify cleanly.

---

## 1. Pest Testing Strategy & Standards

### 1.1 Test Environment Isolation
- Configure `phpunit.xml` (and `.env.testing`) to run against Laragon MySQL database `unitrack_test` with `RefreshDatabase` (never touch `unitrack_db`!).
- Use fast `BCRYPT_ROUNDS=4`, `CACHE_STORE=array`, `SESSION_DRIVER=array`, `MAIL_MAILER=array`, `QUEUE_CONNECTION=sync` inside `phpunit.xml` so the full suite runs in seconds.

### 1.2 Mandatory Test Coverage Layers

| Layer | Directory | Must Cover |
| :--- | :--- | :--- |
| **Unit Tests** | `tests/Unit/` | `AttendanceCalculationService` (0 sessions, exact 75.00%, 74.99% shortage, Late=100%, Leave=100%, recovery class math, buffer class math), `CsvExportService` (formula-injection escaping `=`, `+`, `-`, `@`), `UserRole` / `AttendanceStatus` enum helpers, 24-hour edit-window boundary logic (`23h59m` allowed vs `24h01m` blocked), Input sanitizer helper. |
| **Feature — Auth & RBAC** | `tests/Feature/Auth/` | Login, logout, password reset, active/deactivated account block, **Student self-registration** (role forced to `student`, spoofed `role_id=admin` rejected/ignored), cross-role route blocking (`403` when Student accesses `/admin` or `/teacher`, etc.). |
| **Feature — Academic CRUD** | `tests/Feature/Admin/` | Admin CRUD for Users, Departments, Semesters, Courses, Sections, Teacher assignment, Student enrollments, duplicate enrollment rejection, section capacity guard, strict validation rejections (letters in numeric fields, malformed course codes, invalid date ranges). |
| **Feature — Attendance & Audits** | `tests/Feature/Attendance/` | Session creation, bulk marking for full section, **Teacher IDOR prevention** (cannot view/mark another teacher's section), **24-hour edit window enforcement**, **Admin override after 24h with mandatory reason**, immutable `attendance_audits` logging on create/edit/override. |
| **Feature — Leave & Email Notifications** | `tests/Feature/Leave/` & `tests/Feature/Notifications/` | Student leave submission (only for actively enrolled sections), overlapping leave validation, Teacher approve -> automatic `attendances` sync to `leave` + `attendance_audits` row (`leave_synced`), Teacher reject -> attendance unchanged, **Email-only** shortage notification sent via `['mail']` when student has an `email` (with 24h cooldown deduplication), and **strictly ZERO emails/notifications dispatched when `email` is `null`**. |
| **Feature — Dashboards & Exports** | `tests/Feature/Reports/` | Role-specific dashboard metrics match SQL truth, multi-filter report queries, shortage list accuracy, CSV export headers/content/formula-escaping, PDF export `200 OK` + `application/pdf` content-type, export rate limiting. |

### 1.3 Writing Clean Pest Tests
- Use expressive `it('...', function () { ... })` descriptions stating exact behavior.
- Use Model Factories (`User::factory()->teacher()`, `Section::factory()`, etc.) — never hardcode magic auto-increment IDs.
- Use `Notification::fake()` and `Mail::fake()` when testing alert dispatches; assert exact recipient and payload.
- Include negative tests (invalid types, unauthorized users, expired edit windows, duplicate records) for every positive happy-path test.

---

## 2. Performance & Scalability Engineering Rules

UniTrack must remain snappy whether tracking 50 students or 50,000+ attendance rows across multiple semesters.

### 2.1 Eloquent Strict Mode (Catch Bugs Early!)
Enable strict model protections in `App\Providers\AppServiceProvider::boot()`:

```php
Model::shouldBeStrict(! app()->isProduction());
```

This enforces three senior safeguards automatically during local development and Pest tests:
1. `preventLazyLoading()` — throws immediately on any N+1 lazy load!
2. `preventSilentlyDiscardingAttributes()` — catches missing `$fillable` columns!
3. `preventAccessingMissingAttributes()` — catches typoed or unselected columns!

### 2.2 Database & Query Scalability Rules
1. **SQL-Side Aggregation**: Compute dashboard totals and section/student attendance summaries with single grouped SQL queries (`COUNT(*)`, `SUM(CASE WHEN status IN ('present','late','leave') THEN 1 ELSE 0 END)`) inside Repositories — **never** load thousands of `Attendance` models into PHP memory to loop and count.
2. **Composite Indexes**: Every foreign key and high-frequency filter pair (`section_id + session_date`, `student_id + status`, `section_id + status`, `notifiable_type + notifiable_id + read_at`) has a dedicated MySQL index (defined in [database-schema.md](../architecture/database-schema.md)).
3. **Strict Pagination**: Paginate every table (`15` per page default, `100` max) using `withQueryString()` to preserve active filters cleanly.
4. **Chunked Streaming for Exports**: Stream CSV downloads via `chunk(500)` inside `StreamedResponse` so memory stays flat (`O(1)`) on large university reports.
5. **Selective Caching**: Cache slow-changing dropdown catalogs (active Departments, Semesters) or heavy Admin overview KPIs briefly with explicit cache invalidation inside respective Services on create/update/delete.
6. **Production Laravel Optimization** (Phase 10):
   - `php artisan config:cache`
   - `php artisan route:cache`
   - `php artisan view:cache`
   - `php artisan event:cache`
   - `composer install --no-dev --optimize-autoloader`
   - `bun run build`

---

## 3. Git & Version Control Standards

### 3.1 `.gitignore` Hygiene
Never commit:
- `.env`, `.env.backup`, `.env.production`
- `/vendor`, `/node_modules`, `/public/build`, `/public/hot`
- `storage/*.key`, `storage/logs/*.log`
- `package-lock.json` (when Bun `bun.lock` is active)
- IDE metadata (`.idea/`, `.vscode/` unless shared intentionally)

### 3.2 Branching & Conventional Commits
- Keep `main` always deployable and green (all Pest tests + Pint passing).
- Use phase or feature branches: e.g. `phase/01-foundation`, `phase/02-database`, `feat/bulk-attendance-marking`.
- Commit messages follow **Conventional Commits**:
  - `feat(attendance): implement 24-hour edit window and immutable audit trail`
  - `fix(leave): prevent overlapping pending leave requests for same section`
  - `test(rbac): add teacher section IDOR authorization feature tests`
  - `docs(phases): update Phase 6 completion status`
  - `style: format PHP files with Laravel Pint`

---

## 4. Universal Sub-Phase Definition of Done (Exit Gate)

No sub-phase (e.g., `3.2`, `6.3`, `8.4`) may be marked `Done` until **all** items below pass:

- [ ] Code matches [system-architecture.md](../architecture/system-architecture.md) (thin controllers, Service Layer, Repository Interfaces, DTOs, Enums).
- [ ] Every created/modified PHP file has `declare(strict_types=1);`, strict types, PHPDoc, and high-signal inline comments.
- [ ] All user inputs are sanitized (`prepareForValidation()`) and type-locked on both client and server.
- [ ] All UI adheres to the Dark Cozy Academic Blue & White theme ([04-ui-ux-dark-theme-system.md](04-ui-ux-dark-theme-system.md)) with zero horizontal overflow across mobile (`360px`), tablet (`768px`), and desktop (`1280px+`).
- [ ] `./vendor/bin/pint --test` exits with code `0`.
- [ ] `./vendor/bin/pest` (all unit & feature tests) exits with code `0` with zero N+1 strict-mode errors.
- [ ] `bun run build` exits with code `0` (whenever frontend assets changed).
- [ ] Status updated cleanly in [docs/README.md](../README.md).
