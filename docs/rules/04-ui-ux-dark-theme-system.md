# Rule 04: UI/UX — Dark Cozy Academic Theme (Blue & White) & Fluid Responsive System

> **Visual Identity**: Exclusive **Dark-Mode-Only** Cozy Professional Educational Theme
> **Core Palette**: Midnight Academic Slate + Cobalt/Sky Blue + Crisp White
> **CSS Architecture**: **Tailwind CSS v4** (`@import "tailwindcss";` + CSS-first `@theme` tokens via `@tailwindcss/vite`)
> **Interactivity**: Alpine.js (lightweight UI state) + Chart.js (analytics)
> **Design Philosophy**: Calm, low eye-strain, distraction-free, fast, and intrinsically responsive across **every** screen size from 320px phones to 2560px+ ultrawide displays.

---

## 1. Color System (Cozy Midnight Academic Blue & White)

> **Why NO pure `#000000` black?**
> Pure black creates harsh halation against white text during long lecture/grading sessions. UniTrack uses layered deep midnight-navy slates that feel warm, cozy, trustworthy, and unmistakably academic.

### 1.1 Tailwind CSS v4 `@theme` Token Specification (`resources/css/app.css`)

All Blade views and components MUST consume semantic theme tokens rather than raw ad-hoc hex values:

```css
@import "tailwindcss";

@theme {
    /* Typography */
    --font-sans: "Inter", ui-sans-serif, system-ui, -apple-system, sans-serif;
    --font-display: "Plus Jakarta Sans", "Inter", ui-sans-serif, system-ui, sans-serif;
    --font-mono: "JetBrains Mono", ui-monospace, SFMono-Regular, Menlo, monospace;

    /* Layered Dark Cozy Surfaces (Midnight Academic Navy-Slate) */
    --color-canvas: #0B1120;          /* Main page backdrop */
    --color-surface: #111827;         /* Sidebar, topbar, recessed containers */
    --color-surface-card: #151F32;    /* Primary cozy elevated cards & panels */
    --color-surface-elevated: #1C2942;/* Dropdowns, modals, hover states, active pills */
    --color-surface-input: #0F172A;   /* Form inputs & recessed search bars */

    /* Borders & Dividers */
    --color-border-subtle: #1E293B;   /* Hairline card & table dividers */
    --color-border-strong: #334155;   /* Input borders & prominent separators */
    --color-border-accent: #3B82F6;   /* Focused inputs & active selections */

    /* Typography Hierarchy (Crisp White & Cool Academic Slate) */
    --color-ink-primary: #F8FAFC;     /* Headings, primary labels, numbers (WCAG AAA on card) */
    --color-ink-secondary: #CBD5E1;   /* Body copy, table cells (WCAG AA+) */
    --color-ink-muted: #94A3B8;       /* Captions, helper text, timestamps (WCAG AA) */

    /* Brand Academic Blue Palette */
    --color-brand-400: #60A5FA;       /* Soft sky highlights, links, focus glow */
    --color-brand-500: #3B82F6;       /* Interactive accents, active indicators */
    --color-brand-600: #2563EB;       /* Primary CTA buttons (with crisp #FFFFFF text) */
    --color-brand-700: #1D4ED8;       /* Primary CTA hover/pressed */
    --color-brand-tint: #172554;      /* Soft navy-blue active nav / badge fill */

    /* Semantic Attendance & Academic Status Colors */
    --color-status-present: #10B981;  /* Present — calm emerald */
    --color-status-absent: #F43F5E;   /* Absent & Shortage Warning (<75%) — crisp rose */
    --color-status-late: #F59E0B;     /* Late & Approaching Threshold (75-80%) — warm amber */
    --color-status-leave: #38BDF8;    /* Approved/Excused Leave — academic sky blue */

    /* Cozy Soft Elevation Shadows & Radii */
    --radius-card: 0.875rem;          /* 14px soft modern card radius */
    --radius-control: 0.625rem;       /* 10px inputs & buttons */
    --shadow-card: 0 4px 20px -2px rgba(2, 6, 23, 0.45);
    --shadow-modal: 0 20px 50px -12px rgba(2, 6, 23, 0.75);
}
```

