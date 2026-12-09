<x-layouts.app :title="$product->name">
    <x-page-header :title="$product->name" :description="'SKU '.$product->sku.' in '.$product->category->name.'.'">
        <x-slot:actions>
            @can('adjustStock', $product)
                <x-button variant="secondary" :href="route('products.adjustments.create', $product)">Adjust stock</x-button>
            @endcan
            @can('create', App\Models\Delivery::class)
                <x-button variant="secondary" :href="route('deliveries.create', ['product' => $product->id])">Receive delivery</x-button>
            @endcan
            @can('update', $product)
                <x-button variant="secondary" :href="route('products.edit', $product)">Edit</x-button>
            @endcan
            @can('deactivate', $product)
                @if ($product->is_active)
                    <x-confirm-dialog title="Deactivate this product?" message="It will be hidden from the point of sale. Its history stays."
                        confirmLabel="Deactivate" triggerLabel="Deactivate" variant="danger" method="PATCH"
                        :action="route('products.deactivate', $product)" />
                @else
                    <x-confirm-dialog title="Reactivate this product?" message="It will appear in the point of sale again."
                        confirmLabel="Reactivate" triggerLabel="Reactivate" method="PATCH"
                        :action="route('products.activate', $product)" />
                @endif
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-5 lg:grid-cols-3">
        <x-card title="Stock">
            <p class="font-display text-4xl font-semibold text-ink num">{{ number_format($product->stock_on_hand) }}
                <span class="text-lg font-medium text-muted">{{ strtolower($product->unit->label()) }}</span></p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                @if ($product->stockStatus() === 'out')
                    <x-status-badge tone="danger">Out of stock</x-status-badge>
                @elseif ($product->stockStatus() === 'low')
                    <x-status-badge tone="warn">Low stock</x-status-badge>
                @else
                    <x-status-badge tone="success">In stock</x-status-badge>
                @endif
                @unless ($product->is_active)
                    <x-status-badge>Inactive</x-status-badge>
                @endunless
            </div>
            <p class="mt-3 text-sm text-muted">Reorder level: <span class="num text-ink">{{ number_format($product->reorder_level) }}</span></p>
        </x-card>

        <x-card title="Prices">
            <dl class="grid grid-cols-2 gap-x-4 gap-y-3">
                {{-- Cost and margin are the owner's figures: admins only. --}}
                @can('update', $product)
                    <dt class="text-label text-muted">Cost price</dt>
                    <dd class="text-right text-ink"><x-money :amount="$product->cost_price" /></dd>
                @endcan
                <dt class="text-label text-muted">Selling price</dt>
                <dd class="text-right text-ink"><x-money :amount="$product->selling_price" /></dd>
                @can('update', $product)
                    <dt class="text-label text-muted">Margin</dt>
                    <dd @class(['text-right', 'text-ink' => (float) $product->margin >= 0, 'text-danger' => (float) $product->margin < 0])>
                        <x-money :amount="$product->margin" />
                        @if ($product->margin_percent !== null)
                            <span class="num">({{ $product->margin_percent }}%)</span>
                        @endif
                    </dd>
                @endcan
            </dl>
            @can('update', $product)
                @if ((float) $product->margin < 0)
                    <p class="mt-3 text-sm font-medium text-danger">Selling below cost</p>
                @endif
            @endcan
        </x-card>

        <x-card title="Details">
            <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-3">
                <dt class="text-label text-muted">Brand</dt>
                <dd class="text-ink">{{ $product->brand ?: 'Not set' }}</dd>
                <dt class="text-label text-muted">Sold per</dt>
                <dd class="text-ink">{{ $product->unit->label() }}</dd>
                <dt class="text-label text-muted">Unit size</dt>
                <dd class="text-ink">{{ $product->unit_size ?: 'Not set' }}</dd>
                <dt class="text-label text-muted">Notes</dt>
                <dd class="text-ink">{{ $product->notes ?: 'None' }}</dd>
            </dl>
        </x-card>
    </div>

    <x-card title="Stock card" class="mt-5" :padding="false">
        @if ($movements->isEmpty())
            <x-empty-state icon="heroicon-o-arrows-up-down" title="No stock movements yet.">
                Receive a delivery to add stock.
            </x-empty-state>
        @else
            @php $unitName = strtolower($product->unit->label()); @endphp
            <div class="overflow-x-auto">
                <table class="num w-full text-left text-sm">
                    <thead class="bg-ivory text-label text-muted">
                        <tr class="[&>th]:px-4 [&>th]:py-3 [&>th]:font-medium">
                            <th>Date and time</th>
                            <th>Type</th>
                            <th class="hidden sm:table-cell">Reference</th>
                            <th class="text-right">Change</th>
                            <th class="text-right">Balance</th>
                            <th class="hidden md:table-cell">By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line [&>tr>td]:px-4 [&>tr>td]:py-3">
                        @foreach ($movements as $movement)
                            @php
                                $tone = match ($movement->type) {
                                    \App\Enums\MovementType::Delivery => 'success',
                                    \App\Enums\MovementType::SaleVoid => 'gold',
                                    \App\Enums\MovementType::Adjustment => 'warn',
                                    default => 'neutral',
                                };
                                $change = $movement->quantity_change;
                                $unitWord = \Illuminate\Support\Str::plural($unitName, abs($change));
                            @endphp
                            <tr>
                                <td class="whitespace-nowrap">{{ $movement->created_at->format('M j, Y g:i A') }}</td>
                                <td><x-status-badge :tone="$tone">{{ $movement->type->label() }}</x-status-badge></td>
                                <td class="hidden max-w-xs truncate sm:table-cell">
                                    @if ($movement->delivery)
                                        @can('view', $movement->delivery)
                                            <a href="{{ route('deliveries.show', $movement->delivery) }}" class="text-forest hover:underline">DR {{ $movement->delivery->reference }}</a>
                                        @else
                                            DR {{ $movement->delivery->reference }}
                                        @endcan
                                    @elseif ($movement->stockAdjustment)
                                        {{ $movement->stockAdjustment->reason->label() }}@if ($movement->stockAdjustment->notes): <span class="text-muted">{{ \Illuminate\Support\Str::limit($movement->stockAdjustment->notes, 40) }}</span>@endif
                                    @elseif ($movement->sale)
                                        <a href="{{ route('sales.show', $movement->sale) }}" class="text-forest hover:underline">Sale {{ $movement->sale->number }}</a>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td @class(['text-right font-medium', 'text-forest' => $change > 0, 'text-danger' => $change < 0])>
                                    {{ $change > 0 ? '+' : '−' }}{{ number_format(abs($change)) }}<span class="sr-only"> {{ $unitWord }}</span>
                                </td>
                                <td class="text-right text-ink">{{ number_format($movement->balance_after) }}</td>
                                <td class="hidden md:table-cell">{{ $movement->user?->name ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($movements->hasPages())
                <div class="border-t border-line p-4">{{ $movements->links() }}</div>
            @endif
        @endif
    </x-card>
</x-layouts.app>
