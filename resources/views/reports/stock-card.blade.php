<x-layouts.app title="Stock card report">
    @php
        $range = ($from || $to) ? trim(($from ? 'From '.$from->format('M j, Y') : '').' '.($to ? 'to '.$to->format('M j, Y') : ''), ' ') : 'All dates';
    @endphp
    <x-page-header class="print:hidden" title="Stock card" description="Every stock movement for one product, oldest first, with the running balance.">
        <x-slot:actions>
            @if ($product) @include('reports.partials.print-button') @endif
        </x-slot:actions>
    </x-page-header>
    @if ($product)
        @include('reports.partials.print-heading', ['title' => 'Stock card: '.$product->name, 'subtitle' => $range])
    @endif

    <form method="GET" action="{{ route('reports.stock-card') }}" data-print-hide class="mb-5 flex flex-wrap items-end gap-3">
        <div class="w-full sm:w-80">
            <label for="product" class="mb-1.5 block text-label text-ink">Product</label>
            <x-select name="product" :selected="$product?->id" placeholder="Choose a product">
                @foreach ($products as $category => $items)
                    <optgroup label="{{ $category }}">
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}" @selected($product?->id === $item->id)>{{ $item->name }} ({{ $item->sku }})</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </x-select>
        </div>
        <div class="w-44"><x-field label="From" name="from" type="date" :value="$from?->format('Y-m-d')" /></div>
        <div class="w-44"><x-field label="To" name="to" type="date" :value="$to?->format('Y-m-d')" /></div>
        <x-button type="submit">Show stock card</x-button>
    </form>

    @if (! $product)
        <x-card :padding="false">
            <x-empty-state icon="heroicon-o-arrows-up-down" title="Choose a product to see its stock card.">Pick a product above, and optionally a date range.</x-empty-state>
        </x-card>
    @else
        @php $unit = strtolower($product->unit->label()); @endphp
        <div class="grid grid-cols-1 gap-4 min-[440px]:grid-cols-2 lg:grid-cols-4 print:grid-cols-4">
            <x-stat-tile :label="'SKU '.$product->sku" :value="$product->name" class="col-span-2 [&>p:first-child]:text-2xl" />
            <x-stat-tile label="Opening balance" :value="number_format($opening)" :hint="Str::plural($unit, $opening)" />
            <x-stat-tile label="Current stock" :value="number_format($product->stock_on_hand)" :hint="Str::plural($unit, $product->stock_on_hand)" :accent="true" />
        </div>

        <x-card title="Movements" class="mt-5" :padding="false">
            @if ($movements->isEmpty())
                <x-empty-state icon="heroicon-o-arrows-up-down" title="No movements in this range.">The balance stayed at {{ number_format($opening) }}.</x-empty-state>
            @else
                <div class="overflow-x-auto">
                    <table class="num w-full text-left text-sm">
                        <thead class="bg-ivory text-label text-muted">
                            <tr class="[&>th]:px-4 [&>th]:py-3 [&>th]:font-medium">
                                <th>Date and time</th><th>Type</th><th>Reference</th>
                                <th class="text-right">In</th><th class="text-right">Out</th><th class="text-right">Balance</th><th>By</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line [&>tr>td]:px-4 [&>tr>td]:py-2.5">
                            <tr class="text-muted"><td colspan="5">Opening balance</td><td class="text-right">{{ number_format($opening) }}</td><td></td></tr>
                            @foreach ($movements as $m)
                                <tr class="break-inside-avoid">
                                    <td class="whitespace-nowrap">{{ $m->created_at->format('M j, Y g:i A') }}</td>
                                    <td>{{ $m->type->label() }}</td>
                                    <td>
                                        @if ($m->delivery) DR {{ $m->delivery->reference }}
                                        @elseif ($m->stockAdjustment) {{ $m->stockAdjustment->reason->label() }}
                                        @elseif ($m->sale) Sale {{ $m->sale->number }}
                                        @else — @endif
                                    </td>
                                    <td class="text-right">{{ $m->quantity_change > 0 ? number_format($m->quantity_change) : '' }}</td>
                                    <td class="text-right">{{ $m->quantity_change < 0 ? number_format(abs($m->quantity_change)) : '' }}</td>
                                    <td class="text-right">{{ number_format($m->balance_after) }}</td>
                                    <td>{{ $m->user?->name ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t border-line font-semibold">
                            <tr class="[&>td]:px-4 [&>td]:py-3">
                                <td colspan="3">Totals and closing balance</td>
                                <td class="text-right">{{ number_format($in) }}</td>
                                <td class="text-right">{{ number_format($out) }}</td>
                                <td class="text-right">{{ number_format($closing) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </x-card>
    @endif
</x-layouts.app>