### 1.2 Contrast & Visual Restraint Rules
- Primary CTA buttons use `bg-brand-600 hover:bg-brand-500 text-white` (crisp white on academic cobalt blue — contrast ratio `> 5.1:1`).
- Cards use `bg-surface-card border border-border-subtle rounded-[var(--radius-card)] shadow-[var(--shadow-card)]` — cozy, tactile, crisp without neon glows or distracting gradients.
- Status badges use **soft translucent fills with luminous text & subtle ring**, e.g.:
  - Present: `bg-emerald-500/15 text-emerald-300 ring-1 ring-emerald-500/30`
  - Absent / Shortage: `bg-rose-500/15 text-rose-300 ring-1 ring-rose-500/30`
  - Late: `bg-amber-500/15 text-amber-300 ring-1 ring-amber-500/30`
  - Leave: `bg-sky-500/15 text-sky-300 ring-1 ring-sky-500/30`
- Keep generous whitespace (`p-4 sm:p-6`, `gap-4 sm:gap-6`) so dense university timetables and attendance rosters breathe comfortably.

---

## 2. Academic Typography System

| Role | Font Family | Usage | Fluid Scale & Properties |
| :--- | :--- | :--- | :--- |
| **Display & Headings** | `Plus Jakarta Sans` (`600`, `700`) | App brand, page titles, section headers, KPI values | `clamp(1.375rem, 1.1rem + 1.2vw, 1.875rem)` for `h1`, tight tracking (`tracking-tight`) |
| **UI & Body Copy** | `Inter` (`400`, `500`, `600`) | Navigation, forms, buttons, table body, descriptions | `0.875rem`–`1rem`, relaxed line-height (`leading-relaxed`) |
| **Data & Codes** | `JetBrains Mono` (`500`, `600`) | Course codes (`SEN-304`), roll numbers (`FA24-BSE-042`), percentages (`82.50%`), timestamps | Always pair numbers with `tabular-nums` so columns align vertically with zero jitter |

- Load fonts cleanly via preconnected Google Fonts (`display=swap`, subset Latin only) OR self-hosted WOFF2 in `public/fonts/` for offline/zero-CLS performance.

---

## 3. Universal Fluid Responsive Architecture (All Device Sizes)

> **Rule**: **NEVER** hardcode brittle fixed pixel widths (like `w-[1200px]`, `w-[375px]`, or fixed-column tables that overflow on mobile). Every layout must flow intrinsically across **all** viewport widths: compact phones (`320px–480px`), large phones/phablets, tablets (`768px–1024px`), laptops (`1280px–1440px`), desktops (`1920px`), and ultrawides (`2560px+`).

### 3.1 Fluid Layout Patterns
1. **Master Content Container**:
   - Centered max-width fluid shell: `w-full max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 py-5 sm:py-7`.
   - Prevents ultra-wide line lengths on 2K/4K monitors while using full comfortable width on phones and laptops.
2. **Intrinsic Auto-Fit Grids (No Manual Breakpoint Guesswork)**:
   - KPI Stat Cards: `grid grid-cols-[repeat(auto-fit,minmax(min(100%,14.5rem),1fr))] gap-4 sm:gap-5`
   - Course / Section Cards: `grid grid-cols-[repeat(auto-fit,minmax(min(100%,19rem),1fr))] gap-4 sm:gap-6`
   - Filter Bars & Forms: `grid grid-cols-[repeat(auto-fit,minmax(min(100%,13rem),1fr))] gap-3.5`
3. **Tailwind v4 Container Queries (`@container`)**:
   - Wrap reusable dashboard widgets, attendance cards, and charts in `@container` so components adapt to **their parent container's width** (whether in a 1-column mobile stack or a 2-column desktop split).
4. **Adaptive Navigation Shell**:
   - **Mobile & Tablet (`< lg`)**: Sticky sleek top header (`h-16`) with hamburger trigger opening a smooth Alpine.js slide-over drawer (`backdrop-blur-sm`, ESC-to-close, focus trap, scroll lock).
   - **Desktop (`>= lg`)**: Persistent cozy left sidebar (`w-64`, collapsible to icon rail `w-20` if desired) + compact top utility bar (page breadcrumbs, active semester badge, user role pill & profile menu — no in-app notification bell clutter).
