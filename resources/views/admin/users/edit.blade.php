<x-app-layout
    title="Edit User"
    subtitle="Update role assignment, institutional ID, optional email, active status, or reset password."
    :breadcrumbs="[['label' => 'Users', 'url' => route('admin.users.index')], ['label' => $managedUser->name]]"
>
    <div class="max-w-3xl">
        <x-ui.card :title="$managedUser->name" :subtitle="'Identifier: ' . $managedUser->primaryIdentifier()">
            <form method="POST" action="{{ route('admin.users.update', $managedUser) }}" class="space-y-6" novalidate>
                @csrf
                @method('PUT')

                @include('admin.users._form', ['managedUser' => $managedUser])

                <div class="flex flex-wrap items-center justify-end gap-3 pt-4 border-t border-border-subtle">
                    <x-ui.button :href="route('admin.users.index')" variant="secondary">Cancel</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Save Changes</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-app-layout>
