# AGENTS.md — UniTrack Engineering Constitution

> **Project**: **UniTrack: University Student Attendance Management System**
> **Academic Context**: Web Engineering (SEN304) — Semester Project (Unified Full-Stack Build)
> **Status**: Planning & Blueprint Complete — **Do NOT scaffold or start coding until explicitly instructed to begin Phase 1.**

This file is the authoritative entrypoint for every AI coding agent and human engineer contributing to **UniTrack**. Read this file and all linked rule/architecture documents **before** creating, modifying, or deleting any code.

---

## 1. Non-Negotiable Core Directives

1. **Follow Phases Sequentially**: Execute work strictly in phase and sub-phase order (`1.1 -> 1.2 -> ... -> 10.4`) defined in [docs/phases/00-roadmap-overview.md](docs/phases/00-roadmap-overview.md). Do not skip ahead or mix unrelated phases in one change.
2. **Stack Lock-In**:
   - **Backend**: PHP `8.3+`, **Laravel `13.x`** (latest stable via Composer), **Eloquent ORM**, **MySQL `8.4+`** (Laragon locally).
   - **Authentication**: **Laravel Breeze (Blade stack)** + dedicated `roles` table + Laravel Middleware, Gates & Policies.
   - **Frontend**: **Blade Components**, **Tailwind CSS v4** (`@tailwindcss/vite`, CSS-first `@theme`), **Alpine.js**, **Chart.js**, **Vite**. (**Bootstrap 5 is permanently replaced by Tailwind CSS v4** — never install or mix Bootstrap.)
   - **JavaScript Runtime & Package Manager**: **Bun ONLY** (`bun install`, `bun add`, `bun run dev`, `bun run build`, `bunx`). Use `npm` **only** if a specific package or command genuinely fails under Bun — and document the fallback immediately. Never commit `package-lock.json` when using Bun.
   - **Exports**: Native streamed CSV (formula-injection hardened) + `barryvdh/laravel-dompdf` for PDF reports.
   - **Testing & Linting**: **Pest** for automated unit & feature tests; **Laravel Pint** (`./vendor/bin/pint`) for code formatting.
3. **Architecture Lock-In (Repository-Based MVC + Service Layer)**:
   - Flow: `Route -> Middleware -> Form Request (Sanitize & Validate) -> Thin Controller -> Service Layer (Business Rules & Transactions) -> Repository Interface / Eloquent Repository -> Eloquent Model -> Blade View`.
   - Controllers **never** execute raw Eloquent queries or embed business calculations (attendance percentages, shortage detection, leave sync, audit creation).
   - Services **always** depend on Repository Interfaces bound in `App\Providers\RepositoryServiceProvider` — never concrete Eloquent models directly where a repository exists.
4. **Role & Account Model**:
   - Three distinct role-based portals: **Administrator** (`admin`), **Teacher** (`teacher`), and **Student** (`student`).
   - **Student Self-Registration** is enabled; the server **always** forces the `student` role (never trust client-supplied role fields).
   - **Teachers** and **Administrators** are provisioned exclusively by Administrators.
   - **Optional Email & Flexible Login**: `users.email` is **optional (`NULLABLE`, unique when present)**. Users authenticate via **Roll Number** (Students), **Employee ID** (Teachers/Admins), or **Email** (if added).
5. **Domain Business Rules (Single Source of Truth in `config/unitrack.php`)**:
   - **Attendance Threshold**: `75.00%` minimum; dropping below triggers real-time shortage status & email alert (if the student has added an email).
   - **Email-Only Notifications (Zero Other Channels)**: UniTrack sends **Email notifications ONLY** (`['mail']`) — **NO** in-app notification bell, **NO** `notifications` database table, **NO** SMS/push/other channels. Every notification strictly checks `filled($notifiable->email)` and skips silently with zero errors when no email is on file.
   - **Status Weights**: `present` = attended (`100%`), `late` = attended (`100%`), `leave` (approved) = excused & counted favorably (`100%` credit), `absent` = `0%`.
   - **Edit Window**: Teachers may create and edit attendance for assigned sections within **24 hours** of the session marking timestamp. Administrators may override at any time.
   - **Immutable Audit Trail**: Every attendance creation, teacher edit, leave-approval sync, and admin override writes an immutable record to `attendance_audits` with actor, old status, new status, reason, IP, and timestamp.