5. **Responsive Data Tables & Rosters**:
   - **Standard Lists** (Users, Courses, Sections, Leave Requests, Reports):
     - Below `md`: Structured **mobile card stack** showing key metadata, status badge, and touch-friendly action buttons — zero awkward horizontal page overflow!
     - `md` and above: Crisp full-width table inside a subtle `overflow-x-auto` card container with sticky header and hover row highlight (`hover:bg-surface-elevated/60`).
6. **Sub-60-Second Mobile-First Attendance Marking UI (Flagship UX)**:
   - Designed explicitly so a teacher standing in a lecture hall can mark 50 students from a smartphone in under 1 minute:
     - Top quick-action bar: **"Mark All Present"** one-tap button + live counter pills (`Present: 42 | Absent: 5 | Late: 2 | Leave: 1`) + instant student search filter.
     - Each student row features **4 large segmented pill buttons (`P`, `A`, `L`, `LV` on compact phones; `Present`, `Absent`, `Late`, `Leave` on `sm+`)**, every tap target `>= 44px × 44px`.
     - **Sticky bottom action bar** (`sticky bottom-0`) showing unsaved count, remaining edit-window countdown timer, and one-tap **Save Attendance** primary button.

---

## 4. Dark-Theme Chart.js Styling Standards

All charts (Admin trends, Department attendance comparison, Teacher class distribution, Student per-course progress) share a single helper module `resources/js/charts/theme.js`:

- **Canvas background**: Transparent (inherits `bg-surface-card`).
- **Gridlines**: `rgba(148, 163, 184, 0.10)` (subtle, never noisy).
- **Axis labels & legends**: `#94A3B8` (`Inter`, `12px`).
- **Tooltips**: Background `#0F172A`, border `#334155`, title `#F8FAFC`, body `#CBD5E1`, rounded `10px`, `padding: 12`.
- **Series Palette**: Academic Blue `#3B82F6`, Sky `#38BDF8`, Emerald `#10B981`, Amber `#F59E0B`, Rose `#F43F5E`.
- **75% Threshold Reference Line**: Dashed rose/amber horizontal guideline (`#F43F5E`) on attendance percentage charts so shortage risk is immediately scannable.
- **Responsive Sizing**: Wrap every `<canvas>` inside a relative container (`relative w-full h-64 sm:h-72 lg:h-80`) with `responsive: true, maintainAspectRatio: false`.

---

## 5. Accessibility (WCAG 2.1 AA) & Frontend Performance

1. **Keyboard & Focus Visibility**:
   - Every button, link, input, modal, and segmented pill uses `focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas`.
2. **Semantic HTML & ARIA**:
   - Proper landmark elements (`<header>`, `<nav>`, `<main>`, `<section>`, `<footer>`), single `<h1>` per page, `aria-label` on icon-only buttons, `aria-live="polite"` on toast notifications and live counters, `aria-expanded` on mobile drawers and dropdowns.
3. **Reduced Motion**:
   - Respect `@media (prefers-reduced-motion: reduce)` on Alpine transitions and hover animations.
4. **Asset & Speed Optimization**:
   - **Zero heavy CSS/JS bloat**: Tailwind v4 tree-shakes unused utilities automatically via Vite + Bun.
   - **Conditional Chart.js Loading**: Import Chart.js via dedicated Vite entrypoint (`resources/js/charts.js`) loaded via `@vite` **only** on dashboard and report pages — auth, CRUD, and attendance-marking pages ship near-zero JS!
   - **Inline Optimized Heroicons SVG**: Crisp `18px–20px` stroke SVG Blade icon components (zero external icon font HTTP requests).
   - **Strict Input UX Feedback**: Type-locked inputs display clear subtle format hints (e.g., `Format: SEN-304`, `Digits only (1–6)`) and live inline validation errors in rose `#FDA4AF` with an alert icon.
