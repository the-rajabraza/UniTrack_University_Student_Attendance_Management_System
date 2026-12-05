<x-app-layout
    title="Users"
    subtitle="Provision Administrators, Teachers, and Students; manage optional notification emails, passwords, and active status."
    :breadcrumbs="[['label' => 'Academic Setup'], ['label' => 'Users']]"
>
    <x-slot:actions>
        <x-ui.button :href="route('admin.users.create')" variant="primary">
            + Add User
        </x-ui.button>
    </x-slot:actions>

    <div class="space-y-5">
        {{-- Responsive Filter Bar --}}
        <x-ui.card padding="p-4 sm:p-5">
            <form method="GET" action="{{ route('admin.users.index') }}" class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,12.5rem),1fr))] gap-3.5 items-end">
                <x-form.text-input
                    name="search"
                    label="Search"
                    :value="$filters['search']"
                    placeholder="Name, ID, or email..."
                />

                <x-form.select name="role" label="Role">
                    <option value="">All Roles</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected($filters['role'] === $role->value)>
                            {{ $role->label() }}
                        </option>
                    @endforeach
                </x-form.select>

                <x-form.select name="department_id" label="Department">
                    <option value="">All Departments</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected((string) $filters['department_id'] === (string) $department->id)>
                            {{ $department->code }} — {{ $department->name }}
                        </option>
                    @endforeach
                </x-form.select>

                <x-form.select name="status" label="Account Status">
                    <option value="">All Statuses</option>
                    <option value="active" @selected($filters['status'] === 'active')>Active</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>Inactive</option>
                </x-form.select>

                <div class="flex items-center gap-2">
                    <x-ui.button type="submit" variant="primary" class="flex-1">Filter</x-ui.button>
                    @if (array_filter($filters) !== [])
                        <x-ui.button :href="route('admin.users.index')" variant="secondary">Reset</x-ui.button>
                    @endif
                </div>
            </form>
        </x-ui.card>

        {{-- Responsive Table / Mobile Card Stack --}}
        @if ($users->isEmpty())
            <x-ui.card>
                <x-ui.empty-state
                    title="No users match your filters"
                    description="Try clearing the search query or create a new university account."
                    icon="users"
                >
                    <x-ui.button :href="route('admin.users.create')" variant="primary">Create First User</x-ui.button>
                </x-ui.empty-state>
            </x-ui.card>
        @else
            <x-ui.data-table :paginator="$users">
                <x-slot:head>
                    <tr>
                        <th class="px-5 py-3.5">User &amp; Identifier</th>
                        <th class="px-5 py-3.5">Role</th>
                        <th class="px-5 py-3.5">Department</th>
                        <th class="px-5 py-3.5">Email Alerts</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </x-slot:head>

                @foreach ($users as $managedUser)
                    @php
                        $roleEnum = $managedUser->roleEnum();
                        $isSelf = $managedUser->id === auth()->id();
                    @endphp
                    <tr class="hover:bg-surface-elevated/50 transition">
                        <td class="px-5 py-4">
                            <p class="font-semibold text-ink-primary">{{ $managedUser->name }}</p>
                            <p class="text-xs font-mono text-brand-400 mt-0.5">{{ $managedUser->primaryIdentifier() }}</p>
                        </td>
                        <td class="px-5 py-4">
                            @if ($roleEnum)
                                <x-ui.status-badge :enum="$roleEnum" />
                            @endif
                        </td>
                        <td class="px-5 py-4 text-sm text-ink-secondary">
                            {{ $managedUser->department?->code ?? '—' }}
                        </td>
                        <td class="px-5 py-4">
                            @if ($managedUser->hasNotificationEmail())
                                <span class="text-xs text-ink-secondary">{{ $managedUser->email }}</span>
                            @else
                                <x-ui.status-badge variant="slate" label="No email" />
                            @endif
                        </td>
                        <td class="px-5 py-4">
                            <x-ui.status-badge
                                :variant="$managedUser->is_active ? 'emerald' : 'rose'"
                                :label="$managedUser->is_active ? 'Active' : 'Inactive'"
                            />
                        </td>
                        <td class="px-5 py-4 text-right">
                            <div class="inline-flex items-center justify-end gap-2">
                                <x-ui.button :href="route('admin.users.edit', $managedUser)" variant="secondary" size="sm">
                                    Edit
                                </x-ui.button>

                                @if (! $isSelf)
                                    <form method="POST" action="{{ route('admin.users.toggle-status', $managedUser) }}">
                                        @csrf
                                        @method('PATCH')
                                        <x-ui.button
                                            type="submit"
                                            :variant="$managedUser->is_active ? 'ghost' : 'secondary'"
                                            size="sm"
                                        >
                                            {{ $managedUser->is_active ? 'Deactivate' : 'Activate' }}
                                        </x-ui.button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach

                <x-slot:mobile>
                    @foreach ($users as $managedUser)
                        @php
                            $roleEnum = $managedUser->roleEnum();
                            $isSelf = $managedUser->id === auth()->id();
                        @endphp
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-semibold text-ink-primary truncate">{{ $managedUser->name }}</p>
                                    <p class="text-xs font-mono text-brand-400 mt-0.5">{{ $managedUser->primaryIdentifier() }}</p>
                                </div>
                                <x-ui.status-badge
                                    :variant="$managedUser->is_active ? 'emerald' : 'rose'"
                                    :label="$managedUser->is_active ? 'Active' : 'Inactive'"
                                />
                            </div>

                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                @if ($roleEnum)
                                    <x-ui.status-badge :enum="$roleEnum" />
                                @endif
                                @if ($managedUser->department)
                                    <span class="text-ink-muted">{{ $managedUser->department->code }}</span>
                                @endif
                                <span class="text-ink-muted truncate">{{ $managedUser->email ?? 'No email' }}</span>
                            </div>

                            <div class="flex items-center gap-2 pt-1">
                                <x-ui.button :href="route('admin.users.edit', $managedUser)" variant="secondary" size="sm" class="flex-1">
                                    Edit
                                </x-ui.button>
                                @if (! $isSelf)
                                    <form method="POST" action="{{ route('admin.users.toggle-status', $managedUser) }}" class="flex-1">
                                        @csrf
                                        @method('PATCH')
                                        <x-ui.button type="submit" variant="ghost" size="sm" class="w-full">
                                            {{ $managedUser->is_active ? 'Deactivate' : 'Activate' }}
                                        </x-ui.button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </x-slot:mobile>
            </x-ui.data-table>
        @endif
    </div>
</x-app-layout>
