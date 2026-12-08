# UniTrack Master Execution Roadmap (Phases 1 – 10)

> **Execution Mode**: Strict Sequential Delivery (`1.1 -> 1.2 -> ... -> 10.4`)
> **Total Scope**: **10 Phases**, **41 Sub-Phases**, End-to-End Senior-Grade Full-Stack Delivery
> **Current State**: Complete — **Phases 1–10 (`1.1`–`10.4`) Done & Verified** (Docker + Dokploy Production & Submission Ready).

---

## 1. Visual Phase Dependency Graph

```mermaid
flowchart TD
    P1["Phase 1: Foundation, Laravel 13, MySQL & Bun/Vite"]
    P2["Phase 2: Database Schema, Eloquent Models & Seeders"]
    P3["Phase 3: Auth (Breeze), Student Self-Reg & RBAC"]
    P4["Phase 4: Dark Academic Design System & Fluid App Shell"]
    P5["Phase 5: Academic Catalog, Users & Enrollments"]
    P6["Phase 6: Attendance Engine, Bulk Marking & Audits"]
    P7["Phase 7: Leave Requests, Sync & Shortage Alerts"]
    P8["Phase 8: Role Dashboards, Charts & CSV/PDF Reports"]
    P9["Phase 9: Security Hardening, Full Pest Suite & QA"]
    P10["Phase 10: Optimization, Deployment & Final Docs"]

    P1 --> P2 --> P3 --> P4 --> P5 --> P6 --> P7 --> P8 --> P9 --> P10
```

---

## 2. Complete Phase & Sub-Phase Breakdown

