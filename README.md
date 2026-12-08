# UniTrack — University Student Attendance Management System

> **Academic Context**: Web Engineering (`SEN304`) — Full-Stack Semester Project
> **Architecture**: Unified Multi-Role Laravel 13 Application (Repository-Based MVC + Service Layer)
> **Design System**: Dark Cozy Academic Blue & White UI (Tailwind CSS v4, Fluid Responsive)
> **Production Deployment**: 3-Service Docker Compose Stack on **Dokploy** (`app`, private persistent `db`, locked-down `phpmyadmin`)

---

## Key Capabilities

### Role-Based Academic Portals
- **Administrator Portal**: Manage Users (Admins, Teachers, Students), Departments, Semesters, Courses, Class Sections, and Bulk Student Enrollments; override locked attendance records anytime with mandatory justification; inspect the immutable audit trail; review university-wide leave queues, shortage reports, and CSV/PDF exports.
- **Teacher Portal**: Schedule class sessions and mark full-section attendance in **under 60 seconds** on mobile or desktop (one-tap `Mark All Present` + individual `Present / Absent / Late / Leave` toggles + instant search/filter); edit attendance within a **24-hour window**; review student leave requests (approvals atomically sync covered sessions and record immutable audit entries); track at-risk students below `75%`.
- **Student Portal**: Safe self-registration (server-forced `student` role), flexible sign-in via **Student ID (`CSC-24S-050`)** or optional Email, real-time per-course attendance percentages, `75.00%` shortage warnings with dynamic **recovery hints** (*"Attend the next N consecutive classes to reach 75%"*), session-by-session history, and online leave request submission/tracking.

### Engineering & Security Highlights
- **Optional Email & Email-Only Notifications**: `users.email` is `NULLABLE UNIQUE`. Users without an email sign in seamlessly via Student ID or Employee ID, and queued email alerts (`ShouldQueue`) check `filled($notifiable->email)` and skip silently with zero errors. Zero in-app notification bell or `notifications` table.
- **Immutable Audit Ledger (`attendance_audits`)**: Every attendance creation, teacher edit, leave-approval sync, and administrator override logs actor, previous status, new status, reason, IP address, and timestamp. Updates and deletes are blocked at the Eloquent model layer (`LogicException`).
- **Analytics & Exports**: Code-split dark-theme Chart.js dashboards with a `75%` threshold indicator, formula-injection-hardened streamed CSV exports (`CsvExportService`), and branded landscape A4 PDF reports via `barryvdh/laravel-dompdf`.
- **Defense-in-Depth Validation**: Server-side `FormRequest` sanitization (`SanitizesInput`) + client-side type-locked Alpine inputs, strict RBAC middleware/gates/policies, and rate-limited auth/leave/export endpoints.

---

## Technology Stack

| Layer | Technology |
| :--- | :--- |
| **Backend** | PHP `8.3+`, Laravel `13.x`, Eloquent ORM, Laravel Breeze (Blade) |
| **Database** | MySQL `8.4` (`utf8mb4_unicode_ci`) |
| **Frontend** | Blade Components, Tailwind CSS v4 (`@tailwindcss/vite`), Alpine.js, Chart.js, Vite |
| **JS Runtime / Manager** | **Bun** (`bun install`, `bun run dev`, `bun run build`) |
| **Reports & Exports** | Streamed CSV (formula-safe) + `barryvdh/laravel-dompdf` (`^3.1`) |
| **Quality & Testing** | **Pest** (`v4`) + **Laravel Pint** (PSR-12 / Laravel preset) |
| **Production Hosting** | Multi-stage **Docker** (`oven/bun:1-alpine` → `composer:2` → `php:8.3-fpm-alpine` + Nginx + Supervisor) on **Dokploy** |

---

## Architecture Overview

```text
HTTP Request
  -> Route & Throttle Middleware
  -> Role Middleware & Policy Authorization
  -> FormRequest (SanitizesInput + Strict Validation)
  -> Thin Controller
  -> Service Layer (Domain Rules, Transactions, Events)
  -> Repository Interface -> Eloquent Repository (Bound in RepositoryServiceProvider)
  -> Eloquent Model -> MySQL 8.4
  -> Dark Responsive Blade View / Streamed CSV / Branded PDF
```