6. **Dark-Only Cozy Academic Theme (Blue & White)**:
   - UniTrack is exclusively a **dark, cozy, professional educational UI** built on midnight-slate surfaces, academic cobalt/sky blue accents, and crisp white typography.
   - Responsive across **all** viewport widths (small phones to ultrawide monitors) using fluid Tailwind v4 utilities, CSS Grid/Flexbox, Container Queries, and `clamp()` — never brittle hardcoded pixel breakpoints or manual fixed device widths.
7. **Strict Input Sanitization & Type-Locked Controls**:
   - Every user input is sanitized (`prepareForValidation()`) and validated server-side via dedicated `FormRequest` classes **and** constrained client-side (e.g., numeric fields block non-numeric keystrokes/pastes; codes enforce strict patterns; dates enforce valid logical ranges).
8. **Senior-Level Comments & Formatting**:
   - Every PHP file begins with `declare(strict_types=1);`.
   - Every class, interface, method, enum, policy, and non-trivial Blade/JS block has clean PHPDoc / explanatory comments describing intent, contracts, and invariants.
   - Run `./vendor/bin/pint --test` (and `./vendor/bin/pint` to fix) before completing any sub-phase.

---

## 2. Mandatory Reading Map

Before touching any module, read the governing specification files:

### Engineering Rules (`docs/rules/`)
| File | Governs |
| :--- | :--- |
| [01-tech-stack-and-environment.md](docs/rules/01-tech-stack-and-environment.md) | PHP 8.3+, Laravel 13, Composer, Bun-first workflow & npm fallback, Laragon MySQL 8.4, dependencies |
| [02-architecture-and-coding-standards.md](docs/rules/02-architecture-and-coding-standards.md) | Repository-MVC, Service Layer, DTOs, Enums, Controllers, PHPDoc & commenting standard, Laravel Pint |
| [03-security-and-validation.md](docs/rules/03-security-and-validation.md) | RBAC matrix, Auth/Registration security, Input Sanitization, Type-Locked Inputs, OWASP, Audit & CSV safety |
| [04-ui-ux-dark-theme-system.md](docs/rules/04-ui-ux-dark-theme-system.md) | Dark Cozy Blue & White palette, Tailwind CSS v4 `@theme`, Fonts, Fluid Responsive Design, Chart.js & A11y |
| [05-testing-performance-and-git.md](docs/rules/05-testing-performance-and-git.md) | Pest unit/feature testing standards, N+1 prevention, indexing, caching, Git workflow & Quality Gates |

### Architecture & Schema Blueprints (`docs/architecture/`)
| File | Governs |
| :--- | :--- |
| [system-architecture.md](docs/architecture/system-architecture.md) | Full request lifecycle, folder blueprint, Repository/Service wiring, Policies, Events & Export pipeline |
| [database-schema.md](docs/architecture/database-schema.md) | Complete MySQL 8.4 ERD, 11 domain tables + system tables, columns, foreign keys, indexes, attendance math |

