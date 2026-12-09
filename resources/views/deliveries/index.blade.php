<x-layouts.app title="Deliveries">
    <x-page-header title="Deliveries" description="Stock received from suppliers.">
        <x-slot:actions>
            @can('create', App\Models\Delivery::class)
                <x-button :href="route('deliveries.create')">Receive delivery</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($hasAny)
        <x-card class="mb-4">
            <form method="GET" action="{{ route('deliveries.index') }}" class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_10rem_10rem_auto] sm:items-end">
                <div>
                    <label for="supplier" class="mb-1.5 block text-label text-ink">Supplier</label>
                    <x-select name="supplier" :options="$suppliers" :selected="$supplierId" placeholder="All suppliers" />
                </div>
                <div>
                    <label for="from" class="mb-1.5 block text-label text-ink">From</label>
                    <input id="from" name="from" type="date" value="{{ $from }}"
                        class="num h-11 w-full rounded-md border border-line bg-white px-3 text-ink focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold">
                </div>
                <div>
                    <label for="to" class="mb-1.5 block text-label text-ink">To</label>
                    <input id="to" name="to" type="date" value="{{ $to }}"
                        class="num h-11 w-full rounded-md border border-line bg-white px-3 text-ink focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold">
                </div>
                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="secondary">Filter</x-button>
                    @if ($filtersActive)
                        <x-button :href="route('deliveries.index')" variant="ghost">Clear</x-button>
                    @endif
                </div>
            </form>
        </x-card>

        <x-table>
            <x-slot:head>
                <th>Received</th>
                <th>Reference</th>
                <th>Supplier</th>
                <th class="text-right">Items</th>
                <th class="text-right">Total cost</th>
                <th class="hidden md:table-cell">Received by</th>
            </x-slot:head>
            @forelse ($deliveries as $delivery)
                <tr>
                    <td class="whitespace-nowrap">{{ $delivery->received_on->format('M j, Y') }}</td>
                    <td><a href="{{ route('deliveries.show', $delivery) }}" class="font-medium text-forest hover:underline">{{ $delivery->reference }}</a></td>
                    <td>{{ $delivery->supplier->name }}</td>
                    <td class="text-right">{{ $delivery->items_count }}</td>
                    <td class="text-right"><x-money :amount="$delivery->total_cost" /></td>
                    <td class="hidden md:table-cell">{{ $delivery->receivedBy?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="!py-8 text-center text-muted">
                        No deliveries match these filters. <a href="{{ route('deliveries.index') }}" class="text-forest underline">Clear filters</a>
                    </td>
                </tr>
            @endforelse
        </x-table>

        <div class="mt-4">{{ $deliveries->links() }}</div>
    @else
        <x-card>
            <x-empty-state icon="heroicon-o-archive-box-arrow-down" title="No deliveries yet">
                Record the first delivery to add stock to your products.
                <x-slot:action>
                    <x-button :href="route('deliveries.create')">Receive delivery</x-button>
                </x-slot:action>
            </x-empty-state>
        </x-card>
    @endif
</x-layouts.app>
