<x-layouts.app title="Customers">
    <x-page-header title="Customers" description="Registered farmers and buyers. Only registered customers can buy on utang.">
        <x-slot:actions>
            @can('create', App\Models\Customer::class)
                <x-button :href="route('customers.create')">Add customer</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($hasAny)
        <x-card class="mb-4">
            <form method="GET" action="{{ route('customers.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <label for="q" class="sr-only">Search customers</label>
                <input id="q" name="q" type="search" value="{{ $q }}" placeholder="Search name, phone or barangay"
                    class="h-11 w-full rounded-md border border-line bg-white px-3 text-ink placeholder:text-muted/70 focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold sm:max-w-md">
                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="secondary">Filter</x-button>
                    @if ($q !== '')
                        <x-button :href="route('customers.index')" variant="ghost">Clear</x-button>
                    @endif
                </div>
            </form>
        </x-card>

        <x-table>
            <x-slot:head>
                <th>Customer</th>
                <th class="hidden md:table-cell">Barangay / town</th>
                <th class="hidden sm:table-cell">Phone</th>
                <th class="text-right">Utang balance</th>
                <th class="hidden text-right sm:table-cell">Utang limit</th>
            </x-slot:head>
            @forelse ($customers as $customer)
                <tr>
                    <td><a href="{{ route('customers.show', $customer) }}" class="font-medium text-forest hover:underline">{{ $customer->name }}</a></td>
                    <td class="hidden md:table-cell">{{ $customer->address ?: '—' }}</td>
                    <td class="hidden sm:table-cell">{{ $customer->phone ?: '—' }}</td>
                    <td class="text-right">@if (bccomp($customer->credit_balance, '0', 2) === 1)<x-money :amount="$customer->credit_balance" />@else<span class="text-muted" aria-label="No utang">�</span>@endif</td>
                    <td class="hidden text-right sm:table-cell"><x-money :amount="$customer->credit_limit" /></td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="!py-8 text-center text-muted">
                        No customers match your search. <a href="{{ route('customers.index') }}" class="text-forest underline">Clear filters</a>
                    </td>
                </tr>
            @endforelse
        </x-table>

        <div class="mt-4">{{ $customers->links() }}</div>
    @else
        <x-card>
            <x-empty-state icon="heroicon-o-users" title="No customers yet">
                Register a farmer to record their purchases and utang.
                <x-slot:action>
                    <x-button :href="route('customers.create')">Add customer</x-button>
                </x-slot:action>
            </x-empty-state>
        </x-card>
    @endif
</x-layouts.app>
