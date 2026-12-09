<x-layouts.app title="Inventory report">
    @php
        $stockLabels = ['all' => 'All stock', 'low' => 'Low stock (includes out of stock)', 'out' => 'Out of stock'];
        $subtitle = ($categoryId ? ($categories->firstWhere('id', $categoryId)?->name ?? 'All categories') : 'All categories').'. '.$stockLabels[$stock].'. '.($includeInactive ? 'Including inactive products.' : 'Active products only.');
    @endphp
    <x-page-header class="print:hidden" title="Inventory report" description="Stock on hand with its value at cost and at selling price.">
        <x-slot:actions>@include('reports.partials.print-button')</x-slot:actions>
    </x-page-header>
    @include('reports.partials.print-heading', ['title' => 'Inventory report', 'subtitle' => $subtitle])

    <form method="GET" action="{{ route('reports.inventory') }}" data-print-hide class="mb-5 flex flex-wrap items-end gap-3">
        <div class="w-52">
            <label for="category" class="mb-1.5 block text-label text-ink">Category</label>
            <x-select name="category" :selected="$categoryId" placeholder="All categories" :options="$categories->pluck('name', 'id')->all()" />
        </div>
        <div class="w-60">
            <label for="stock" class="mb-1.5 block text-label text-ink">Stock</label>
            <x-select name="stock" :selected="$stock" :options="$stockLabels" />
        </div>
        <label class="flex h-11 items-center gap-2 text-ink">
            <input type="checkbox" name="inactive" value="1" @checked($includeInactive) class="size-4 rounded border-line text-forest focus:ring-gold">
            Include inactive
        </label>
        <x-button type="submit">Show report</x-button>
    </form>

    <div class="grid grid-cols-1 gap-4 min-[440px]:grid-cols-2 lg:grid-cols-4 print:grid-cols-4">
        <x-stat-tile label="Products" :value="number_format($products->count())" />
        <x-stat-tile label="Inventory value at cost" :accent="true"><x-money :amount="$stock_value" /></x-stat-tile>
        <x-stat-tile label="Low stock" :value="number_format($low)" hint="Includes out of stock" />
        <x-stat-tile label="Out of stock" :value="number_format($out)" />
    </div>

    <x-card title="Products" class="mt-5" :padding="false">
        @if ($products->isEmpty())
            <x-empty-state icon="heroicon-o-archive-box" title="No products match.">Change the filters to see more.</x-empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="num w-full text-left text-sm">
                    <thead class="bg-ivory text-label text-muted">
                        <tr class="[&>th]:px-4 [&>th]:py-3 [&>th]:font-medium">
                            <th>SKU</th><th>Product</th><th>Category</th><th>Unit</th>
                            <th class="text-right">Stock</th><th class="text-right">Reorder at</th>
                            <th class="text-right">Cost</th><th class="text-right">Stock value</th>
                            <th class="text-right">Price</th><th class="text-right">Retail value</th><th>Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line [&>tr>td]:px-4 [&>tr>td]:py-2.5">
                        @foreach ($products as $row)
                            @php $p = $row['product']; @endphp
                            <tr class="break-inside-avoid">
                                <td class="whitespace-nowrap">{{ $p->sku }}</td>
                                <td><a href="{{ route('products.show', $p) }}" class="text-forest hover:underline">{{ $p->name }}</a></td>
                                <td>{{ $p->category->name }}</td>
                                <td>{{ $p->unit->label() }}</td>
                                <td class="text-right">{{ number_format($p->stock_on_hand) }}</td>
                                <td class="text-right">{{ number_format($p->reorder_level) }}</td>
                                <td class="text-right"><x-money :amount="$p->cost_price" /></td>
                                <td class="text-right"><x-money :amount="$row['stock_value']" /></td>
                                <td class="text-right"><x-money :amount="$p->selling_price" /></td>
                                <td class="text-right"><x-money :amount="$row['retail_value']" /></td>
                                <td>
                                    @if (! $p->is_active)
                                        <x-status-badge>Inactive</x-status-badge>
                                    @elseif ($p->stockStatus() === 'out')
                                        <x-status-badge tone="danger">Out of stock</x-status-badge>
                                    @elseif ($p->stockStatus() === 'low')
                                        <x-status-badge tone="warn">Low stock</x-status-badge>
                                    @else
                                        <x-status-badge tone="success">In stock</x-status-badge>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t border-line font-semibold">
                        <tr class="[&>td]:px-4 [&>td]:py-3">
                            <td colspan="7">Totals</td>
                            <td class="text-right"><x-money :amount="$stock_value" /></td>
                            <td></td>
                            <td class="text-right"><x-money :amount="$retail_value" /></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </x-card>
</x-layouts.app>
