<x-app-layout
    title="Attendance Audit Trail"
    :subtitle="$portalLabel . ' — Immutable append-only ledger of attendance creations, 24h edits, leave syncs, and overrides.'"
    :breadcrumbs="[['label' => 'Attendance & Audits'], ['label' => 'Audit Trail']]"
>
    <div class="space-y-5">
        <x-ui.card padding="p-4 sm:p-5">
            <form method="GET" action="{{ $filterActionUrl }}" class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,11.5rem),1fr))] gap-3.5 items-end">
                <x-form.text-input
                    name="search"
                    label="Search Student / Actor"
                    :value="$filters['search']"
                    placeholder="Name, CSC-24S-050, or reason..."
                />

                <x-form.select name="section_id" label="Section">
                    <option value="">All Accessible Sections</option>
                    @foreach ($sections as $section)
                        <option value="{{ $section->id }}" @selected((string) $filters['section_id'] === (string) $section->id)>
                            {{ $section->course->code }} &middot; {{ $section->name }}
                        </option>
                    @endforeach
                </x-form.select>

                <x-form.select name="action" label="Audit Action">
                    <option value="">All Actions</option>
                    @foreach ($actions as $actionEnum)
                        <option value="{{ $actionEnum->value }}" @selected($filters['action'] === $actionEnum->value)>
                            {{ $actionEnum->label() }}
                        </option>
                    @endforeach
                </x-form.select>

                <x-form.date-input name="date_from" label="From Date" :value="$filters['date_from']" />
                <x-form.date-input name="date_to" label="To Date" :value="$filters['date_to']" />

                <div class="flex items-center gap-2">
                    <x-ui.button type="submit" variant="primary" class="flex-1">Filter</x-ui.button>
                    @if (array_filter($filters) !== [])
                        <x-ui.button :href="$filterActionUrl" variant="secondary">Reset</x-ui.button>
                    @endif
                </div>
            </form>
        </x-ui.card>

        @if ($audits->isEmpty())
            <x-ui.card>
                <x-ui.empty-state
                    title="No audit events match your filters"
                    description="Every attendance marking, teacher edit within 24 hours, approved leave sync, and administrator override is logged here permanently."
                    icon="shield"
                />
            </x-ui.card>
        @else
            <x-ui.data-table :paginator="$audits">
                <x-slot:head>
                    <tr>
                        <th class="px-5 py-3.5">Timestamp &amp; IP</th>
                        <th class="px-5 py-3.5">Actor</th>
                        <th class="px-5 py-3.5">Section &amp; Session</th>
                        <th class="px-5 py-3.5">Student</th>
                        <th class="px-5 py-3.5">Action &amp; Status Diff</th>
                        <th class="px-5 py-3.5">Reason</th>
                    </tr>
                </x-slot:head>

                @foreach ($audits as $audit)
                    @php
                        $attendance = $audit->attendance;
                        $session = $attendance->classSession;
                        $section = $session->section;
                        $student = $attendance->student;
                    @endphp
                    <tr class="hover:bg-surface-elevated/50 transition align-top">
                        <td class="px-5 py-4 whitespace-nowrap font-mono text-xs tabular-nums">
                            <p class="text-ink-primary font-semibold">{{ $audit->created_at->format('Y-m-d H:i:s') }}</p>
                            <p class="text-ink-muted mt-0.5">{{ $audit->ip_address ?? 'CLI / Seeder' }}</p>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <p class="text-sm font-medium text-ink-primary">{{ $audit->actor->name }}</p>
                            <div class="mt-1">
                                <x-ui.status-badge :enum="$audit->actor->roleEnum()" />
                            </div>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <p class="text-sm font-semibold text-ink-primary">{{ $section->course->code }} &middot; {{ $section->name }}</p>
                            <p class="text-xs font-mono tabular-nums text-ink-muted">
                                {{ $session->session_date->format('M j, Y') }} ({{ substr((string) $session->start_time, 0, 5) }})
                            </p>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <p class="text-sm font-medium text-ink-primary">{{ $student->name }}</p>
                            <p class="text-xs font-mono text-brand-400">{{ $student->roll_number }}</p>
                        </td>
                        <td class="px-5 py-4 space-y-1.5 whitespace-nowrap">
                            <div>
                                <x-ui.status-badge :enum="$audit->action" />
                            </div>
                            <div class="flex items-center gap-1.5 text-xs">
                                @if ($audit->old_status)
                                    <x-ui.status-badge :enum="$audit->old_status" />
                                    <span class="text-ink-muted">&rarr;</span>
                                @endif
                                <x-ui.status-badge :enum="$audit->new_status" />
                            </div>
                        </td>
                        <td class="px-5 py-4 text-xs text-ink-secondary max-w-xs">
                            {{ $audit->reason ?: '—' }}
                        </td>
                    </tr>
                @endforeach

                <x-slot:mobile>
                    @foreach ($audits as $audit)
                        @php
                            $attendance = $audit->attendance;
                            $session = $attendance->classSession;
                            $section = $session->section;
                            $student = $attendance->student;
                        @endphp
                        <div class="p-4 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-semibold text-ink-primary">{{ $student->name }}</p>
                                    <p class="text-xs font-mono text-brand-400">{{ $student->roll_number }} &middot; {{ $section->course->code }} ({{ $section->name }})</p>
                                </div>
                                <x-ui.status-badge :enum="$audit->action" />
                            </div>

                            <div class="flex items-center gap-1.5 text-xs">
                                @if ($audit->old_status)
                                    <x-ui.status-badge :enum="$audit->old_status" />
                                    <span class="text-ink-muted">&rarr;</span>
                                @endif
                                <x-ui.status-badge :enum="$audit->new_status" />
                            </div>

                            @if ($audit->reason)
                                <p class="text-xs text-ink-secondary bg-surface-elevated/60 rounded-lg p-2.5 border border-border-subtle">
                                    {{ $audit->reason }}
                                </p>
                            @endif

                            <p class="text-[11px] font-mono tabular-nums text-ink-muted">
                                By {{ $audit->actor->name }} &middot; {{ $audit->created_at->format('Y-m-d H:i') }} &middot; {{ $audit->ip_address ?? 'CLI' }}
                            </p>
                        </div>
                    @endforeach
                </x-slot:mobile>
            </x-ui.data-table>
        @endif
    </div>
</x-app-layout>
