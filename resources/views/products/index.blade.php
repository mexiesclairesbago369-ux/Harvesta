<x-layouts.app title="Products">
    <x-page-header title="Products" description="Look up prices and stock on hand.">
        <x-slot:actions>
            @can('create', \App\Models\Product::class)
                <x-button :href="route('products.create')">Add product</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if (! $hasProducts)
        <x-card>
            <x-empty-state icon="heroicon-o-cube" title="No products yet">
                Add your first product to start tracking prices and stock.
                <x-slot:action>
                    @can('create', \App\Models\Product::class)
                        <x-button :href="route('products.create')">Add product</x-button>
                    @endcan
                </x-slot:action>
            </x-empty-state>
        </x-card>
    @else
        <x-card class="mb-4">
            <form method="GET" action="{{ route('products.index') }}" class="flex flex-col gap-3 md:flex-row md:items-end">
                @if (request('category'))
                    <input type="hidden" name="category" value="{{ request('category') }}">
                @endif
                <div class="flex-1">
                    <label for="q" class="sr-only">Search products</label>
                    <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Search name, SKU or brand"
                        class="h-11 w-full rounded-md border border-line bg-white px-3 text-ink placeholder:text-muted/70 focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold">
                </div>
                <div class="md:w-48">
                    <label for="stock" class="sr-only">Stock level</label>
                    <x-select name="stock" id="stock" :options="['low' => 'Low stock', 'out' => 'Out of stock']" :selected="request('stock')" placeholder="All stock levels" />
                </div>
                @if (auth()->user()->isAdmin())
                    <div class="md:w-44">
                        <label for="status" class="sr-only">Status</label>
                        <x-select name="status" id="status" :options="['active' => 'Active', 'inactive' => 'Inactive', 'all' => 'Active and inactive']" :selected="request('status', 'active')" />
                    </div>
                @endif
                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="secondary">Filter</x-button>
                    @if ($filtersActive)
                        <x-button variant="ghost" :href="route('products.index')">Clear</x-button>
                    @endif
                </div>
            </form>

            <nav aria-label="Filter by category" class="mt-4 flex flex-wrap gap-2">
                @php $chip = 'inline-flex h-9 items-center rounded-full border px-3.5 text-sm motion-safe:transition-colors motion-safe:duration-150'; @endphp
                <a href="{{ request()->fullUrlWithQuery(['category' => null, 'page' => null]) }}"
                    @if (! request('category')) aria-current="true" @endif
                    class="{{ $chip }} {{ request('category') ? 'border-line bg-white text-ink hover:bg-forest-soft' : 'border-transparent bg-forest-soft font-medium text-forest' }}">All categories</a>
                @foreach ($categories as $category)
                    @php $selected = (string) request('category') === (string) $category->id; @endphp
                    <a href="{{ request()->fullUrlWithQuery(['category' => $category->id, 'page' => null]) }}"
                        @if ($selected) aria-current="true" @endif
                        class="{{ $chip }} {{ $selected ? 'border-transparent bg-forest-soft font-medium text-forest' : 'border-line bg-white text-ink hover:bg-forest-soft' }}">{{ $category->name }}</a>
                @endforeach
            </nav>
        </x-card>

        @if ($products->isEmpty())
            <x-card>
                <x-empty-state icon="heroicon-o-magnifying-glass" title="No products match your search.">
                    Try a different word or remove a filter.
                    <x-slot:action>
                        <x-button variant="secondary" :href="route('products.index')">Clear filters</x-button>
                    </x-slot:action>
                </x-empty-state>
            </x-card>
        @else
            <x-table>
                <x-slot:head>
                    <th class="hidden md:table-cell">SKU</th>
                    <th>Product</th>
                    <th class="hidden md:table-cell">Category</th>
                    <th class="hidden lg:table-cell">Unit</th>
                    <th class="text-right">Price</th>
                    <th class="text-right">Stock</th>
                </x-slot:head>
                @foreach ($products as $product)
                    <tr>
                        <td class="hidden md:table-cell text-muted">{{ $product->sku }}</td>
                        <td>
                            <a href="{{ route('products.show', $product) }}" class="font-medium text-forest hover:underline">{{ $product->name }}</a>
                            @if ($product->brand)
                                <div class="text-sm text-muted">{{ $product->brand }}</div>
                            @endif
                            @unless ($product->is_active)
                                <x-status-badge class="mt-1">Inactive</x-status-badge>
                            @endunless
                        </td>
                        <td class="hidden md:table-cell">{{ $product->category->name }}</td>
                        <td class="hidden lg:table-cell">{{ $product->unit->label() }}@if ($product->unit_size), {{ $product->unit_size }}@endif</td>
                        <td class="text-right"><x-money :amount="$product->selling_price" /></td>
                        <td class="text-right">
                            <div class="num">{{ number_format($product->stock_on_hand) }} {{ strtolower($product->unit->label()) }}</div>
                            @if ($product->stockStatus() === 'out')
                                <x-status-badge tone="danger" class="mt-1">Out of stock</x-status-badge>
                            @elseif ($product->stockStatus() === 'low')
                                <x-status-badge tone="warn" class="mt-1">Low stock</x-status-badge>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-table>
            <div class="mt-4">{{ $products->links() }}</div>
        @endif
    @endif
</x-layouts.app>
