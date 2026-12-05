<x-app-layout
    title="Add User"
    subtitle="Provision a new Administrator, Teacher, or Student account."
    :breadcrumbs="[['label' => 'Users', 'url' => route('admin.users.index')], ['label' => 'Add User']]"
>
    <div class="max-w-3xl">
        <x-ui.card title="New Account Details">
            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-6" novalidate>
                @csrf

                @include('admin.users._form')

                <div class="flex flex-wrap items-center justify-end gap-3 pt-4 border-t border-border-subtle">
                    <x-ui.button :href="route('admin.users.index')" variant="secondary">Cancel</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Create User</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-app-layout>
