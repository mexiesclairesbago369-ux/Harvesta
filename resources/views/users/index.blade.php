<x-layouts.app title="Users">
    <x-page-header title="Users" description="People who can sign in. Accounts are deactivated, never deleted.">
        <x-slot:actions>
            <x-button :href="route('users.create')">Add user</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-card class="mb-4">
        <form method="GET" action="{{ route('users.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <label for="q" class="sr-only">Search users</label>
            <input id="q" name="q" type="search" value="{{ $q }}" placeholder="Search name or email"
                class="h-11 w-full rounded-md border border-line bg-white px-3 text-ink placeholder:text-muted/70 focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold sm:max-w-md">
            <label for="status" class="sr-only">Status</label>
            <x-select name="status" :selected="$status" :options="['all' => 'All accounts', 'active' => 'Active', 'inactive' => 'Inactive']" class="sm:w-44" />
            <div class="flex items-center gap-2">
                <x-button type="submit" variant="secondary">Filter</x-button>
                @if ($q !== '' || $status !== 'all')
                    <x-button :href="route('users.index')" variant="ghost">Clear</x-button>
                @endif
            </div>
        </form>
    </x-card>

    <x-table>
        <x-slot:head>
            <th>Name</th>
            <th class="hidden md:table-cell">Email</th>
            <th>Role</th>
            <th>Status</th>
            <th class="hidden lg:table-cell">Last updated</th>
        </x-slot:head>
        @forelse ($users as $u)
            <tr @class(['text-muted' => ! $u->is_active])>
                <td>
                    <a href="{{ route('users.edit', $u) }}" class="font-medium text-forest hover:underline">{{ $u->name }}</a>
                    @if ($u->is(auth()->user()))
                        <x-status-badge tone="success" class="ml-2">You</x-status-badge>
                    @endif
                    <div class="text-sm text-muted md:hidden">{{ $u->email }}</div>
                </td>
                <td class="hidden md:table-cell">{{ $u->email }}</td>
                <td><x-status-badge :tone="$u->isAdmin() ? 'gold' : 'neutral'">{{ $u->role->label() }}</x-status-badge></td>
                <td><x-status-badge :tone="$u->is_active ? 'success' : 'neutral'">{{ $u->is_active ? 'Active' : 'Inactive' }}</x-status-badge></td>
                <td class="hidden tabular-nums lg:table-cell">{{ $u->updated_at?->timezone(config('app.timezone'))->format('M j, Y') }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="!py-8 text-center text-muted">
                    No users match your search. <a href="{{ route('users.index') }}" class="text-forest underline">Clear filters</a>
                </td>
            </tr>
        @endforelse
    </x-table>

    <div class="mt-4">{{ $users->links() }}</div>
</x-layouts.app>
