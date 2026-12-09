@php $editing = $user->exists; @endphp
<form method="POST" action="{{ $editing ? route('users.update', $user) : route('users.store') }}" autocomplete="off">
    @csrf
    @if ($editing) @method('PUT') @endif

    <x-card>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field label="Name" name="name" :value="$user->name" required />
            <x-field label="Email" name="email" type="email" :value="$user->email" required />
            <x-field label="Role" name="role" required hint="Admins manage products, deliveries, reports and users. Cashiers run the POS and utang.">
                <x-select name="role" :selected="$user->role" hint="1"
                    :options="collect(App\Enums\UserRole::cases())->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all()" />
            </x-field>
        </div>

        <div class="mt-6 border-t border-line pt-5">
            <h2 class="font-display text-lg font-semibold text-ink">{{ $editing ? 'Set a new password' : 'Password' }}</h2>
            @if ($editing)
                <p class="mt-1 text-sm text-muted">Leave both fields blank to keep the current password.</p>
            @endif
            <div class="mt-4 grid gap-5 sm:grid-cols-2">
                <x-field label="{{ $editing ? 'New password' : 'Password' }}" name="password" type="password"
                    :required="! $editing" hint="At least 8 characters." autocomplete="new-password" />
                <x-field label="Confirm password" name="password_confirmation" type="password"
                    :required="! $editing" autocomplete="new-password" />
            </div>
        </div>

        <div class="mt-6 flex justify-end gap-2 border-t border-line pt-5">
            <x-button :href="route('users.index')" variant="ghost">Cancel</x-button>
            <x-button type="submit">{{ $editing ? 'Save changes' : 'Add user' }}</x-button>
        </div>
    </x-card>
</form>
