{{--
    Global dismissible dark academic flash toast notification stack (`aria-live="polite"`).
    Reads Laravel session flash keys: `success`, `error`, `warning`, `info`, and Breeze `status`.
--}}
@php
    $flashToasts = [];

    if (session()->has('success')) {
        $flashToasts[] = ['type' => 'success', 'message' => (string) session('success')];
    }

    if (session()->has('error')) {
        $flashToasts[] = ['type' => 'error', 'message' => (string) session('error')];
    }

    if (session()->has('warning')) {
        $flashToasts[] = ['type' => 'warning', 'message' => (string) session('warning')];
    }

    if (session()->has('info')) {
        $flashToasts[] = ['type' => 'info', 'message' => (string) session('info')];
    }

    if (session()->has('status')) {
        $statusText = match (session('status')) {
            'profile-updated' => 'Profile information updated successfully.',
            'password-updated' => 'Password updated successfully.',
            default => (string) session('status'),
        };
        $flashToasts[] = ['type' => 'success', 'message' => $statusText];
    }
@endphp

@if ($flashToasts !== [])
    <div
        x-data="toastStack(@js($flashToasts))"
        aria-live="polite"
        aria-atomic="true"
        class="pointer-events-none fixed bottom-4 right-4 left-4 sm:left-auto z-50 flex flex-col gap-2.5 sm:w-full sm:max-w-sm"
    >
        <template x-for="toast in toasts" :key="toast.id">
            <div
                x-show="toast.visible"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 translate-y-2"
                role="status"
                :class="{
                    'border-emerald-500/35 bg-surface-elevated text-emerald-200': toast.type === 'success',
                    'border-rose-500/40 bg-surface-elevated text-rose-200': toast.type === 'error',
                    'border-amber-500/35 bg-surface-elevated text-amber-200': toast.type === 'warning',
                    'border-brand-500/35 bg-surface-elevated text-brand-400': toast.type === 'info',
                }"
                class="pointer-events-auto flex items-start gap-3 rounded-[var(--radius-card)] border px-4 py-3.5 shadow-[var(--shadow-modal)]"
            >
                <span class="mt-0.5 h-2 w-2 shrink-0 rounded-full"
                    :class="{
                        'bg-emerald-400': toast.type === 'success',
                        'bg-rose-400': toast.type === 'error',
                        'bg-amber-400': toast.type === 'warning',
                        'bg-brand-400': toast.type === 'info',
                    }"
                    aria-hidden="true"
                ></span>

                <p class="flex-1 text-sm font-medium text-ink-primary leading-snug" x-text="toast.message"></p>

                <button
                    type="button"
                    @click="dismiss(toast.id)"
                    aria-label="Dismiss notification"
                    class="shrink-0 rounded-md p-1 text-ink-muted hover:bg-surface-card hover:text-ink-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 cursor-pointer"
                >
                    <x-ui.icon name="x" class="w-4 h-4" />
                </button>
            </div>
        </template>
    </div>
@endif
