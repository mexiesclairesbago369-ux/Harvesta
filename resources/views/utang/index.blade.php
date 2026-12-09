<x-layouts.app title="Utang">
    <x-page-header title="Utang" description="Customers with unpaid utang, overdue first." />

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-stat-tile label="Total outstanding" :accent="true"><x-money :amount="$outstanding" /></x-stat-tile>
        <x-stat-tile label="Customers with utang" :value="number_format($customerCount)" />
        <x-stat-tile label="Overdue" :value="number_format($overdueCount)" :hint="$overdueCount === 1 ? 'customer past due' : 'customers past due'" />
    </div>

    <x-card class="mb-4">
        <form method="GET" action="{{ route('utang.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <label for="q" class="sr-only">Search customers</label>
            <input id="q" name="q" type="search" value="{{ $q }}" placeholder="Search by customer name"
                class="h-11 w-full rounded-md border border-line bg-white px-3 text-ink placeholder:text-muted/70 focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold sm:max-w-sm">
            <label for="status" class="sr-only">Status</label>
            <x-select name="status" :options="['all' => 'All unpaid utang', 'overdue' => 'Overdue only']" :selected="$status" class="sm:max-w-48" />
            <div class="flex items-center gap-2">
                <x-button type="submit" variant="secondary">Filter</x-button>
                @if ($q !== '' || $status !== 'all')
                    <x-button :href="route('utang.index')" variant="ghost">Clear</x-button>
                @endif
            </div>
        </form>
    </x-card>

    @if ($customers->total() === 0)
        <x-card>
            <x-empty-state icon="heroicon-o-banknotes" title="No unpaid utang">
                @if ($q !== '' || $status !== 'all')
                    Nothing matches these filters. <a href="{{ route('utang.index') }}" class="text-forest underline">Clear filters</a>
                @else
                    Utang sales appear here until they are paid.
                @endif
            </x-empty-state>
        </x-card>
    @else
        <x-table>
            <x-slot:head>
                <th>Customer</th>
                <th class="hidden md:table-cell">Barangay / town</th>
                <th class="text-right">Balance</th>
                <th class="hidden text-right lg:table-cell">Utang limit</th>
                <th class="hidden sm:table-cell">Oldest due</th>
                <th>Days overdue</th>
                <th><span class="sr-only">Actions</span></th>
            </x-slot:head>
            @foreach ($customers as $customer)
                <tr>
                    <td><a href="{{ route('customers.show', $customer) }}" class="font-medium text-forest hover:underline">{{ $customer->name }}</a></td>
                    <td class="hidden md:table-cell">{{ $customer->address ?: '—' }}</td>
                    <td class="text-right font-medium text-ink"><x-money :amount="$customer->getAttribute('balance')" /></td>
                    <td class="hidden text-right lg:table-cell"><x-money :amount="$customer->credit_limit" /></td>
                    <td class="hidden sm:table-cell">{{ $customer->getAttribute('oldest_due_on')?->format('M j, Y') ?? '—' }}</td>
                    <td>
                        @if ($customer->getAttribute('overdue'))
                            <x-status-badge tone="warn">{{ $customer->getAttribute('days_overdue') }} {{ \Illuminate\Support\Str::plural('day', $customer->getAttribute('days_overdue')) }} overdue</x-status-badge>
                        @else
                            <x-status-badge>Not due</x-status-badge>
                        @endif
                    </td>
                    <td class="text-right"><a href="{{ route('customers.show', $customer) }}#pay" class="whitespace-nowrap text-sm font-medium text-forest hover:underline">Pay utang</a></td>
                </tr>
            @endforeach
        </x-table>

        <div class="mt-4">{{ $customers->links() }}</div>
    @endif
</x-layouts.app>
