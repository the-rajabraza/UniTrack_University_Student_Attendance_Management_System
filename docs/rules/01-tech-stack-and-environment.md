# Rule 01: Tech Stack, Dependencies & Environment Standards

> **Applies To**: Every phase from `Phase 1` through `Phase 10`
> **Local Development Environment**: Windows + **Laragon** (`C:\Laragon\laragon\www\UniTrack_University_Student_Attendance_Management_System`)

---

## 1. Verified Local Toolchain Baseline

All specifications in this project are calibrated against the verified host environment and latest stable official releases:

| Component | Minimum Required | Verified Host Version | Purpose |
| :--- | :--- | :--- | :--- |
| **PHP** | `8.3+` (Laravel 13 mandatory floor) | `8.3.30` (Laragon) | Application runtime |
| **Composer** | `2.7+` | `2.9.4` | PHP dependency management |
| **MySQL** | `8.0+` / `8.4+` (InnoDB, `utf8mb4`) | `8.4.3` (Laragon) | Primary relational database |
| **Bun** | `1.2+` (**Primary JS runtime & package manager**) | `1.3.14` | Frontend package install, Vite dev/build, script execution |
| **Git** | `2.40+` | `2.53.0` | Version control & workflow |
| **Node.js** | Fallback only | `24.14.0` | Emergency fallback only if Bun throws an unresolvable error |

---

## 2. Official Approved Dependency Stack

Use **official, community-standard, latest stable** packages only. Do not introduce unnecessary third-party abstractions.

### 2.1 Backend (Composer — `composer.json`)
| Package | Constraint | Role |
| :--- | :--- | :--- |
| `laravel/framework` | `^13.0` (latest stable `13.x`) | Core MVC framework, Eloquent ORM, Policies, Notifications, Queues |
| `laravel/breeze` (`--dev`) | Latest `^13.0`-compatible | Authentication scaffolding (Blade stack: login, registration, password reset, profile) |
| `barryvdh/laravel-dompdf` | `^3.1` | Official community standard for Blade-to-PDF report generation |
| `laravel/pint` (`--dev`) | Latest (`^1.x`, bundled with Laravel 13) | Opinionated PHP code formatter & linter |
| `pestphp/pest` (`--dev`) | Latest `^3.x` / `^4.x` compatible with Laravel 13 | Primary unit & feature test runner |
| `pestphp/pest-plugin-laravel` (`--dev`) | Matching Pest major version | Laravel HTTP, database, and model test helpers |
| `fakerphp/faker` (`--dev`) | Bundled with Laravel 13 | Realistic factories and seeders |

> **Explicitly Excluded Backend Packages**:
> - Do **not** install `spatie/laravel-permission` (RBAC uses our clean, proposal-compliant `roles` table + Laravel Gates, Policies & Middleware).
> - Do **not** install heavy Excel libraries (`maatwebsite/excel`) when native PHP streamed UTF-8 CSV (`fputcsv` over `StreamedResponse`) is faster, zero-dependency, lower-memory, and easier to harden against formula injection.

### 2.2 Frontend (Bun — `package.json`)
| Package | Constraint | Role |
| :--- | :--- | :--- |
| `tailwindcss` | `^4.0` | Utility-first CSS framework with CSS-first `@theme` tokens |
| `@tailwindcss/vite` | `^4.0` | Native high-speed Tailwind v4 Vite plugin |
| `vite` | Latest `^6.x` / `^7.x` (Laravel 13 default) | Frontend asset bundler & HMR |
| `laravel-vite-plugin` | Latest Laravel 13 default | Blade `@vite` integration |
| `alpinejs` | `^3.14` | Lightweight reactive interactivity (drawers, modals, bulk attendance toggles, type-locked inputs, toasts) |
| `chart.js` | `^4.4` | Dark-theme responsive charts for Admin, Teacher, and Student dashboards |

> **Explicitly Excluded Frontend Packages**:
> - **NEVER** install `bootstrap`, `@popperjs/core`, or `jquery` — Tailwind CSS v4 completely replaces Bootstrap 5.
> - **NEVER** install React, Vue, or Livewire — UniTrack is a clean Blade + Alpine.js + Tailwind v4 MVC application.

---

## 3. Bun-Only Policy & Controlled Fallback Protocol

