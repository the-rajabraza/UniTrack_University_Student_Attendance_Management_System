<x-app-layout
    title="Leave Requests"
    subtitle="Submit academic or medical leave requests for your enrolled sections and track instructor approval."
    :breadcrumbs="[['label' => 'My Academics'], ['label' => 'Leave Requests']]"
>
    <x-slot:actions>
        <x-ui.button :href="route('student.leaves.create')" variant="primary">
            + Request Leave
        </x-ui.button>
    </x-slot:actions>

    <div
        class="space-y-5"
        x-data="{
            cancelUrl: '',
            cancelLabel: '',
            openCancelFromEl(el) {
                this.cancelUrl = el.dataset.url || '';
                this.cancelLabel = el.dataset.label || '';
                this.$dispatch('open-modal', 'confirm-cancel-leave');
            }
        }"
    >
        {{-- Status Filter Bar --}}
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('student.leaves.index') }}"
                class="min-h-[38px] inline-flex items-center rounded-xl px-3.5 py-1.5 text-xs font-medium transition {{ $selectedStatus === null ? 'bg-brand-600 text-white shadow-sm' : 'bg-surface border border-border-subtle text-ink-secondary hover:text-ink-primary' }}"
            >
                All Requests
            </a>
            @foreach ($statuses as $statusEnum)
                <a
                    href="{{ route('student.leaves.index', ['status' => $statusEnum->value]) }}"
                    class="min-h-[38px] inline-flex items-center rounded-xl px-3.5 py-1.5 text-xs font-medium transition {{ $selectedStatus === $statusEnum->value ? 'bg-brand-600 text-white shadow-sm' : 'bg-surface border border-border-subtle text-ink-secondary hover:text-ink-primary' }}"
                >
                    {{ $statusEnum->label() }}
                </a>
            @endforeach
        </div>

        @if ($leaves->isEmpty())
            <x-ui.card>
                <x-ui.empty-state
                    title="No leave requests found"
                    description="Need excused leave for a medical or official academic reason? Submit a request for your enrolled section."
                    icon="document"
                >
                    @if ($enrollments->isNotEmpty())
                        <x-ui.button :href="route('student.leaves.create')" variant="primary">
                            + Submit Leave Request
                        </x-ui.button>
                    @endif
                </x-ui.empty-state>
            </x-ui.card>
        @else
            <x-ui.data-table :paginator="$leaves">
                <x-slot:head>
                    <tr>
                        <th class="px-5 py-3.5">Course &amp; Section</th>
                        <th class="px-5 py-3.5">Leave Dates</th>
                        <th class="px-5 py-3.5">Reason &amp; Reviewer Notes</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </x-slot:head>

                @foreach ($leaves as $leave)
                    @php
                        $days = (int) $leave->from_date->diffInDays($leave->to_date) + 1;
                        $dateSummary = $leave->from_date->isSameDay($leave->to_date)
                            ? $leave->from_date->format('D, M j, Y')
                            : $leave->from_date->format('M j') . ' – ' . $leave->to_date->format('M j, Y');
                    @endphp
                    <tr class="hover:bg-surface-elevated/50 transition align-top">
                        <td class="px-5 py-4 whitespace-nowrap">
                            <p class="font-semibold text-ink-primary">{{ $leave->section->course->code }} &middot; {{ $leave->section->name }}</p>
                            <p class="text-xs text-ink-muted mt-0.5">{{ $leave->section->course->title }}</p>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <p class="text-sm font-mono tabular-nums text-ink-primary">{{ $dateSummary }}</p>
                            <p class="text-xs text-ink-muted mt-0.5">{{ $days }} {{ $days === 1 ? 'day' : 'days' }}</p>
                        </td>
                        <td class="px-5 py-4 text-xs text-ink-secondary max-w-md space-y-1.5">
                            <p>{{ $leave->reason }}</p>
                            @if ($leave->review_remarks)
                                <p class="text-ink-muted border-l-2 border-brand-500/50 pl-2.5">
                                    <strong class="text-ink-primary">{{ $leave->reviewer?->name ?? 'Reviewer' }}:</strong>
                                    {{ $leave->review_remarks }}
                                </p>
                            @endif
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <x-ui.status-badge :enum="$leave->status" />
                            @if ($leave->reviewed_at)
                                <p class="text-[11px] font-mono tabular-nums text-ink-muted mt-1">
                                    {{ $leave->reviewed_at->format('M j, H:i') }}
                                </p>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right whitespace-nowrap">
                            @can('cancel', $leave)
                                <x-ui.button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    :data-url="route('student.leaves.cancel', $leave)"
                                    :data-label="$leave->section->course->code . ' (' . $dateSummary . ')'"
                                    x-on:click="openCancelFromEl($el)"
                                >
                                    Cancel
                                </x-ui.button>
                            @else
                                <span class="text-xs text-ink-muted">—</span>
                            @endcan
                        </td>
                    </tr>
                @endforeach

                <x-slot:mobile>
                    @foreach ($leaves as $leave)
                        @php
                            $days = (int) $leave->from_date->diffInDays($leave->to_date) + 1;
                            $dateSummary = $leave->from_date->isSameDay($leave->to_date)
                                ? $leave->from_date->format('D, M j, Y')
                                : $leave->from_date->format('M j') . ' – ' . $leave->to_date->format('M j, Y');
                        @endphp
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-semibold text-ink-primary">{{ $leave->section->course->code }} &middot; {{ $leave->section->name }}</p>
                                    <p class="text-xs font-mono tabular-nums text-brand-400">{{ $dateSummary }} ({{ $days }}d)</p>
                                </div>
                                <x-ui.status-badge :enum="$leave->status" />
                            </div>

                            <p class="text-xs text-ink-secondary">{{ $leave->reason }}</p>

                            @if ($leave->review_remarks)
                                <p class="text-xs text-ink-muted bg-surface-elevated/60 rounded-lg p-2.5 border border-border-subtle">
                                    <strong class="text-ink-primary">{{ $leave->reviewer?->name ?? 'Reviewer' }}:</strong> {{ $leave->review_remarks }}
                                </p>
                            @endif

                            @can('cancel', $leave)
                                <x-ui.button
                                    type="button"
                                    variant="secondary"
                                    size="sm"
                                    class="w-full"
                                    :data-url="route('student.leaves.cancel', $leave)"
                                    :data-label="$leave->section->course->code . ' (' . $dateSummary . ')'"
                                    x-on:click="openCancelFromEl($el)"
                                >
                                    Cancel Pending Request
                                </x-ui.button>
                            @endcan
                        </div>
                    @endforeach
                </x-slot:mobile>
            </x-ui.data-table>
        @endif

        {{-- Cancel Confirmation Modal --}}
        <x-ui.modal name="confirm-cancel-leave" title="Cancel Pending Leave Request" maxWidth="max-w-md">
            <p class="text-sm text-ink-secondary leading-relaxed">
                Are you sure you want to withdraw your pending leave request for
                <strong class="text-ink-primary" x-text="cancelLabel"></strong>?
                Once cancelled, it will be removed from your instructor's review queue.
            </p>

            <x-slot:footer>
                <x-ui.button type="button" variant="secondary" @click="$dispatch('close-modal', 'confirm-cancel-leave')">
                    Keep Request
                </x-ui.button>
                <form method="POST" :action="cancelUrl">
                    @csrf
                    @method('PATCH')
                    <x-ui.button type="submit" variant="danger">
                        Confirm Cancel
                    </x-ui.button>
                </form>
            </x-slot:footer>
        </x-ui.modal>
    </div>
</x-app-layout>
