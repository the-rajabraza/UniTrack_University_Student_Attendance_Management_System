import './bootstrap';
import Alpine from 'alpinejs';

/**
 * UniTrack Strict Client-Side Input Formatters & Type Guards.
 *
 * Works alongside server-side Laravel FormRequest validation to prevent
 * invalid keystrokes/pastes in real time (digits-only integers, CSC-24S-050
 * auto-dash Student IDs, phone numbers, uppercase codes, and person names).
 */
const inputFormatters = {
    /**
     * Format Student ID (`CSC-24S-050`) with automatic hyphens:
     * - Positions 1–3: 3 uppercase letters (`A-Z`) -> auto `-`
     * - Positions 4–6: 3 uppercase alphanumeric chars (e.g. `24S` / `24F`) -> auto `-`
     * - Positions 7–9: 3 digits only (`0-9`)
     *
     * @param {string} raw
     * @param {boolean} isDeleting
     * @returns {string}
     */
    studentId(raw, isDeleting = false) {
        const stripped = raw.toUpperCase().replace(/[^A-Z0-9]/g, '');

        // Segment 1: up to 3 capital letters only (reject leading numbers).
        let seg1 = '';
        let cursor = 0;
        while (cursor < stripped.length && seg1.length < 3) {
            const ch = stripped[cursor++];
            if (/[A-Z]/.test(ch)) {
                seg1 += ch;
            }
        }

        // Segment 2: up to 3 uppercase alphanumeric batch chars (e.g., 24S or S24).
        let seg2 = '';
        while (cursor < stripped.length && seg2.length < 3) {
            const ch = stripped[cursor++];
            if (/[A-Z0-9]/.test(ch)) {
                seg2 += ch;
            }
        }

        // Segment 3: up to 3 digits strictly (0-9).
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

    /** Strictly whole digits `0-9` (blocks letters, decimals, `e`, `+`, `-`). */
    integer(raw) {
        return raw.replace(/[^0-9]/g, '');
    },

    /** Digits `0-9` with a single optional leading `+` (max 16 chars). */
    phone(raw) {
        const leadingPlus = raw.trim().startsWith('+') ? '+' : '';
        const digits = raw.replace(/[^0-9]/g, '').slice(0, 15);
        return `${leadingPlus}${digits}`;
    },

    /** Person full names: letters, spaces, periods, hyphens, and apostrophes only. */
    personName(raw) {
        return raw.replace(/[^\p{L}\s.'-]/gu, '');
    },

    /** Academic codes (`SEN-304`, `FAC-1001`, `FALL-2026`): uppercase `A-Z`, `0-9`, `-`. */
    code(raw) {
        return raw.toUpperCase().replace(/[^A-Z0-9-]/g, '');
    },
};

Alpine.data('strictInput', (mode, initialValue = '') => ({
    value: initialValue,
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

window.Alpine = Alpine;
window.UniTrackInputFormatters = inputFormatters;

Alpine.start();
