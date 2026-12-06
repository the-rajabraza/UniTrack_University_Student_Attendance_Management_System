<x-app-layout
    :title="$portalHeading"
    :subtitle="$portalSubtitle"
    :breadcrumbs="[['label' => 'Attendance & Leaves'], ['label' => $portalHeading]]"
>
    <div
        class="space-y-5"
        x-data="{
            decisionActionUrl: '',
            decisionMode: 'approved',
            decisionStudent: '',
            decisionCourse: '',
            decisionDates: '',
            decisionRemarks: '',
            decisionError: '',
            submitting: false,
            openDecisionFromEl(el) {
                this.decisionActionUrl = el.dataset.url || '';
                this.decisionMode = el.dataset.mode || 'approved';
                this.decisionStudent = el.dataset.student || '';
                this.decisionCourse = el.dataset.course || '';
                this.decisionDates = el.dataset.dates || '';
                this.decisionRemarks = '';
                this.decisionError = '';
                this.submitting = false;
                this.$dispatch('open-modal', 'leave-decision-modal');
            },
            submitDecision(event) {
                if (this.decisionMode === 'rejected' && this.decisionRemarks.trim().length < 5) {
                    event.preventDefault();
                    this.decisionError = 'Please provide a rejection reason of at least 5 characters.';
                    return;
                }
                this.decisionError = '';
                this.submitting = true;
            }
        }"
    >
        {{-- Queue Status Tabs with Live Counters --}}
        <div class="flex flex-wrap items-center gap-2">
            @php
                $tabs = [
                    'pending' => ['label' => 'Pending Review', 'count' => $tabCounts['pending']],
                    'approved' => ['label' => 'Approved', 'count' => $tabCounts['approved']],
                    'rejected' => ['label' => 'Rejected', 'count' => $tabCounts['rejected']],
                ];
            @endphp

            @foreach ($tabs as $tabSlug => $tabMeta)
                <a
                    href="{{ route($indexRouteName, array_filter(['status' => $tabSlug, 'section_id' => $filters['section_id'], 'search' => $filters['search']])) }}"
                    class="min-h-[40px] inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-semibold transition {{ $filters['status'] === $tabSlug ? 'bg-brand-600 text-white shadow-sm' : 'bg-surface border border-border-subtle text-ink-secondary hover:text-ink-primary' }}"
                >
                    <span>{{ $tabMeta['label'] }}</span>
                    <span class="font-mono tabular-nums rounded-full px-2 py-0.5 text-[11px] {{ $filters['status'] === $tabSlug ? 'bg-white/20 text-white' : 'bg-surface-elevated text-ink-muted' }}">
                        {{ $tabMeta['count'] }}
                    </span>
                </a>
            @endforeach
        </div>

        {{-- Filter Bar --}}
        <x-ui.card padding="p-4 sm:p-5">
            <form method="GET" action="{{ route($indexRouteName) }}" class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,13rem),1fr))] gap-3.5 items-end">
                <input type="hidden" name="status" value="{{ $filters['status'] }}" />

                <x-form.text-input
                    name="search"
                    label="Search Student or Reason"
                    :value="$filters['search']"
                    placeholder="Name, CSC-24S-050, or keyword..."
                />

                <x-form.select name="section_id" label="Section">
                    <option value="">All Accessible Sections</option>
                    @foreach ($sections as $section)
                        <option value="{{ $section->id }}" @selected((string) $filters['section_id'] === (string) $section->id)>
                            {{ $section->course->code }} &middot; {{ $section->name }}
                        </option>
                    @endforeach
                </x-form.select>

                <div class="flex items-center gap-2">
                    <x-ui.button type="submit" variant="primary" class="flex-1">Filter</x-ui.button>
                    @if ($filters['search'] || $filters['section_id'])
                        <x-ui.button :href="route($indexRouteName, ['status' => $filters['status']])" variant="secondary">Reset</x-ui.button>
                    @endif
                </div>
            </form>
        </x-ui.card>

        <x-form.error name="review_remarks" />
        <x-form.error name="decision" />

        @if ($leaves->isEmpty())
            <x-ui.card>
                <x-ui.empty-state
                    title="No leave requests in this queue"
                    description="Student leave submissions matching your selected status and filters will appear here."
                    icon="document"
                />
            </x-ui.card>
        @else
            <x-ui.data-table :paginator="$leaves">
                <x-slot:head>
                    <tr>
                        <th class="px-5 py-3.5">Student &amp; Standing</th>
                        <th class="px-5 py-3.5">Section &amp; Dates</th>
                        <th class="px-5 py-3.5">Leave Reason</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Decision</th>
                    </tr>
                </x-slot:head>

                @foreach ($leaves as $leave)
                    @php
                        $summary = $studentSummaries[$leave->section_id . ':' . $leave->student_id] ?? null;
                        $days = (int) $leave->from_date->diffInDays($leave->to_date) + 1;
                        $dateSummary = $leave->from_date->isSameDay($leave->to_date)
                            ? $leave->from_date->format('M j, Y')
                            : $leave->from_date->format('M j') . ' – ' . $leave->to_date->format('M j, Y');
                        $decideUrl = route($decideRouteName, $leave);
                    @endphp
                    <tr class="hover:bg-surface-elevated/50 transition align-top">
                        <td class="px-5 py-4 min-w-[210px]">
                            <p class="font-semibold text-ink-primary">{{ $leave->student->name }}</p>
                            <p class="text-xs font-mono text-brand-400">{{ $leave->student->roll_number }}</p>
                            <div class="mt-2.5">
                                <x-ui.progress-bar :percentage="$summary?->percentage" />
                            </div>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <p class="font-semibold text-ink-primary">{{ $leave->section->course->code }} &middot; {{ $leave->section->name }}</p>
                            <p class="text-xs font-mono tabular-nums text-ink-secondary mt-1">{{ $dateSummary }}</p>
                            <p class="text-[11px] text-ink-muted">{{ $days }} {{ $days === 1 ? 'day' : 'days' }}</p>
                        </td>
                        <td class="px-5 py-4 text-xs text-ink-secondary max-w-sm space-y-1.5">
                            <p>{{ $leave->reason }}</p>
                            @if ($leave->review_remarks)
                                <p class="text-ink-muted border-l-2 border-brand-500/50 pl-2.5">
                                    <strong class="text-ink-primary">Remarks:</strong> {{ $leave->review_remarks }}
                                </p>
                            @endif
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <x-ui.status-badge :enum="$leave->status" />
                            @if ($leave->reviewer)
                                <p class="text-[11px] text-ink-muted mt-1">
                                    By {{ $leave->reviewer->name }}
                                </p>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right whitespace-nowrap">
                            @can('review', $leave)
                                <div class="inline-flex items-center justify-end gap-2">
                                    <x-ui.button
                                        type="button"
                                        variant="primary"
                                        size="sm"
                                        :data-url="$decideUrl"
                                        data-mode="approved"
                                        :data-student="$leave->student->name"
                                        :data-course="$leave->section->course->code . ' · ' . $leave->section->name"
                                        :data-dates="$dateSummary"
                                        x-on:click="openDecisionFromEl($el)"
                                    >
                                        Approve
                                    </x-ui.button>
                                    <x-ui.button
                                        type="button"
                                        variant="danger"
                                        size="sm"
                                        :data-url="$decideUrl"
                                        data-mode="rejected"
                                        :data-student="$leave->student->name"
                                        :data-course="$leave->section->course->code . ' · ' . $leave->section->name"
                                        :data-dates="$dateSummary"
                                        x-on:click="openDecisionFromEl($el)"
                                    >
                                        Reject
                                    </x-ui.button>
                                </div>
                            @else
                                <span class="text-xs font-mono tabular-nums text-ink-muted">
                                    {{ $leave->reviewed_at?->format('M j, H:i') ?? 'Finalized' }}
                                </span>
                            @endcan
                        </td>
                    </tr>
                @endforeach

                <x-slot:mobile>
                    @foreach ($leaves as $leave)
                        @php
                            $summary = $studentSummaries[$leave->section_id . ':' . $leave->student_id] ?? null;
                            $dateSummary = $leave->from_date->isSameDay($leave->to_date)
                                ? $leave->from_date->format('M j, Y')
                                : $leave->from_date->format('M j') . ' – ' . $leave->to_date->format('M j, Y');
                            $decideUrl = route($decideRouteName, $leave);
                        @endphp
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-semibold text-ink-primary">{{ $leave->student->name }}</p>
                                    <p class="text-xs font-mono text-brand-400">{{ $leave->student->roll_number }} &middot; {{ $leave->section->course->code }} ({{ $leave->section->name }})</p>
                                </div>
                                <x-ui.status-badge :enum="$leave->status" />
                            </div>

                            <p class="text-xs font-mono text-ink-secondary">{{ $dateSummary }}</p>
                            <x-ui.progress-bar :percentage="$summary?->percentage" />
                            <p class="text-xs text-ink-secondary">{{ $leave->reason }}</p>

                            @can('review', $leave)
                                <div class="flex items-center gap-2 pt-1">
                                    <x-ui.button
                                        type="button"
                                        variant="primary"
                                        size="sm"
                                        class="flex-1"
                                        :data-url="$decideUrl"
                                        data-mode="approved"
                                        :data-student="$leave->student->name"
                                        :data-course="$leave->section->course->code . ' · ' . $leave->section->name"
                                        :data-dates="$dateSummary"
                                        x-on:click="openDecisionFromEl($el)"
                                    >
                                        Approve
                                    </x-ui.button>
                                    <x-ui.button
                                        type="button"
                                        variant="danger"
                                        size="sm"
                                        class="flex-1"
                                        :data-url="$decideUrl"
                                        data-mode="rejected"
                                        :data-student="$leave->student->name"
                                        :data-course="$leave->section->course->code . ' · ' . $leave->section->name"
                                        :data-dates="$dateSummary"
                                        x-on:click="openDecisionFromEl($el)"
                                    >
                                        Reject
                                    </x-ui.button>
                                </div>
                            @endcan
                        </div>
                    @endforeach
                </x-slot:mobile>
            </x-ui.data-table>
        @endif

        {{-- Approve / Reject Modal with Client & Server Mandatory Rejection Remarks --}}
        <x-ui.modal name="leave-decision-modal" title="Confirm Leave Decision" maxWidth="max-w-lg">
            <form method="POST" :action="decisionActionUrl" @submit="submitDecision($event)" class="space-y-4" novalidate>
                @csrf
                @method('PATCH')
                <input type="hidden" name="decision" :value="decisionMode" />

                <div class="rounded-[var(--radius-control)] bg-surface-elevated/70 border border-border-subtle p-3.5 text-xs space-y-1">
                    <p class="text-ink-muted">
                        Student: <strong class="text-ink-primary" x-text="decisionStudent"></strong>
                    </p>
                    <p class="text-ink-muted">
                        Section &amp; Dates: <strong class="text-ink-primary" x-text="decisionCourse + ' (' + decisionDates + ')'"></strong>
                    </p>
                </div>

                <div x-show="decisionMode === 'approved'" class="rounded-[var(--radius-control)] bg-emerald-500/10 border border-emerald-500/25 p-3 text-xs text-emerald-300">
                    Approving will automatically sync any existing class sessions within this date range to <strong>Excused Leave (100% credit)</strong> and log immutable <code class="font-mono">leave_synced</code> audit records.
                </div>

                <div x-show="decisionMode === 'rejected'" class="rounded-[var(--radius-control)] bg-rose-500/10 border border-rose-500/25 p-3 text-xs text-rose-300">
                    Rejecting leaves attendance records untouched. Please provide a clear explanation (minimum 5 characters) for the student.
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label for="decision_review_remarks" class="block text-sm font-medium text-ink-secondary">
                            Reviewer Remarks
                            <span x-show="decisionMode === 'rejected'" class="text-rose-400" aria-hidden="true">*</span>
                            <span x-show="decisionMode === 'approved'" class="text-xs font-normal text-ink-muted">(Optional)</span>
                        </label>
                        <span
                            class="text-[11px] font-mono tabular-nums"
                            :class="decisionRemarks.length >= 450 ? 'text-amber-300' : 'text-ink-muted'"
                        >
                            <span x-text="decisionRemarks.length"></span> / 500
                        </span>
                    </div>

                    <textarea
                        id="decision_review_remarks"
                        name="review_remarks"
                        rows="3"
                        maxlength="500"
                        x-model="decisionRemarks"
                        @input="if (decisionRemarks.trim().length >= 5) decisionError = ''"
                        :required="decisionMode === 'rejected'"
                        :placeholder="decisionMode === 'rejected'
                            ? 'Explain why this leave request is rejected (min 5 characters)...'
                            : 'Optional approval note (e.g., Medical certificate verified)...'"
                        :class="decisionError ? 'border-rose-500/70 focus:border-rose-400 focus:ring-rose-500/30' : 'border-border-strong focus:border-border-accent focus:ring-brand-500/30'"
                        class="w-full rounded-[var(--radius-control)] bg-surface-input border px-3.5 py-2.5 text-sm text-ink-primary placeholder:text-ink-muted/70 focus:outline-none focus:ring-2 transition resize-y"
                    ></textarea>

                    <p x-show="decisionError" x-text="decisionError" class="mt-1.5 text-xs text-rose-400" role="alert"></p>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-2">
                    <x-ui.button type="button" variant="secondary" @click="$dispatch('close-modal', 'leave-decision-modal')">
                        Cancel
                    </x-ui.button>
                    <button
                        type="submit"
                        :disabled="submitting"
                        :class="decisionMode === 'approved'
                            ? 'bg-emerald-600 hover:bg-emerald-500 text-white'
                            : 'bg-rose-600 hover:bg-rose-500 text-white'"
                        class="min-h-[42px] px-4 py-2 rounded-[var(--radius-control)] text-sm font-semibold transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                        x-text="submitting ? 'Processing...' : (decisionMode === 'approved' ? 'Approve & Sync Attendance' : 'Confirm Rejection')"
                    ></button>
                </div>
            </form>
        </x-ui.modal>
    </div>
</x-app-layout>