| Phase | Sub-Phases | Key Deliverable | Detail File |
| :--- | :--- | :--- | :--- |
| **Phase 1** | `1.1` Laravel 13 Init<br>`1.2` Laragon MySQL & Env<br>`1.3` Bun + Vite + Tailwind v4<br>`1.4` Pint, Pest & Tooling<br>`1.5` Modular Skeleton & Providers | Clean Laravel 13 repo with Bun/Tailwind v4, dual MySQL DBs, `pint.json`, Pest, strict Eloquent mode, `config/unitrack.php`, `RepositoryServiceProvider` | [phase-01-foundation-and-environment.md](phase-01-foundation-and-environment.md) |
| **Phase 2** | `2.1` Backed Enums & Domain Exceptions<br>`2.2` Core Migrations (11 Tables & Indexes)<br>`2.3` Eloquent Models & Relations<br>`2.4` Factories & Realistic Seeders | Complete 3NF MySQL 8.4 schema (optional `users.email`, no `notifications` table), immutable `AttendanceAudit`, rich academic seed data (Admin, Teachers, Students with & without emails, Departments, Semesters, Courses, Sections, Enrollments) | [phase-02-database-and-domain-modeling.md](phase-02-database-and-domain-modeling.md) |
| **Phase 3** | `3.1` Laravel Breeze (Blade) + Bun Cleanup<br>`3.2` RBAC Middleware, Gates & Policies<br>`3.3` Student Self-Reg & Profile Security<br>`3.4` Dark Cozy Auth Views & Rate Limits | Secure login/logout/password reset, Student self-registration (server-locked `student` role), role-dispatched `/dashboard`, full Policy IDOR guards | [phase-03-authentication-and-rbac.md](phase-03-authentication-and-rbac.md) |
| **Phase 4** | `4.1` Tailwind v4 Dark Blue/White `@theme`<br>`4.2` Fluid Responsive App Shell (Sidebar/Drawer)<br>`4.3` Blade UI Kit & Type-Locked Inputs<br>`4.4` Custom Error Pages & Accessibility | Exclusive dark academic UI library, fluid layouts (`320px–2560px+`), numeric-only/code-locked Alpine inputs, branded `403`/`404`/`419`/`429`/`500` views | [phase-04-design-system-and-app-shell.md](phase-04-design-system-and-app-shell.md) |
| **Phase 5** | `5.1` Repository Contracts & Implementations<br>`5.2` Admin User Management CRUD<br>`5.3` Departments, Semesters & Courses CRUD<br>`5.4` Sections, Teacher Assignment & Enrollments | Complete Repository-Service-Controller academic administration with bulk student enrollment, capacity checks, and strict validation | [phase-05-academic-and-user-management.md](phase-05-academic-and-user-management.md) |
| **Phase 6** | `6.1` Attendance Math & Shortage Calculator<br>`6.2` Class Sessions Scheduling & Guarding<br>`6.3` Sub-60s Mobile-First Bulk Marking<br>`6.4` 24h Edit Window, Override & Audit Viewer | Core attendance engine with single-tap mobile marking, real-time counters, 24h teacher lock, mandatory-reason Admin override, immutable audit ledger | [phase-06-attendance-management-engine.md](phase-06-attendance-management-engine.md) |
| **Phase 7** | `7.1` Student Leave Submission & Overlap Guard<br>`7.2` Teacher Review Queue & Attendance Sync<br>`7.3` Real-Time `<75%` Email-Only Shortage Alerts<br>`7.4` Branded Email Templates & Optional-Email Controls | End-to-end leave workflow syncing approved leave into `attendances` + `attendance_audits`, Email-only shortage & leave notifications strictly for users with an `email` added (zero other channels) | [phase-07-leave-requests-and-notifications.md](phase-07-leave-requests-and-notifications.md) |
| **Phase 8** | `8.1` Role-Specific Dashboards (Admin/Teacher/Student)<br>`8.2` Dark-Theme Chart.js Analytics<br>`8.3` Filterable Reports & Shortage Watchlist<br>`8.4` Formula-Safe CSV & Branded PDF Exports | Fast SQL-aggregated KPIs, conditional Chart.js analytics with 75% reference lines, multi-filter reports, chunked CSV and `laravel-dompdf` PDF reports | [phase-08-dashboards-analytics-and-reports.md](phase-08-dashboards-analytics-and-reports.md) |
| **Phase 9** | `9.1` Security Hardening & Sanitization Audit<br>`9.2` Pest Unit Tests (Math, Services, CSV)<br>`9.3` Pest Feature, RBAC & IDOR Tests<br>`9.4` Pint, N+1 Strict Audit & Responsive QA | Zero security gaps, comprehensive green Pest unit + feature suites, clean `./vendor/bin/pint --test`, verified 360px/768px/1440px/1920px rendering | [phase-09-security-hardening-and-testing.md](phase-09-security-hardening-and-testing.md) |
| **Phase 10** | `10.1` Production Config, Caching & Builds<br>`10.2` Production HTTPS Deployment Runbook<br>`10.3` User Manuals & Database Scripts<br>`10.4` Final Proposal Acceptance Audit | Production-ready deployment runbook, schema SQL export, role-based user guides, final sign-off against every SEN304 proposal objective | [phase-10-optimization-deployment-and-docs.md](phase-10-optimization-deployment-and-docs.md) |

---

## 3. Global Execution Rules Across Every Phase

1. **One Sub-Phase at a Time**: Complete, format, test, and verify sub-phase `X.Y` before advancing to `X.(Y+1)`.
2. **Never Break Previous Phases**: Every sub-phase runs the **entire** Pest suite (`./vendor/bin/pest`), not just newly written tests.
3. **Bun-First Discipline**: Always use `bun install`, `bun add`, `bun run dev`, `bun run build`. Never introduce `package-lock.json` unless fallback is explicitly triggered and logged.
4. **Pint Cleanliness**: Run `./vendor/bin/pint` and confirm `./vendor/bin/pint --test` exits `0` at every phase boundary.
5. **Preserve Documentation**: Keep `AGENTS.md` and `docs/` intact when initializing Laravel 13 inside the workspace (see Phase `1.1` safe initialization instructions!).
