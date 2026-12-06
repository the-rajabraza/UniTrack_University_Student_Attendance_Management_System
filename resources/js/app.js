import './bootstrap';
import Alpine from 'alpinejs';

/**
 * Navigation and shortcut keys always allowed on keydown inside strict inputs.
 */
const ALLOWED_CONTROL_KEYS = new Set([
    'Backspace',
    'Delete',
    'Tab',
    'Escape',
    'Enter',
    'ArrowLeft',
    'ArrowRight',
    'ArrowUp',
    'ArrowDown',
    'Home',
    'End',
]);

/**
 * UniTrack Strict Client-Side Input Formatters & Keydown Guards.
 *
 * Paired with server-side Laravel FormRequest sanitization & validation to block
 * disallowed characters live on both keystroke and clipboard paste.
 */
const inputFormatters = {
    /**
     * Format Student ID (`CSC-24S-050`) with automatic hyphens:
     * - Positions 1–3: 3 uppercase letters (`A-Z`) -> auto `-`
     * - Positions 4–6: 3 uppercase alphanumeric batch chars (`24S` / `24F`) -> auto `-`
     * - Positions 7–9: 3 digits strictly (`0-9`)
     *
     * @param {string} raw
     * @param {boolean} isDeleting
     * @returns {string}
     */
    studentId(raw, isDeleting = false) {
        const stripped = raw.toUpperCase().replace(/[^A-Z0-9]/g, '');

        let seg1 = '';
        let cursor = 0;
        while (cursor < stripped.length && seg1.length < 3) {
            const ch = stripped[cursor++];
            if (/[A-Z]/.test(ch)) {
                seg1 += ch;
            }
        }

        let seg2 = '';
        while (cursor < stripped.length && seg2.length < 3) {
            const ch = stripped[cursor++];
            if (/[A-Z0-9]/.test(ch)) {
                seg2 += ch;
            }
        }

        let seg3 = '';
        while (cursor < stripped.length && seg3.length < 3) {
            const ch = stripped[cursor++];
            if (/[0-9]/.test(ch)) {
                seg3 += ch;
            }
        }

        if (seg1.length < 3) {
            return seg1;
        }

        if (seg2.length === 0) {
            return isDeleting ? seg1 : `${seg1}-`;
        }

        if (seg2.length < 3) {
            return `${seg1}-${seg2}`;
        }

        if (seg3.length === 0) {
            return isDeleting ? `${seg1}-${seg2}` : `${seg1}-${seg2}-`;
        }

        return `${seg1}-${seg2}-${seg3}`;
    },

    /** Strictly whole digits `0-9` (blocks letters, decimals, `e`, `+`, `-`, spaces). */
    integer(raw) {
        return raw.replace(/[^0-9]/g, '');
    },

    /** Digits `0-9` with a single optional leading `+` (max 16 chars). */
    phone(raw) {
        const leadingPlus = raw.trim().startsWith('+') ? '+' : '';
        const digits = raw.replace(/[^0-9]/g, '').slice(0, 15);
        return `${leadingPlus}${digits}`;
    },

    /** Person full names: Unicode letters, spaces, periods, hyphens, and apostrophes only. */
    personName(raw) {
        return raw.replace(/[^\p{L}\s.'-]/gu, '');
    },

    /** Academic codes (`SEN-304`, `FAC-1001`, `FALL-2026`): uppercase `A-Z`, `0-9`, `-`. */
    code(raw) {
        return raw.toUpperCase().replace(/[^A-Z0-9-]/g, '');
    },

    /** Department short codes (`CSC`, `SEN`, `BDS`): uppercase `A-Z` and `0-9` only. */
    alphaCode(raw) {
        return raw.toUpperCase().replace(/[^A-Z0-9]/g, '');
    },
};

/**
 * Reusable Alpine strict type-locked input controller.
 * Blocks invalid single-character keystrokes immediately and sanitizes pastes.
 */
Alpine.data('strictInput', (mode, initialValue = '') => ({
    value: String(initialValue ?? ''),

    handleKeydown(event) {
        if (event.ctrlKey || event.metaKey || event.altKey || ALLOWED_CONTROL_KEYS.has(event.key)) {
            return;
        }

        // Only evaluate printable single characters.
        if (event.key.length !== 1) {
            return;
        }

        if (mode === 'integer' && !/^[0-9]$/.test(event.key)) {
            event.preventDefault();
            return;
        }

        if (mode === 'phone') {
            const isLeadingPlus = event.key === '+' && event.target.selectionStart === 0 && !this.value.includes('+');
            if (!/^[0-9]$/.test(event.key) && !isLeadingPlus) {
                event.preventDefault();
            }
            return;
        }

        if (mode === 'alphaCode' && !/^[A-Za-z0-9]$/.test(event.key)) {
            event.preventDefault();
            return;
        }

        if (mode === 'code' && !/^[A-Za-z0-9-]$/.test(event.key)) {
            event.preventDefault();
            return;
        }

        if (mode === 'personName' && !/^[\p{L}\s.'-]$/u.test(event.key)) {
            event.preventDefault();
        }
    },

    format(event) {
        const isDeleting = event?.inputType?.startsWith('delete') ?? false;
        const formatter = inputFormatters[mode];

        if (!formatter) {
            return;
        }

        const formatted = formatter(event.target.value, isDeleting);
        this.value = formatted;
        event.target.value = formatted;
    },
}));

/**
 * Live character counter controller for bounded textareas (e.g., leave reasons, remarks).
 */
Alpine.data('charCounter', (initialValue = '', maxLength = 1000) => ({
    content: String(initialValue ?? ''),
    max: Number(maxLength),

    get count() {
        return this.content.length;
    },

    get nearLimit() {
        return this.max > 0 && this.count >= Math.floor(this.max * 0.9);
    },
}));

/**
 * Dismissible dark academic flash toast notification stack (`aria-live="polite"`).
 */
Alpine.data('toastStack', (initialToasts = []) => ({
    toasts: Array.isArray(initialToasts)
        ? initialToasts.map((toast, idx) => ({ id: `${Date.now()}-${idx}`, ...toast, visible: true }))
        : [],

    init() {
        this.toasts.forEach((toast) => {
            setTimeout(() => this.dismiss(toast.id), 5500);
        });
    },

    dismiss(id) {
        const item = this.toasts.find((toast) => toast.id === id);
        if (item) {
            item.visible = false;
        }
    },
}));

/**
 * Responsive multi-viewport App Shell controller managing mobile drawer + desktop rail state.
 */
Alpine.data('appShell', () => ({
    sidebarOpen: false,
    sidebarCollapsed: false,

    init() {
        try {
            this.sidebarCollapsed = window.localStorage.getItem('unitrack.sidebarCollapsed') === 'true';
        } catch {
            this.sidebarCollapsed = false;
        }
    },

    toggleCollapse() {
        this.sidebarCollapsed = !this.sidebarCollapsed;
        try {
            window.localStorage.setItem('unitrack.sidebarCollapsed', String(this.sidebarCollapsed));
        } catch {
            // Ignore private-browsing storage errors.
        }
    },

    closeMobileDrawer() {
        this.sidebarOpen = false;
    },
}));

/**
 * Sub-60-second mobile-first bulk attendance marking state machine.
 *
 * Uses `x-show="matchesFilter(row)"` in Blade so filtered rows remain mounted
 * in the form DOM and submit atomically even when a live search filter is active.
 */
Alpine.data('attendanceSheet', (initialRows = [], editable = true) => ({
    editable: Boolean(editable),
    query: '',
    rows: Array.isArray(initialRows)
        ? initialRows.map((row) => ({
            ...row,
            status: String(row.status ?? ''),
            remarks: String(row.remarks ?? ''),
            showRemarks: Boolean(row.remarks),
        }))
        : [],
    baseline: Array.isArray(initialRows)
        ? initialRows.map((row) => ({
            status: String(row.status ?? ''),
            remarks: String(row.remarks ?? ''),
        }))
        : [],

    matchesFilter(row) {
        const q = this.query.trim().toLowerCase();
        if (!q) {
            return true;
        }

        return (
            row.name.toLowerCase().includes(q) ||
            row.roll_number.toLowerCase().includes(q) ||
            (row.department_code && row.department_code.toLowerCase().includes(q))
        );
    },

    setStatus(index, status) {
        if (!this.editable || !this.rows[index]) {
            return;
        }
        this.rows[index].status = status;
    },

    toggleRemarks(index) {
        if (!this.rows[index]) {
            return;
        }
        this.rows[index].showRemarks = !this.rows[index].showRemarks;
    },

    markAllPresent() {
        if (!this.editable) {
            return;
        }
        this.rows.forEach((row) => {
            if (row.has_approved_leave && row.status === 'leave') {
                return;
            }
            row.status = 'present';
        });
    },

    resetSheet() {
        if (!this.editable) {
            return;
        }
        this.rows.forEach((row, idx) => {
            row.status = this.baseline[idx]?.status ?? '';
            row.remarks = this.baseline[idx]?.remarks ?? '';
            row.showRemarks = Boolean(row.remarks);
        });
    },

    get counts() {
        const tallies = { present: 0, absent: 0, late: 0, leave: 0, unmarked: 0 };
        this.rows.forEach((row) => {
            if (row.status === 'present') tallies.present += 1;
            else if (row.status === 'absent') tallies.absent += 1;
            else if (row.status === 'late') tallies.late += 1;
            else if (row.status === 'leave') tallies.leave += 1;
            else tallies.unmarked += 1;
        });
        return tallies;
    },

    get changedCount() {
        let diff = 0;
        this.rows.forEach((row, idx) => {
            const orig = this.baseline[idx];
            if (!orig) return;
            if (row.status !== orig.status || row.remarks !== orig.remarks) {
                diff += 1;
            }
        });
        return diff;
    },

    get isComplete() {
        return this.rows.length > 0 && this.counts.unmarked === 0;
    },
}));

window.Alpine = Alpine;
window.UniTrackInputFormatters = inputFormatters;

Alpine.start();
