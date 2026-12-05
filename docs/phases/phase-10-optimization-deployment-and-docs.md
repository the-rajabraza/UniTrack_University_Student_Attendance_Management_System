# Phase 10: Optimization, Production Deployment & Final Documentation

> **Goal**: Prepare UniTrack for smooth production deployment with HTTPS and Laravel runtime caching, deliver database schema scripts and role-based user guides (Proposal Section 9 & 10 deliverables), and perform final acceptance sign-off against every project objective.
> **Prerequisite**: Phase 9 Exit Gate passed.
> **Governing Rules**: [01-tech-stack-and-environment.md](../rules/01-tech-stack-and-environment.md), [05-testing-performance-and-git.md](../rules/05-testing-performance-and-git.md)

---

## Sub-Phase 10.1: Production Hardening, Caching & Asset Build Verification

### Objective
Configure and test all Laravel 13 production optimization commands and production environment templates cleanly.

### Deliverables
- Verified `.env.production.example` template:
  - `APP_ENV=production`
  - `APP_DEBUG=false`
  - `APP_URL=https://unitrack.example.edu`
  - `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_ENCRYPT=true`, `SESSION_SAME_SITE=lax`
  - Production SMTP mail settings & `QUEUE_CONNECTION=database` (for non-blocking email alerts)
  - Strong MySQL credentials (placeholders only — never real secrets)
- Verify Laravel optimization pipeline executes cleanly with zero closure-route or serialization errors:
  - `composer install --no-dev --optimize-autoloader` (tested cleanly)
  - `bun install --frozen-lockfile && bun run build`
  - `php artisan optimize` (`config:cache`, `route:cache`, `view:cache`, `event:cache`)
  - Verify `php artisan optimize:clear` restores clean local development state afterward.

### Verification
- `php artisan optimize` completes with exit code `0` (proving zero unserializable route closures or config issues).

---

## Sub-Phase 10.2: Production Deployment & Maintenance Runbook

### Objective
Author a clear, reproducible deployment and maintenance guide transitioning UniTrack from local Laragon development to a production PHP 8.3+ / MySQL 8+ HTTPS server.

### File to Create
- `docs/deployment-guide.md` covering:
  1. Server prerequisites (PHP 8.3+ extensions: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `gd`/`intl` for DomPDF, Composer, Bun, MySQL 8+, HTTPS/TLS certificate).
  2. Web server document root (`public/` ONLY — never expose project root or `.env`), Nginx/Apache rewrite rules, HTTPS redirect + HSTS.
  3. Step-by-step first deployment commands (`git clone`, `composer install --no-dev --optimize-autoloader`, `bun install --frozen-lockfile && bun run build`, `.env` setup, `php artisan key:generate`, `php artisan migrate --force`, `php artisan db:seed --class=RoleSeeder --force`, `php artisan storage:link`, `php artisan optimize`).
  4. Creating the initial production Administrator account securely via an Artisan command (`php artisan unitrack:create-admin`) rather than shipping default dev passwords!
  5. Ongoing maintenance: automated MySQL `mysqldump` backups, zero-downtime update checklist (`php artisan down` -> migrate -> `optimize` -> `up`), queue worker (`supervisor` / cron) for email alerts, and log rotation.

### Verification
- Dry-run `php artisan unitrack:create-admin` tested via Pest command test (validates required `employee_id`, optional `email`, strong password, assigns `admin` role cleanly).

---

## Sub-Phase 10.3: User Documentation, Database SQL Scripts & Root Project README

### Objective
Deliver the complete documentation artifacts expected in Section 10 of the project proposal (*source code in Git, database scripts, test cases, and user documentation*).

### Files to Create
- Root `README.md`:
  - Project overview (**UniTrack: University Student Attendance Management System**), key features, dark theme showcase summary, tech stack badges, quick-start local setup on Laragon (PHP 8.3+, Composer, Bun, MySQL), demo seeded credentials table, testing (`./vendor/bin/pest`) & linting (`./vendor/bin/pint`) commands, and links to `docs/`.
- `docs/user-guide.md`:
  - Illustrated/step-by-step role handbooks for:
    - **Administrator**: Setting up Departments, Semesters, Courses, Sections, Teachers, Bulk Student Enrollments, Attendance Overrides, Audit Reviews, and University Reports/Exports.
    - **Teacher**: Scheduling Class Sessions, Marking Attendance in Under 60 Seconds (Mobile & Desktop), Editing Within 24 Hours, Reviewing Leave Requests, and Monitoring At-Risk Students.
    - **Student**: Self-Registering Safely, Checking Real-Time Attendance Percentages & Recovery Hints, Responding to `<75%` Alerts, and Submitting/Tracking Leave Requests.
- `database/schema/unitrack-schema.sql`:
  - Clean exported MySQL 8.4 DDL schema snapshot generated from the finalized migrations (for academic inspection / standalone SQL submission alongside Laravel migrations).

### Verification
- SQL dump imports cleanly into a fresh scratch MySQL database with zero syntax or FK errors.

---

## Sub-Phase 10.4: Final Acceptance & Proposal Verification Sign-Off

### Objective
Verify 100% completion of every requirement in `UniTrack_University_Student_Attendance_Management_System.docx` and all user engineering directives.

### Final Sign-Off Checklist
- [ ] **Proposal Objective 1**: Teacher can mark a full class section cleanly in under 60 seconds (mobile & desktop verified).
- [ ] **Proposal Objective 2**: Student has live per-course attendance `%`, 75% shortage warning, recovery hint, and leave submission.
- [ ] **Proposal Objective 3**: Admin has accurate, multi-filter reports, shortage lists, formula-safe CSV exports, and branded PDF exports.
- [ ] **Proposal Objective 4**: Authentication (Breeze + Student self-reg), 3-role RBAC (Middleware + Gates + Policies), 24h edit window, and immutable `attendance_audits` trail verified.
- [ ] **Proposal Objective 5**: Modular Repository-Based MVC + Service Layer + Eloquent ORM + Dark Cozy Blue & White Tailwind CSS v4 Responsive Theme + Pest Tests + Laravel Pint + Deployment Guide delivered.
- [ ] **Toolchain Compliance**: Laravel 13, PHP 8.3+, Composer, Bun-only frontend (`bun.lock`, no stray `package-lock.json`), MySQL 8.4 (Laragon).
- [ ] **Clean Repository**: `./vendor/bin/pint --test` exits `0`, `./vendor/bin/pest` exits `0`, `bun run build` exits `0`, `git status` clean with zero untracked secrets or build artifacts.
- [ ] Update [docs/README.md](../README.md) marking Phases `1`–`10` as `Done`.
