<x-layouts.app title="Edit user">
    <x-page-header :title="'Edit '.$user->name" description="Update this account's details and role." />
    @include('users._form')

    <x-card class="mt-6">
        <h2 class="font-display text-lg font-semibold text-ink">Account access</h2>
        @if ($user->is_active)
            <p class="mt-1 mb-4 max-w-prose text-muted">This account can sign in. Deactivating it keeps the sales history intact.</p>
            <x-confirm-dialog title="Deactivate {{ $user->name }}?" message="They will be signed out and can't sign in until reactivated."
                confirmLabel="Deactivate" variant="danger" triggerLabel="Deactivate account" method="PATCH"
                :action="route('users.deactivate', $user)" />
        @else
            <p class="mt-1 mb-4 max-w-prose text-muted">This account is inactive and can't sign in.</p>
            <x-confirm-dialog title="Reactivate {{ $user->name }}?" message="They will be able to sign in again."
                confirmLabel="Reactivate" triggerLabel="Reactivate account" method="PATCH"
                :action="route('users.activate', $user)" />
        @endif
    </x-card>
</x-layouts.app>
