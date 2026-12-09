<x-layouts.app title="Reports">
    <x-page-header title="Reports" description="Printable summaries of sales, stock and utang. Open one, then choose Print report." />

    @php
        $reports = [
            ['reports.sales', 'Sales', 'Sales by date range with cost, profit and payment-type totals.', 'heroicon-o-chart-bar'],
            ['reports.inventory', 'Inventory', 'Stock on hand, value at cost and retail value, with low and out-of-stock items.', 'heroicon-o-archive-box'],
            ['reports.stock-card', 'Stock card', 'Every stock movement for one product, with running balance.', 'heroicon-o-arrows-up-down'],
            ['reports.utang', 'Utang', 'Who owes what, and how overdue it is, in aging buckets.', 'heroicon-o-banknotes'],
        ];
    @endphp

    <div class="grid gap-5 sm:grid-cols-2">
        @foreach ($reports as [$route, $name, $text, $icon])
            <a href="{{ route($route) }}" class="group block rounded-lg border border-line bg-white p-5 shadow-card focus:outline-none focus:ring-2 focus:ring-gold motion-safe:transition-colors motion-safe:duration-150 hover:bg-forest-soft">
                <x-dynamic-component :component="$icon" class="size-6 text-forest" aria-hidden="true" />
                <h2 class="mt-3 font-display text-lg font-semibold text-ink">{{ $name }}</h2>
                <p class="mt-1 text-muted">{{ $text }}</p>
            </a>
        @endforeach
    </div>

    <x-card title="Customer statement" class="mt-5">
        <p class="mb-4 text-muted">A customer's utang sales, payments and running balance. Customers with an utang balance:</p>
        @if ($debtors->isEmpty())
            <p class="text-muted">No customer owes utang right now. Open a customer's page to see their statement.</p>
        @else
            <ul class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($debtors as $customer)
                    <li>
                        <a href="{{ route('customers.statement', $customer) }}" class="flex items-center justify-between gap-3 rounded-md border border-line px-3 py-2.5 hover:bg-forest-soft focus:outline-none focus:ring-2 focus:ring-gold">
                            <span class="truncate text-ink">{{ $customer->name }}</span>
                            <x-money :amount="$customer->getAttribute('balance')" class="text-muted" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
</x-layouts.app>
