<x-guest-layout title="Verify Email" maxWidth="max-w-md">
    <div class="mb-5">
        <h1 class="text-xl font-bold tracking-tight text-ink-primary" style="font-family: var(--font-display);">
            Verify your email address
        </h1>
        <p class="mt-1.5 text-sm text-ink-muted leading-relaxed">
            If you added an email for UniTrack alerts, please click the verification link we sent to confirm delivery.
        </p>
    </div>

    @if (session('status') === 'verification-link-sent')
        <div class="mb-5 rounded-[var(--radius-control)] bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-sm text-emerald-300" role="status">
            A fresh verification link has been sent to your email address.
        </div>
    @endif

    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button
                type="submit"
                class="w-full min-h-[44px] rounded-[var(--radius-control)] bg-brand-600 hover:bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white transition cursor-pointer"
            >
                Resend Verification Email
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="w-full min-h-[44px] rounded-[var(--radius-control)] border border-border-strong bg-surface-elevated hover:bg-surface px-4 py-2.5 text-sm font-medium text-ink-secondary transition cursor-pointer"
            >
                Log Out
            </button>
        </form>
    </div>
</x-guest-layout>