### Execution Phases (`docs/phases/`)
| File | Scope |
| :--- | :--- |
| [00-roadmap-overview.md](docs/phases/00-roadmap-overview.md) | Complete 10-phase / 41-sub-phase execution schedule & verification gates |
| [phase-01-foundation-and-environment.md](docs/phases/phase-01-foundation-and-environment.md) | Phase 1 (`1.1`–`1.5`): Laravel 13, Laragon MySQL, Bun + Vite + Tailwind v4, Pint, Pest, Architecture Skeleton |
| [phase-02-database-and-domain-modeling.md](docs/phases/phase-02-database-and-domain-modeling.md) | Phase 2 (`2.1`–`2.4`): Backed Enums, Config, Migrations, Eloquent Models, Factories & Realistic Seeders |
| [phase-03-authentication-and-rbac.md](docs/phases/phase-03-authentication-and-rbac.md) | Phase 3 (`3.1`–`3.4`): Breeze Blade, Role Middleware, Gates/Policies, Student Self-Registration, Dark Auth UI |
| [phase-04-design-system-and-app-shell.md](docs/phases/phase-04-design-system-and-app-shell.md) | Phase 4 (`4.1`–`4.4`): Dark Theme Tokens, Fluid App Shell, Reusable Blade & Type-Locked Inputs, Error Pages |
| [phase-05-academic-and-user-management.md](docs/phases/phase-05-academic-and-user-management.md) | Phase 5 (`5.1`–`5.4`): Repositories/Services, Admin User CRUD, Departments/Semesters/Courses, Sections & Enrollments |
| [phase-06-attendance-management-engine.md](docs/phases/phase-06-attendance-management-engine.md) | Phase 6 (`6.1`–`6.4`): Attendance Math Service, Class Sessions, Sub-60s Bulk Marking, 24h Window & Audit Log |
| [phase-07-leave-requests-and-notifications.md](docs/phases/phase-07-leave-requests-and-notifications.md) | Phase 7 (`7.1`–`7.4`): Student Leave Requests, Teacher Approve/Reject + Attendance Sync, Email-Only `<75%` Alerts & Templates |
| [phase-08-dashboards-analytics-and-reports.md](docs/phases/phase-08-dashboards-analytics-and-reports.md) | Phase 8 (`8.1`–`8.4`): Role Dashboards, Dark Chart.js Analytics, Filterable Shortage Reports, CSV & PDF Exports |
| [phase-09-security-hardening-and-testing.md](docs/phases/phase-09-security-hardening-and-testing.md) | Phase 9 (`9.1`–`9.4`): Security Hardening, Pest Unit Suite, Pest Feature/RBAC/IDOR Suite, Pint/N+1/Responsive QA |
| [phase-10-optimization-deployment-and-docs.md](docs/phases/phase-10-optimization-deployment-and-docs.md) | Phase 10 (`10.1`–`10.4`): Production Caching & Builds, Deployment Runbook, User/DB Docs, Final Acceptance Audit |

---

## 3. Agent Execution Protocol (Per Sub-Phase)

Whenever executing a sub-phase (e.g., `Phase 2.2`):

1. **Read First**: Re-read the target phase file, the relevant rule files in `docs/rules/`, and `docs/architecture/database-schema.md` or `system-architecture.md`.
2. **Plan Before Editing**: Confirm exact file paths, interface signatures, validation rules, and responsive layout impact.
3. **Implement Cleanly**:
   - Write strict PHP 8.3 code with PHPDoc + concise *why* comments.
   - Keep Controllers thin; place logic in Services and persistence in Repositories.
   - Use Blade components and semantic Tailwind v4 tokens (`bg-canvas`, `bg-surface`, `text-ink`, `bg-accent`, etc.) — avoid arbitrary magic hex colors in templates.
   - Sanitize and strictly validate every input (client type-locking + server `FormRequest`).
4. **Verify Before Declaring Done**:
   - Run `./vendor/bin/pint --test` (zero style violations).
   - Run `php artisan test` / `./vendor/bin/pest` (all existing + newly added tests green).
   - Run `bun run build` whenever CSS/JS/Blade assets change (zero build warnings/errors).
   - Verify no N+1 queries (strict mode active in dev) and test mobile + desktop viewports for UI work.
5. **Update Progress**: Mark the sub-phase complete in [docs/README.md](docs/README.md) and summarize files changed, tests verified, and any risks.

---

## 4. Forbidden Practices (Hard Red Lines)

- **NEVER** install or import Bootstrap CSS/JS or mix multiple CSS frameworks.
- **NEVER** use `npm` unless `bun` explicitly errors on a verified incompatible package/command (and document why).
- **NEVER** put SQL queries or `Model::where(...)` directly inside Controllers or Blade views.
- **NEVER** use `$guarded = []` on Eloquent models; always define explicit `$fillable`.
- **NEVER** render untrusted user input with `{!! $var !!}` in Blade.
- **NEVER** concatenate user input into `DB::raw()`, `whereRaw()`, or `orderByRaw()` without strict allowlists/bindings.
- **NEVER** accept `role`, `role_id`, `is_admin`, or `status` from public registration or user profile forms.
- **NEVER** allow deleting or mutating `attendance_audits` records in application code.
- **NEVER** commit `.env`, database dumps containing real credentials, `vendor/`, `node_modules/`, or `public/build/`.
- **NEVER** skip writing Pest tests or running Pint at the end of a phase.
