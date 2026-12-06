{{--
    Shared Admin User Create / Edit Form Partial.
    Dynamically toggles Student ID (`CSC-24S-050` auto-dash) vs Employee ID (`FAC-1001` / `ADM-0001`)
    when the Role dropdown changes.
--}}
@php
    $isEdit = isset($managedUser);
    $initialRole = old('role', $isEdit ? ($managedUser->roleSlug() ?? 'student') : 'student');
@endphp

<div x-data="{ role: @js($initialRole) }" class="space-y-5">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <x-form.select name="role" label="Portal Role" x-model="role" required>
            @foreach ($roles as $roleOption)
                <option value="{{ $roleOption->value }}" @selected($initialRole === $roleOption->value)>
                    {{ $roleOption->label() }}
                </option>
            @endforeach
        </x-form.select>

        <x-form.text-input
            name="name"
            label="Full Name"
            mode="personName"
            :value="$isEdit ? $managedUser->name : ''"
            maxlength="120"
            placeholder="e.g. Dr. Ayesha Siddiqui"
            required
        />
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        {{-- Student ID (Visible strictly when Role = student) --}}
        <div x-show="role === 'student'" x-cloak>
            <x-form.code-input
                name="roll_number"
                label="Student ID"
                mode="studentId"
                :value="$isEdit ? $managedUser->roll_number : ''"
                placeholder="CSC-24S-050"
                hint="Format: CSC-24S-050 (hyphens insert automatically)"
                required
                x-bind:required="role === 'student'"
                x-bind:disabled="role !== 'student'"
            />
        </div>

        {{-- Employee ID (Visible strictly when Role = teacher or admin) --}}
        <div x-show="role !== 'student'" x-cloak>
            <x-form.code-input
                name="employee_id"
                label="Employee ID"
                mode="code"
                :value="$isEdit ? $managedUser->employee_id : ''"
                placeholder="FAC-1005 or ADM-0002"
                hint="Uppercase letters, digits, and hyphens"
                required
                x-bind:required="role !== 'student'"
                x-bind:disabled="role === 'student'"
            />
        </div>

        <x-form.select
            name="department_id"
            label="Department"
            optionalTag="(Optional for Admin)"
            x-bind:required="role !== 'admin'"
        >
            <option value="">Select department</option>
            @foreach ($departments as $department)
                <option
                    value="{{ $department->id }}"
                    @selected((string) old('department_id', $isEdit ? $managedUser->department_id : '') === (string) $department->id)
                >
                    {{ $department->code }} — {{ $department->name }}
                </option>
            @endforeach
        </x-form.select>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <x-form.text-input
            name="email"
            type="email"
            label="Email Address"
            optionalTag="(Optional — enables Email alerts)"
            :value="$isEdit ? $managedUser->email : ''"
            maxlength="191"
            placeholder="user@unitrack.edu (optional)"
        />

        <x-form.phone-input
            name="phone"
            label="Phone"
            optionalTag="(Optional)"
            :value="$isEdit ? $managedUser->phone : ''"
        />
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-border-subtle">
        <x-form.text-input
            name="password"
            type="password"
            :label="$isEdit ? 'Reset Password' : 'Initial Password'"
            :optionalTag="$isEdit ? '(Leave blank to keep current)' : null"
            :required="! $isEdit"
            autocomplete="new-password"
            hint="Min 8 chars: uppercase, lowercase, number, and symbol."
        />

        <x-form.text-input
            name="password_confirmation"
            type="password"
            label="Confirm Password"
            :required="! $isEdit"
            autocomplete="new-password"
        />
    </div>

    <div class="flex items-center gap-2.5 pt-1">
        <input type="hidden" name="is_active" value="0">
        <input
            id="is_active"
            name="is_active"
            type="checkbox"
            value="1"
            @checked((bool) old('is_active', $isEdit ? $managedUser->is_active : true))
            class="h-4 w-4 rounded border-border-strong bg-surface-input text-brand-600 focus:ring-brand-500"
        />
        <label for="is_active" class="text-sm text-ink-secondary">
            Account is active and allowed to sign in
        </label>
    </div>
</div>
