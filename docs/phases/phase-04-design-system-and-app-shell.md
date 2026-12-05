# Phase 4: Dark Cozy Academic Design System, Fluid App Shell & Strict Input Library

> **Goal**: Craft UniTrack's signature **Dark Cozy Professional Educational Theme (Blue & White)** using Tailwind CSS v4 `@theme` tokens, build the fluid responsive multi-role application shell, create a reusable Blade UI + **type-locked strict input component library**, and deliver branded dark error pages.
> **Prerequisite**: Phase 3 Exit Gate passed.
> **Governing Rules**: [04-ui-ux-dark-theme-system.md](../rules/04-ui-ux-dark-theme-system.md), [03-security-and-validation.md](../rules/03-security-and-validation.md)

---

## Sub-Phase 4.1: Tailwind CSS v4 Dark Academic Tokens, Fonts & Base Styles — [DONE]

### Objective
Establish the complete CSS-first design system so every future view consumes consistent semantic tokens with zero arbitrary hex duplication.

### Files to Create / Update
- `resources/css/app.css`:
  - `@import "tailwindcss";`
  - Full `@theme` block from [04-ui-ux-dark-theme-system.md](../rules/04-ui-ux-dark-theme-system.md) (midnight surfaces, cozy slate cards, cobalt/sky blue brand tokens, crisp white/cool-slate text hierarchy, emerald/rose/amber/sky attendance statuses, card/control radii, shadows).
  - Base layer defaults: `html { color-scheme: dark; }`, `body` on `bg-canvas text-ink-primary font-sans antialiased selection:bg-brand-500/30 selection:text-white`.
  - Subtle dark custom scrollbars, `tabular-nums` helper utility for numeric tables, and `@media (prefers-reduced-motion: reduce)` guards.
- Typography setup in layout `<head>`:
  - Preconnected `Plus Jakarta Sans`, `Inter`, and `JetBrains Mono` (`display=swap`), with clean system fallbacks so layout never shifts.
- `resources/js/app.js`:
  - Bootstraps Alpine.js cleanly.
  - Registers global reusable Alpine directives/helpers for strict type-locked input sanitization (`x-data="strictInput('integer')"`, `'phone'`, `'code'`, `'personName'`) blocking disallowed keystrokes and sanitizing pasted text in real time.

### Verification
- `bun run build` succeeds with clean tree-shaken CSS bundle.

---

## Sub-Phase 4.2: Universal Fluid Responsive App Shell (Sidebar, Mobile Drawer & Topbar) — [DONE]

### Objective
Build a calm, distraction-free, role-aware application layout that adapts seamlessly across compact phones (`320px`), tablets (`768px`), laptops (`1280px`), and ultrawide monitors (`2560px+`).

### Files to Create / Update
- `resources/views/layouts/app.blade.php`:
  - Outer shell using Alpine.js state (`sidebarOpen` for mobile drawer, `sidebarCollapsed` optional for desktop).
  - **Mobile/Tablet (`< lg`)**: Sticky topbar (`bg-surface/90 backdrop-blur-md border-b border-border-subtle`) with accessible hamburger button, brand mark, and user profile menu; off-canvas slide-over navigation drawer with dark backdrop, ESC-to-close, and body scroll lock.
  - **Desktop (`>= lg`)**: Fixed cozy left navigation rail (`w-64 bg-surface border-r border-border-subtle`) displaying UniTrack brand mark, active role badge (`Administrator` / `Teacher` / `Student`), grouped role navigation items with active blue indicator (`bg-brand-tint text-brand-400 border-l-2 border-brand-500`), and bottom profile/logout footer.
  - **Main Content Area**: Fluid centered container (`w-full max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 py-5 sm:py-7`) with page header slot (title, subtitle, breadcrumbs, primary action button) and Alpine toast notification stack (`aria-live="polite"`).
- `resources/views/layouts/partials/`:
  - `sidebar-nav.blade.php` (role-specific nav items driven by `UserRole` enum — clean, zero duplication)
  - `topbar.blade.php` (page breadcrumbs, active semester badge, role pill, and quick profile dropdown — no in-app notification bell)
  - `flash-toasts.blade.php` (dismissible dark academic toasts for `success`, `error`, `warning`, `info`)

### Verification
- Rendered layout passes visual inspection with zero horizontal overflow at `360px`, `768px`, `1280px`, and `1920px`.
- Keyboard tabbing, ESC-closing mobile drawer, and ARIA attributes verified.

---

## Sub-Phase 4.3: Reusable Blade Component Library & Strict Type-Locked Inputs — [DONE]

