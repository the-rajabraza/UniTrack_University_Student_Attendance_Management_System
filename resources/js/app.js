import './bootstrap';
import Alpine from 'alpinejs';

/**
 * Expose Alpine globally for Blade components, drawers, modals, and
 * strict client-side type-locked input helpers (expanded in Phase 4).
 */
window.Alpine = Alpine;

Alpine.start();
