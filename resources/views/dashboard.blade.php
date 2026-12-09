@php
    use App\Support\Money;

    $peso = fn ($v) => Money::format($v);
    $monthlyRows = collect($monthly)->map(fn ($m) => [$m['label'], $peso($m['sales']), $peso($m['profit'])])->all();
    $dailyRows = collect($daily)->map(fn ($d) => [$d['label'], $peso($d['sales'])])->all();
    $valueRows = fn ($set) => collect($set)->map(fn ($r) => [$r['label'], $peso($r['value'])])->all();
    $monthTotal = $peso($kpis['sales_month']);
@endphp
<x-layouts.app title="Dashboard">
    <x-page-header title="Dashboard" :description="now()->format('l, j F Y')" />

    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <x-stat-tile label="Sales today" :value="$peso($kpis['sales_today'])"
            :hint="$kpis['transactions_today'].' '.\Illuminate\Support\Str::plural('transaction', $kpis['transactions_today'])" />
        <x-stat-tile label="Sales this month" :value="$peso($kpis['sales_month'])" />
        <x-stat-tile label="Gross profit this month" :value="$peso($kpis['gross_profit_month'])" accent />
        <x-stat-tile label="Utang outstanding" :value="$peso($kpis['utang_outstanding'])"
            :hint="$kpis['utang_overdue_count'].' overdue'" />
        <x-stat-tile label="Inventory value at cost" :value="$peso($kpis['inventory_value'])" />
        <x-stat-tile label="Low-stock items" :value="number_format($kpis['low_stock_count'])" hint="At or below reorder level, including out of stock" />
        <x-stat-tile label="Out-of-stock items" :value="number_format($kpis['out_of_stock_count'])" />
    </div>

    <div class="mt-6 space-y-6">
        @include('dashboard.chart-card', [
            'id' => 'chart-monthly',
            'title' => 'Sales and gross profit, last 12 months',
            'aria' => 'Bar and line chart of monthly sales and gross profit for the last 12 months. Sales this month: '.$monthTotal.'.',
            'headers' => ['Month', 'Sales', 'Gross profit'],
            'rows' => $monthlyRows,
            'empty' => ! $hasSales,
            'tall' => true,
        ])

        <div class="grid gap-6 lg:grid-cols-2">
            @include('dashboard.chart-card', [
                'id' => 'chart-daily',
                'title' => 'Daily sales, last 30 days',
                'aria' => 'Line chart of daily sales for the last 30 days.',
                'headers' => ['Day', 'Sales'],
                'rows' => $dailyRows,
                'empty' => ! $hasSales,
            ])
            @include('dashboard.chart-card', [
                'id' => 'chart-payments',
                'title' => 'Payment mix this month',
                'aria' => 'Doughnut chart of this month\'s sales by payment type: '.collect($paymentMix)->map(fn ($r) => $r['label'].' '.$peso($r['value']))->implode(', ').'.',
                'headers' => ['Payment', 'Sales'],
                'rows' => $valueRows($paymentMix),
                'empty' => ! $hasSales || collect($paymentMix)->sum('value') <= 0,
            ])
            @include('dashboard.chart-card', [
                'id' => 'chart-categories',
                'title' => 'Sales by category this month',
                'aria' => 'Doughnut chart of this month\'s sales by product category.',
                'headers' => ['Category', 'Sales'],
                'rows' => $valueRows($categories),
                'empty' => count($categories) === 0,
            ])
            @include('dashboard.chart-card', [
                'id' => 'chart-products',
                'title' => 'Top 10 products this month',
                'aria' => 'Horizontal bar chart of the top 10 products by revenue this month.',
                'headers' => ['Product', 'Revenue'],
                'rows' => $valueRows($topProducts),
                'empty' => count($topProducts) === 0,
            ])
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-card title="Low stock" :padding="false">
                <x-slot:actions><a href="{{ route('stock.low') }}" class="text-sm font-medium text-forest hover:underline">View all</a></x-slot:actions>
                @if ($lowStock->isEmpty())
                    <x-empty-state icon="heroicon-o-check-circle" title="Stock levels look good" class="!py-8">No active product is at or below its reorder level.</x-empty-state>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($lowStock as $product)
                            <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 px-5 py-3">
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-ink">{{ $product->name }}</p>
                                    <p class="num text-sm text-muted">{{ $product->stock_on_hand }} {{ strtolower($product->unit->label()) }} left, reorder at {{ $product->reorder_level }}</p>
                                </div>
                                <div class="flex items-center gap-3">
                                    @if ($product->stock_on_hand <= 0)
                                        <x-status-badge tone="danger">Out of stock</x-status-badge>
                                    @else
                                        <x-status-badge tone="warn">Low stock</x-status-badge>
                                    @endif
                                    <a href="{{ route('deliveries.create', ['product' => $product->id]) }}" class="text-sm font-medium text-forest hover:underline">Receive delivery</a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>

            <x-card title="Top utang balances" :padding="false">
                <x-slot:actions><a href="{{ route('utang.index') }}" class="text-sm font-medium text-forest hover:underline">View all</a></x-slot:actions>
                @if ($utang->isEmpty())
                    <x-empty-state icon="heroicon-o-banknotes" title="No utang outstanding" class="!py-8">Customers with an unpaid balance will be listed here.</x-empty-state>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($utang as $customer)
                            <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 px-5 py-3">
                                <a href="{{ route('customers.show', $customer) }}" class="min-w-0 truncate font-medium text-ink hover:underline">{{ $customer->name }}</a>
                                <div class="flex items-center gap-3">
                                    @if ($customer->overdue)
                                        <x-status-badge tone="warn">Overdue {{ $customer->days_overdue }} {{ \Illuminate\Support\Str::plural('day', $customer->days_overdue) }}</x-status-badge>
                                    @endif
                                    <x-money :amount="$customer->balance" class="font-medium text-ink" />
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </div>

        <x-card title="Recent sales" :padding="false">
            <x-slot:actions><a href="{{ route('sales.index') }}" class="text-sm font-medium text-forest hover:underline">View all</a></x-slot:actions>
            @if ($recentSales->isEmpty())
                <x-empty-state icon="heroicon-o-receipt-percent" title="No sales yet" class="!py-8">Completed sales from the point of sale appear here.</x-empty-state>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($recentSales as $sale)
                        <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 px-5 py-3">
                            <div class="min-w-0">
                                <a href="{{ route('sales.show', $sale) }}" class="num font-medium text-forest hover:underline">{{ $sale->number }}</a>
                                <p class="num text-sm text-muted">{{ $sale->sold_at->format('M j, g:i A') }}, {{ $sale->customer?->name ?? 'Walk-in' }}</p>
                            </div>
                            <div class="flex items-center gap-3">
                                @if ($sale->isVoided())
                                    <x-status-badge tone="danger">Voided</x-status-badge>
                                @endif
                                <x-status-badge :tone="$sale->payment_type->tone()">{{ $sale->payment_type->label() }}</x-status-badge>
                                <x-money :amount="$sale->total" @class(['font-medium', 'text-muted line-through' => $sale->isVoided(), 'text-ink' => ! $sale->isVoided()]) />
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>

    @if ($hasSales)
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const C = window.harvestaChartColors;
                const peso = (v) => '₱' + Number(v).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                const tick = (v) => '₱' + Number(v).toLocaleString('en-PH');
                const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const base = { responsive: true, maintainAspectRatio: false, animation: reduce ? false : { duration: 200 } };
                const tip = { callbacks: { label: (c) => ' ' + (c.dataset.label ? c.dataset.label + ': ' : '') + peso(c.parsed.y ?? c.parsed.x ?? c.parsed) } };
                const doughnutTip = { callbacks: { label: (c) => ' ' + c.label + ': ' + peso(c.parsed) } };
                const shades = [C.forest, C.gold, C.forest + 'B3', C.forest + '66', C.goldSoft, C.forestSoft];
                const yMoney = { beginAtZero: true, ticks: { callback: tick }, grid: { color: C.forestSoft } };
                const mount = (id, config) => { const el = document.getElementById(id); if (el) new window.Chart(el, config); };

                const monthly = @json($monthly);
                mount('chart-monthly', {
                    data: {
                        labels: monthly.map((m) => m.label),
                        datasets: [
                            { type: 'bar', label: 'Sales', data: monthly.map((m) => m.sales), backgroundColor: C.forest, borderRadius: 4, order: 2 },
                            { type: 'line', label: 'Gross profit', data: monthly.map((m) => m.profit), borderColor: C.gold, backgroundColor: C.gold, borderWidth: 2.5, pointRadius: 3, tension: 0.3, order: 1 },
                        ],
                    },
                    options: { ...base, interaction: { mode: 'index', intersect: false }, plugins: { legend: { position: 'bottom' }, tooltip: tip }, scales: { y: yMoney, x: { grid: { display: false } } } },
                });

                const daily = @json($daily);
                mount('chart-daily', {
                    type: 'line',
                    data: { labels: daily.map((d) => d.label), datasets: [{ label: 'Sales', data: daily.map((d) => d.sales), borderColor: C.forest, backgroundColor: C.forestSoft, fill: true, borderWidth: 2, pointRadius: 0, pointHoverRadius: 4, tension: 0.25 }] },
                    options: { ...base, interaction: { mode: 'index', intersect: false }, plugins: { legend: { display: false }, tooltip: tip }, scales: { y: yMoney, x: { grid: { display: false }, ticks: { maxTicksLimit: 8 } } } },
                });

                const doughnut = (id, rows) => mount(id, {
                    type: 'doughnut',
                    data: { labels: rows.map((r) => r.label), datasets: [{ data: rows.map((r) => r.value), backgroundColor: shades, borderColor: C.white, borderWidth: 2 }] },
                    options: { ...base, cutout: '62%', plugins: { legend: { position: 'bottom' }, tooltip: doughnutTip } },
                });
                doughnut('chart-payments', @json($paymentMix));
                doughnut('chart-categories', @json($categories));

                const top = @json($topProducts);
                mount('chart-products', {
                    type: 'bar',
                    data: { labels: top.map((p) => p.label), datasets: [{ label: 'Revenue', data: top.map((p) => p.value), backgroundColor: C.forest, borderRadius: 4 }] },
                    options: { ...base, indexAxis: 'y', plugins: { legend: { display: false }, tooltip: tip }, scales: { x: { beginAtZero: true, ticks: { callback: tick }, grid: { color: C.forestSoft } }, y: { grid: { display: false } } } },
                });
            });
        </script>
    @endif
</x-layouts.app>
