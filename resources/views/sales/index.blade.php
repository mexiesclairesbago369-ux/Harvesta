<x-layouts.app title="Sales">
    <x-page-header title="Sales" description="Every sale rung up at the counter. Totals count completed sales only.">
        <x-slot:actions>
            <x-button :href="route('pos.index')">New sale</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-4 grid gap-4 sm:grid-cols-3">
        <x-stat-tile label="Sales" :value="\App\Support\Money::format($summary['total'])" accent />
        <x-stat-tile label="Transactions" :value="number_format($summary['count'])" />
        <x-stat-tile label="Average sale" :value="\App\Support\Money::format($summary['average'])" />
    </div>

    <x-card class="mb-4">
        <form method="GET" action="{{ route('sales.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
            <div>
                <label for="q" class="mb-1.5 block text-label text-ink">Sale number</label>
                <input id="q" name="q" type="search" value="{{ $term }}" placeholder="HV-000123"
                    class="num h-11 w-full rounded-md border border-line bg-white px-3 text-ink placeholder:text-muted/70 focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold">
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
            <div>
                <label for="payment_type" class="mb-1.5 block text-label text-ink">Payment</label>
                <x-select name="payment_type" :options="\App\Enums\PaymentType::options()" :selected="$paymentType" placeholder="All payments" />
            </div>
            <div>
                <label for="status" class="mb-1.5 block text-label text-ink">Status</label>
                <x-select name="status" :options="\App\Enums\SaleStatus::options()" :selected="$status" placeholder="All statuses" />
            </div>
            @if (count($cashiers) > 0)
                <div>
                    <label for="cashier" class="mb-1.5 block text-label text-ink">Cashier</label>
                    <x-select name="cashier" :options="$cashiers" :selected="$cashierId" placeholder="All cashiers" />
                </div>
            @endif
            <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-6">
                <x-button type="submit" variant="secondary">Filter</x-button>
                @if ($filtersActive)
                    <x-button :href="route('sales.index')" variant="ghost">Back to today</x-button>
                @endif
            </div>
        </form>
    </x-card>

    @if (! $hasAny)
        <x-card>
            <x-empty-state icon="heroicon-o-receipt-percent" title="No sales yet">
                Sales appear here as soon as the first one is completed at the point of sale.
                <x-slot:action><x-button :href="route('pos.index')">Open the point of sale</x-button></x-slot:action>
            </x-empty-state>
        </x-card>
    @else
        <x-table>
            <x-slot:head>
                <th>Sale</th>
                <th class="hidden sm:table-cell">Customer</th>
                <th class="hidden text-right md:table-cell">Items</th>
                <th>Payment</th>
                <th class="text-right">Total</th>
                <th>Status</th>
            </x-slot:head>
            @forelse ($sales as $sale)
                <tr @class(['text-muted' => $sale->isVoided()])>
                    <td class="whitespace-nowrap">
                        <a href="{{ route('sales.show', $sale) }}" class="font-medium text-forest hover:underline">{{ $sale->number }}</a>
                        <span class="block text-xs text-muted">{{ $sale->sold_at->format('M j, g:i A') }}</span>
                    </td>
                    <td class="hidden sm:table-cell">{{ $sale->customer?->name ?? 'Walk-in' }}</td>
                    <td class="hidden text-right md:table-cell">{{ $sale->items_count }}</td>
                    <td><x-status-badge :tone="$sale->payment_type->tone()">{{ $sale->payment_type->label() }}</x-status-badge></td>
                    <td @class(['text-right', 'line-through' => $sale->isVoided()])><x-money :amount="$sale->total" /></td>
                    <td><x-status-badge :tone="$sale->status->tone()">{{ $sale->status->label() }}</x-status-badge></td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="!py-8 text-center text-muted">
                        No sales match these filters. <a href="{{ route('sales.index') }}" class="text-forest underline">Back to today</a>
                    </td>
                </tr>
            @endforelse
        </x-table>

        @if ($sales->hasPages())
            <div class="mt-4">{{ $sales->links() }}</div>
        @endif
    @endif
</x-layouts.app>
