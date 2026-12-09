<x-layouts.app :title="'Delivery '.$delivery->reference">
    <x-page-header :title="'Delivery '.$delivery->reference"
        :description="'From '.$delivery->supplier->name.', received on '.$delivery->received_on->format('F j, Y').'.'">
        <x-slot:actions>
            <x-button :href="route('deliveries.index')" variant="secondary">All deliveries</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-5">
        <x-card title="Details">
            <dl class="grid gap-5 sm:grid-cols-3">
                <div><dt class="text-label text-muted">Supplier</dt><dd class="mt-1 text-ink">{{ $delivery->supplier->name }}</dd></div>
                <div><dt class="text-label text-muted">Received by</dt><dd class="mt-1 text-ink">{{ $delivery->receivedBy?->name ?? '—' }}</dd></div>
                <div><dt class="text-label text-muted">Total cost</dt><dd class="mt-1 text-ink"><x-money :amount="$delivery->total_cost" /></dd></div>
                <div class="sm:col-span-3"><dt class="text-label text-muted">Notes</dt><dd class="mt-1 whitespace-pre-line text-ink">{{ $delivery->notes ?: '—' }}</dd></div>
            </dl>
        </x-card>

        <x-table>
            <x-slot:head>
                <th>Product</th>
                <th class="text-right">Quantity</th>
                <th class="text-right">Unit cost</th>
                <th class="text-right">Line cost</th>
            </x-slot:head>
            @foreach ($delivery->items as $item)
                <tr>
                    <td><a href="{{ route('products.show', $item->product) }}" class="font-medium text-forest hover:underline">{{ $item->product->name }}</a></td>
                    <td class="text-right">{{ number_format($item->quantity) }} {{ \Illuminate\Support\Str::plural(strtolower($item->product->unit->label()), $item->quantity) }}</td>
                    <td class="text-right"><x-money :amount="$item->unit_cost" /></td>
                    <td class="text-right"><x-money :amount="$item->line_cost" /></td>
                </tr>
            @endforeach
            <tr class="bg-ivory font-semibold text-ink">
                <td colspan="3" class="text-right">Total</td>
                <td class="text-right"><x-money :amount="$delivery->total_cost" /></td>
            </tr>
        </x-table>

        <p class="text-sm text-muted">Deliveries can't be changed. Use a stock adjustment to correct stock.</p>
    </div>
</x-layouts.app>
