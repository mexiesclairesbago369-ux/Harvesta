<x-layouts.app title="Sales report">
    @php $rangeText = $from->format('M j, Y').' to '.$to->format('M j, Y'); @endphp
    <x-page-header class="print:hidden" title="Sales report" description="Completed sales for the dates you choose. Voided sales are excluded.">
        <x-slot:actions>@include('reports.partials.print-button')</x-slot:actions>
    </x-page-header>
    @include('reports.partials.print-heading', ['title' => 'Sales report', 'subtitle' => $rangeText.'. Voided sales are excluded.'])

    <form method="GET" action="{{ route('reports.sales') }}" data-print-hide class="mb-5 flex flex-wrap items-end gap-3">
        <div class="w-44"><x-field label="From" name="from" type="date" :value="$from->format('Y-m-d')" /></div>
        <div class="w-44"><x-field label="To" name="to" type="date" :value="$to->format('Y-m-d')" /></div>
        <x-button type="submit">Show report</x-button>
        <p class="basis-full text-sm text-muted">Up to {{ \App\Queries\SalesReport::MAX_DAYS }} days at a time.</p>
    </form>

    <div class="grid grid-cols-1 gap-4 min-[440px]:grid-cols-2 lg:grid-cols-4 print:grid-cols-4">
        <x-stat-tile label="Gross sales"><x-money :amount="$summary['gross']" /></x-stat-tile>
        <x-stat-tile label="Discounts"><x-money :amount="$summary['discount']" /></x-stat-tile>
        <x-stat-tile label="Net sales" :accent="true"><x-money :amount="$summary['net']" /></x-stat-tile>
        <x-stat-tile label="Transactions" :value="number_format($summary['count'])" />
        <x-stat-tile label="Cost of goods"><x-money :amount="$summary['cost']" /></x-stat-tile>
        <x-stat-tile label="Gross profit" :accent="true"><x-money :amount="$summary['profit']" /></x-stat-tile>
        <x-stat-tile label="Margin" :value="$summary['margin'] === null ? 'n/a' : number_format($summary['margin'], 1).'%'" />
    </div>

    <div class="mt-5 grid gap-5 *:min-w-0 lg:grid-cols-2 print:grid-cols-2">
        <x-card title="Payment types" :padding="false">
            <table class="num w-full text-left text-sm">
                <thead class="bg-ivory text-label text-muted">
                    <tr class="[&>th]:px-4 [&>th]:py-3 [&>th]:font-medium"><th>Payment</th><th class="text-right">Sales</th><th class="text-right">Total</th></tr>
                </thead>
                <tbody class="divide-y divide-line [&>tr>td]:px-4 [&>tr>td]:py-3">
                    @foreach ($payments as $row)
                        <tr><td>{{ $row['label'] }}</td><td class="text-right">{{ number_format($row['count']) }}</td><td class="text-right"><x-money :amount="$row['total']" /></td></tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t border-line font-semibold">
                    <tr class="[&>td]:px-4 [&>td]:py-3"><td>Total</td><td class="text-right">{{ number_format($summary['count']) }}</td><td class="text-right"><x-money :amount="$summary['net']" /></td></tr>
                </tfoot>
            </table>
        </x-card>

        <x-card title="By day" :padding="false">
            @if ($daily->isEmpty())
                <x-empty-state icon="heroicon-o-chart-bar" title="No sales in this range.">Try different dates.</x-empty-state>
            @else
                <div class="overflow-x-auto">
                <table class="num w-full text-left text-sm">
                    <thead class="bg-ivory text-label text-muted">
                        <tr class="[&>th]:px-4 [&>th]:py-3 [&>th]:font-medium"><th>Date</th><th class="text-right">Sales</th><th class="text-right">Net sales</th><th class="text-right">Cost</th><th class="text-right">Profit</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line [&>tr>td]:px-4 [&>tr>td]:py-2.5">
                        @foreach ($daily as $day)
                            <tr>
                                <td class="whitespace-nowrap">{{ $day['date']->format('M j, Y') }}</td>
                                <td class="text-right">{{ number_format($day['count']) }}</td>
                                <td class="text-right"><x-money :amount="$day['net']" /></td>
                                <td class="text-right"><x-money :amount="$day['cost']" /></td>
                                <td class="text-right"><x-money :amount="$day['profit']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            @endif
        </x-card>
    </div>

    <x-card title="Sales" class="mt-5" :padding="false">
        @if ($list_too_long)
            <p class="p-5 text-muted">Narrow the date range to list individual sales. The summary above still covers all {{ number_format($summary['count']) }} sales.</p>
        @elseif ($sales->isEmpty())
            <x-empty-state icon="heroicon-o-receipt-percent" title="No sales in this range.">Voided sales are excluded.</x-empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="num w-full text-left text-sm">
                    <thead class="bg-ivory text-label text-muted">
                        <tr class="[&>th]:px-4 [&>th]:py-3 [&>th]:font-medium">
                            <th>Sale</th><th>Date</th><th>Customer</th><th>Payment</th>
                            <th class="text-right">Total</th><th class="text-right">Cost</th><th class="text-right">Profit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line [&>tr>td]:px-4 [&>tr>td]:py-2.5">
                        @foreach ($sales as $row)
                            <tr class="break-inside-avoid">
                                <td><a href="{{ route('sales.show', $row['sale']) }}" class="text-forest hover:underline">{{ $row['sale']->number }}</a></td>
                                <td class="whitespace-nowrap">{{ $row['sale']->sold_at->format('M j, g:i A') }}</td>
                                <td>{{ $row['sale']->customer?->name ?? 'Walk-in' }}</td>
                                <td>{{ $row['sale']->payment_type->label() }}</td>
                                <td class="text-right"><x-money :amount="$row['sale']->total" /></td>
                                <td class="text-right"><x-money :amount="$row['cost']" /></td>
                                <td class="text-right"><x-money :amount="$row['profit']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t border-line font-semibold">
                        <tr class="[&>td]:px-4 [&>td]:py-3">
                            <td colspan="4">Total ({{ number_format($summary['count']) }} sales)</td>
                            <td class="text-right"><x-money :amount="$summary['net']" /></td>
                            <td class="text-right"><x-money :amount="$summary['cost']" /></td>
                            <td class="text-right"><x-money :amount="$summary['profit']" /></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </x-card>
    <p class="mt-3 text-sm text-muted">Voided sales are excluded.</p>
</x-layouts.app>
