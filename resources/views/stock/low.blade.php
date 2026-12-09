<x-layouts.app title="Low stock">
    <x-page-header title="Low stock" description="Products at or below their reorder level." />

    @if ($products->isEmpty())
        <x-card>
            <x-empty-state icon="heroicon-o-check-circle" title="Nothing is running low.">
                Every active product is above its reorder level.
            </x-empty-state>
        </x-card>
    @else
        @php $isAdmin = auth()->user()->isAdmin(); @endphp
        <x-table>
            <x-slot:head>
                <th>Product</th>
                <th class="hidden sm:table-cell">Category</th>
                <th class="text-right">In stock</th>
                <th class="hidden text-right sm:table-cell">Reorder level</th>
                <th>Status</th>
                @if ($isAdmin)<th><span class="sr-only">Actions</span></th>@endif
            </x-slot:head>
            @foreach ($products as $product)
                <tr>
                    <td><a href="{{ route('products.show', $product) }}" class="font-medium text-forest hover:underline">{{ $product->name }}</a></td>
                    <td class="hidden sm:table-cell">{{ $product->category->name }}</td>
                    <td class="text-right">{{ number_format($product->stock_on_hand) }} {{ \Illuminate\Support\Str::plural(strtolower($product->unit->label()), $product->stock_on_hand) }}</td>
                    <td class="hidden text-right sm:table-cell">{{ number_format($product->reorder_level) }}</td>
                    <td>
                        @if ($product->stockStatus() === 'out')
                            <x-status-badge tone="danger">Out of stock</x-status-badge>
                        @else
                            <x-status-badge tone="warn">Low stock</x-status-badge>
                        @endif
                    </td>
                    @if ($isAdmin)
                        <td class="text-right">
                            <x-button variant="secondary" :href="route('deliveries.create', ['product' => $product->id])" class="!h-9">Receive delivery</x-button>
                        </td>
                    @endif
                </tr>
            @endforeach
        </x-table>

        <div class="mt-4">{{ $products->links() }}</div>
    @endif
</x-layouts.app>