1. **Always use Bun** for every JavaScript operation:
   - Install dependencies: `bun install`
   - Add runtime dependency: `bun add chart.js alpinejs`
   - Add dev dependency: `bun add -d tailwindcss @tailwindcss/vite`
   - Start HMR dev server: `bun run dev`
   - Build production assets: `bun run build`
   - Run package binaries: `bunx --bun <bin>`
2. **Handling `php artisan breeze:install blade`**:
   - Breeze's installer attempts to run `npm install && npm run build` automatically.
   - Immediately after running `php artisan breeze:install blade --pest`:
     1. Delete `package-lock.json` if Breeze generated one.
     2. Run `bun install` to generate the canonical `bun.lock`.
     3. Verify `bun run build` completes cleanly with zero errors.
3. **Controlled `npm` Fallback Rule**:
   - Use `npm` **ONLY** if a specific command or Vite plugin throws an explicit runtime/compatibility error under Bun on Windows that cannot be resolved via Bun flags.
   - If fallback is ever triggered, document the exact error message and affected command in `docs/README.md` before switching. Never leave mixed lockfiles (`bun.lock` + `package-lock.json`) in the repository.

---

## 4. Laragon MySQL & Environment Configuration

### 4.1 Database Setup (Two Isolated Databases)
Always maintain **two** MySQL databases in Laragon so automated Pest tests never destroy local development/demo data:

| Database Name | Charset / Collation | Used By |
| :--- | :--- | :--- |
| `unitrack_db` | `utf8mb4` / `utf8mb4_unicode_ci` | Local application (`.env`) |
| `unitrack_test` | `utf8mb4` / `utf8mb4_unicode_ci` | Pest automated test suite (`phpunit.xml` / `.env.testing`) |

> **Why MySQL for testing instead of SQLite?**
> Testing against MySQL `8.4` (`unitrack_test`) guarantees exact parity with production foreign-key constraints, strict SQL mode, composite unique indexes, `DATE`/`TIME` comparisons, and case-insensitive collations.

### 4.2 Standard `.env` Keys (Laragon Local)
Document every key in `.env.example` (never commit real `.env` secrets):

```dotenv
APP_NAME="UniTrack"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://unitrack.test
APP_TIMEZONE=UTC

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=unitrack_db
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

CACHE_STORE=database
QUEUE_CONNECTION=sync

MAIL_MAILER=log
MAIL_FROM_ADDRESS="noreply@unitrack.edu"
MAIL_FROM_NAME="${APP_NAME}"

# UniTrack Domain Settings
UNITRACK_SHORTAGE_THRESHOLD=75.00
UNITRACK_TEACHER_EDIT_WINDOW_HOURS=24
UNITRACK_EMAIL_ALERTS=true
UNITRACK_SHORTAGE_COOLDOWN_HOURS=24
```

### 4.3 Laragon Pretty URL & Local Serving
- Laragon auto-virtual-hosts projects in `C:\Laragon\laragon\www\` or you can run:
  - Backend: `php artisan serve` (or Laragon Apache/Nginx vhost)
  - Frontend HMR: `bun run dev`
- Ensure `C:\Laragon\laragon\bin\mysql\mysql-8.4.3-winx64\bin` is accessible or start MySQL from the Laragon control panel before running migrations.

---

## 5. Production Architecture (Docker + Dokploy)

UniTrack deploys to production via **Docker Compose on Dokploy** with **zero `.env` committed to Git** (all production secrets are pasted dynamically into Dokploy's Environment tab):

| Service | Container Role | Persistence | Public Domain (via Dokploy Traefik HTTPS) |
| :--- | :--- | :--- | :--- |
| **`app`** | Multi-stage `Dockerfile` (Bun builds Vite assets → Composer installs `--no-dev` → PHP 8.3-FPM + Nginx + Supervisor running `php artisan queue:work`) | **Non-persistent code** (rebuilt fresh on every `git push`); named volume only for `storage/app` | Configured dynamically via Dokploy (`APP_URL`) |
| **`db`** | Official `mysql:8.4` (`utf8mb4_unicode_ci`), private internal network ONLY (`3306` never exposed publicly) | **Persistent named volume** (`unitrack_mysql_data:/var/lib/mysql`) — survives all code redeploys | None (private internal network) |
| **`phpmyadmin`** | Official `phpmyadmin:5` locked via `PMA_ARBITRARY=0` strictly to internal host `db` | Stateless | Configured dynamically via Dokploy (`PMA_ABSOLUTE_URI`) |