---

## Local Development Quick-Start (Laragon / Windows)

### Prerequisites
- PHP `8.3+`, Composer `2.x`, MySQL `8.4+` (Laragon), and **Bun** `1.x`.

### Setup Steps
```bash
# 1. Install PHP and frontend dependencies (Bun only)
composer install
bun install

# 2. Configure local environment
cp .env.example .env
php artisan key:generate

# 3. Create MySQL databases `unitrack_db` (dev) and `unitrack_test` (Pest), then migrate & seed
php artisan migrate --seed

# 4. Build frontend assets (or run `bun run dev` for hot reload)
bun run build

# 5. Start local application server
php artisan serve
```

Visit `http://localhost:8000` to sign in.

### Seeded Demo Accounts (`AcademicDemoSeeder`)

All seeded development accounts share the demo password: **`Password@123`**

| Role | Identifier (Student / Employee ID) | Email | Notes |
| :--- | :--- | :--- | :--- |
| **Administrator** | `ADM-0001` | `admin@unitrack.edu` | Dr. Tariq Mahmood — full system access |
| **Teacher** | `FAC-1001` | `teacher1@unitrack.edu` | Dr. Ayesha Siddiqui (`SEN-304`, `SEN-312`) |
| **Teacher** | `FAC-1002` | `teacher2@unitrack.edu` | Prof. Bilal Ahmed (`CSC-205`) |
| **Teacher** | `FAC-1003` | `teacher3@unitrack.edu` | Dr. Hina Farooq (`BDS-210`, `BDS-308`) |
| **Teacher (No Email)** | `FAC-1004` | *(None — `NULL`)* | Mr. Usman Raza — verifies ID-only login |
| **Student** | `CSC-24S-050` | `student01@unitrack.edu` | Hamza Ali — primary demo student |
| **Students (`02`–`30`)** | `SEN-24F-002` … `BDS-25S-030` | `student02@unitrack.edu` … *(every 5th has no email)* | Includes students both above and below `75%` + pending/approved/rejected leaves |

---

## Production Deployment (Docker + Dokploy)

UniTrack ships ready for **Dokploy** via [Dockerfile](Dockerfile), [docker-compose.yml](docker-compose.yml), and [.env.production.example](.env.production.example):

- **`app`** → Your application HTTPS domain (`APP_URL` in Dokploy Environment; Nginx + PHP 8.3-FPM + Supervisor `queue:work database`; rebuilt fresh from GitHub on every push).
- **`db`** → Private `mysql:8.4` on internal Docker network `unitrack_internal` (**zero public ports**, persistent named volume `unitrack_mysql_data` survives every deploy).
- **`phpmyadmin`** → Your database admin HTTPS domain (`PMA_ABSOLUTE_URI` in Dokploy Environment; locked strictly to internal `db` host via `PMA_ARBITRARY=0`).

See the complete step-by-step runbook in [docs/deployment-guide.md](docs/deployment-guide.md).

---

## Testing & Code Quality

```bash
# Run the full Pest unit + feature + RBAC + security test suite
./vendor/bin/pest

# Verify strict Laravel Pint formatting (PSR-12 / Laravel preset)
./vendor/bin/pint --test

# Verify clean production Vite + Tailwind v4 asset bundle
bun run build

# Verify Laravel production cache compilation (then clear for local dev)
php artisan optimize && php artisan optimize:clear
```

---

## Project Documentation & Artifacts

| Document | Purpose |
| :--- | :--- |
| [docs/user-guide.md](docs/user-guide.md) | Step-by-step Administrator, Teacher, and Student handbooks |
| [docs/deployment-guide.md](docs/deployment-guide.md) | Docker + Dokploy HTTPS deployment, secrets, backups & operations |
| [docs/architecture/system-architecture.md](docs/architecture/system-architecture.md) | Layered MVC + Service + Repository blueprint |
| [docs/architecture/database-schema.md](docs/architecture/database-schema.md) | Full ERD, constraints, indexes, and attendance calculation rules |
| [database/schema/unitrack-schema.sql](database/schema/unitrack-schema.sql) | Standalone MySQL 8.4 DDL schema snapshot |
| [docs/README.md](docs/README.md) | Engineering documentation index & completed 10-phase roadmap |