### Objective
Build a modular, well-documented Blade component kit so Phases 5–8 ship rapidly with uniform dark aesthetics, accessible touch targets, and built-in input type locking.

### Components to Create (`resources/views/components/`)
- **UI Primitives (`components/ui/`)**:
  - `card.blade.php` (cozy surface card with optional title, subtitle, header actions slot, `@container` wrapper)
  - `stat-card.blade.php` (KPI tile with icon, `tabular-nums` metric, trend/subtext, semantic accent bar)
  - `button.blade.php` (variants: `primary` cobalt blue, `secondary` elevated slate, `danger` rose, `ghost`; `min-h-[44px]` touch-safe sizing; loading spinner state)
  - `status-badge.blade.php` (renders `AttendanceStatus`, `LeaveRequestStatus`, `EnrollmentStatus`, `UserRole`, or shortage alert pills cleanly)
  - `alert.blade.php` (inline callouts for shortage warnings `<75%`, locked edit-window notices, validation summary)
  - `modal.blade.php` (accessible dark confirmation/action dialog using Alpine.js, backdrop blur, focus trap, ESC close)
  - `empty-state.blade.php` (friendly academic empty state with icon, guidance text, optional CTA)
  - `data-table.blade.php` (responsive wrapper supporting desktop table + mobile stacked cards slot + dark Tailwind pagination links)
  - `progress-bar.blade.php` (attendance % bar automatically switching emerald `>= 80%`, amber `75–79.9%`, rose `< 75%` with subtle `75%` threshold tick mark!)
- **Strict Type-Locked Form Controls (`components/form/`)**:
  - `label.blade.php` (with required indicator)
  - `error.blade.php` (accessible inline rose error message)
  - `text-input.blade.php` (standard sanitized text / person-name mode blocking digits & HTML chars)
  - `numeric-input.blade.php` (**strict digits-only input**: `inputmode="numeric"`, `pattern="[0-9]*"`, live Alpine filter blocking letters, `e`, `+`, `-`, `.`, symbols on keypress AND paste, enforces `min`/`max`)
  - `code-input.blade.php` (**auto-uppercase alphanumeric + hyphen input** for `SEN-304`, `CS`, `FALL-2026`, plus dedicated **auto-dash `student-id` mode** enforcing `CSC-24S-050`: 3 capital letters -> auto `-` -> 3-char letter+number batch -> auto `-` -> 3 digits!)
  - `phone-input.blade.php` (`inputmode="tel"`, allows digits + optional leading `+` only, max 16 chars)
  - `select.blade.php` (dark styled select with custom chevron & clear focus ring)
  - `date-input.blade.php` & `time-input.blade.php` (dark native pickers with dynamic `min`/`max` bindings)
  - `textarea.blade.php` (with live Alpine character counter `0 / max`)

### Verification
- Verify every component has top-of-file Blade doc comment listing props and defaults.
- Verify pasting `"abc123!@#"` into `<x-form.numeric-input>` strips non-digits leaving `"123"`, and pasting `"sen 304$"` into `<x-form.code-input>` sanitizes to `"SEN304"`.

---

## Sub-Phase 4.4: Branded Dark Custom Error Pages & Accessibility Polish — [DONE]

### Objective
Deliver professional UniTrack dark error pages (Proposal Section 6 explicitly requires custom error pages) and shared dark pagination views.

### Files to Create
- `resources/views/errors/layout.blade.php`
- `resources/views/errors/403.blade.php` (Access Denied — role-aware return-to-dashboard CTA)
- `resources/views/errors/404.blade.php` (Page Not Found)
- `resources/views/errors/419.blade.php` (Session Expired — quick reload/login CTA)
- `resources/views/errors/429.blade.php` (Too Many Requests — rate-limit guidance)
- `resources/views/errors/500.blade.php` (Server Error — calm apology without leaking stack traces)
- `resources/views/vendor/pagination/tailwind.blade.php` (customized for dark cozy slate + blue active page pills)

### Verification
- Feature tests assert `403` and `404` responses render custom UniTrack dark templates without leaking debug/internal details.

---

## Phase 4 Exit Gate

- [x] Tailwind v4 dark academic `@theme` tokens & typography compiled via Bun.
- [x] Role-aware fluid app shell (desktop sidebar + mobile drawer + topbar + toast stack) verified across mobile, tablet, and desktop widths.
- [x] Complete Blade UI & strict type-locked input component kit created and documented.
- [x] All 5 custom error pages (`403`, `404`, `419`, `429`, `500`) and dark pagination view in place.
- [x] `./vendor/bin/pint --test`, `./vendor/bin/pest`, and `bun run build` all exit `0`.
