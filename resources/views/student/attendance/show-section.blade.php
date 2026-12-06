<x-app-layout
    :title="$section->course->code . ' · ' . $section->name"
    :subtitle="$section->course->title . ' — ' . $section->semester->name"
    :breadcrumbs="[
        ['label' => 'My Attendance', 'url' => route('student.attendance.index')],
        ['label' => $section->course->code . ' · ' . $section->name],
    ]"
>
    <div class="space-y-6">
        <x-ui.card>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-center">
                <div class="lg:col-span-2 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-xs uppercase tracking-wider text-ink-muted">Course Standing</p>
                            <p class="text-2xl font-mono font-bold tabular-nums text-ink-primary mt-0.5">
                                {{ $summary->formattedPercentage() }}
                            </p>
                        </div>

                        @if ($summary->isShortage)
                            <x-ui.status-badge variant="shortage" label="Shortage (< 75.00%)" />
                        @elseif ($summary->totalSessions > 0)
                            <x-ui.status-badge variant="emerald" label="Good Standing (>= 75.00%)" />
                        @else
                            <x-ui.status-badge variant="slate" label="No Marked Sessions" />
                        @endif
                    </div>

                    <x-ui.progress-bar :percentage="$summary->percentage" :showLabel="false" />

                    <p class="text-xs text-ink-secondary">
                        @if ($summary->totalSessions === 0)
                            Attendance calculation starts once your instructor records the first class session.
                        @elseif ($summary->isShortage)
                            <span class="text-rose-300 font-medium">
                                Recovery guidance: Attend the next <strong class="font-mono tabular-nums">{{ $summary->classesNeededToRecover }}</strong> consecutive class(es) to reach 75.00%.
                            </span>
                        @else
                            <span class="text-emerald-300">
                                Credited {{ $summary->creditedCount }} of {{ $summary->totalSessions }} session(s) &middot; Safe absence buffer: <strong class="font-mono tabular-nums">{{ $summary->safeAbsenceBuffer }}</strong> class(es).
                            </span>
                        @endif
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-2.5 font-mono text-xs tabular-nums">
                    <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/25 p-3">
                        <p class="text-emerald-300/80">Present (100%)</p>
                        <p class="text-lg font-bold text-emerald-300 mt-0.5">{{ $summary->presentCount }}</p>
                    </div>
                    <div class="rounded-xl bg-amber-500/10 border border-amber-500/25 p-3">
                        <p class="text-amber-300/80">Late (100%)</p>
                        <p class="text-lg font-bold text-amber-300 mt-0.5">{{ $summary->lateCount }}</p>
                    </div>
                    <div class="rounded-xl bg-sky-500/10 border border-sky-500/25 p-3">
                        <p class="text-sky-300/80">Excused Leave</p>
                        <p class="text-lg font-bold text-sky-300 mt-0.5">{{ $summary->leaveCount }}</p>
                    </div>
                    <div class="rounded-xl bg-rose-500/10 border border-rose-500/25 p-3">
                        <p class="text-rose-300/80">Absent (0%)</p>
                        <p class="text-lg font-bold text-rose-300 mt-0.5">{{ $summary->absentCount }}</p>
                    </div>
                </div>
            </div>
        </x-ui.card>

        {{-- Chronological Lecture History --}}
        @if ($sessions->isEmpty())
            <x-ui.card>
                <x-ui.empty-state
                    title="No marked lectures yet"
                    description="Lecture-by-lecture attendance records will appear here as soon as your instructor marks a session."
                    icon="calendar"
                />
            </x-ui.card>
        @else
            <x-ui.data-table>
                <x-slot:head>
                    <tr>
                        <th class="px-5 py-3.5">Lecture Date &amp; Time</th>
                        <th class="px-5 py-3.5">Topic</th>
                        <th class="px-5 py-3.5">Your Status</th>
                        <th class="px-5 py-3.5">Instructor Remarks</th>
                    </tr>
                </x-slot:head>

                @foreach ($sessions as $session)
                    @php
                        $record = $session->attendances->first();
                    @endphp
                    <tr class="hover:bg-surface-elevated/50 transition">
                        <td class="px-5 py-4 whitespace-nowrap">
                            <p class="font-semibold text-ink-primary">{{ $session->session_date->format('D, M j, Y') }}</p>
                            <p class="text-xs font-mono tabular-nums text-brand-400">
                                {{ substr((string) $session->start_time, 0, 5) }} – {{ substr((string) $session->end_time, 0, 5) }}
                            </p>
                        </td>
                        <td class="px-5 py-4 text-sm text-ink-secondary">
                            {{ $session->topic ?: 'Lecture / Lab Session' }}
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            @if ($record)
                                <x-ui.status-badge :enum="$record->status" />
                            @else
                                <x-ui.status-badge variant="slate" label="Not Recorded" />
                            @endif
                        </td>
                        <td class="px-5 py-4 text-xs text-ink-secondary">
                            {{ $record?->remarks ?: '—' }}
                        </td>
                    </tr>
                @endforeach

                <x-slot:mobile>
                    @foreach ($sessions as $session)
                        @php
                            $record = $session->attendances->first();
                        @endphp
                        <div class="p-4 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-semibold text-ink-primary">{{ $session->session_date->format('D, M j, Y') }}</p>
                                    <p class="text-xs font-mono tabular-nums text-brand-400">
                                        {{ substr((string) $session->start_time, 0, 5) }} – {{ substr((string) $session->end_time, 0, 5) }}
                                    </p>
                                </div>
                                @if ($record)
                                    <x-ui.status-badge :enum="$record->status" />
                                @else
                                    <x-ui.status-badge variant="slate" label="Not Recorded" />
                                @endif
                            </div>
                            <p class="text-xs text-ink-secondary">{{ $session->topic ?: 'Lecture / Lab Session' }}</p>
                            @if ($record?->remarks)
                                <p class="text-xs text-ink-muted">Note: {{ $record->remarks }}</p>
                            @endif
                        </div>
                    @endforeach
                </x-slot:mobile>
            </x-ui.data-table>
        @endif
    </div>
</x-app-layout>
