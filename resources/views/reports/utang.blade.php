<x-layouts.app title="Utang report">
    <x-page-header class="print:hidden" title="Utang report" description="Who owes what, and how long it has been past due.">
        <x-slot:actions>@include('reports.partials.print-button')</x-slot:actions>
    </x-page-header>
    @include('reports.partials.print-heading', ['title' => 'Utang report', 'subtitle' => 'Balances as of '.now()->format('M j, Y').'. Overdue customers first.'])

    <div class="grid grid-cols-1 gap-4 min-[440px]:grid-cols-2 lg:grid-cols-3 print:grid-cols-3">
        <x-stat-tile label="Total outstanding" :accent="true"><x-money :amount="$outstanding" /></x-stat-tile>
        <x-stat-tile label="Customers with utang" :value="number_format($customers->count())" />
        <x-stat-tile label="Overdue customers" :value="number_format($overdueCount)" />
    </div>

    <x-card title="Aging" class="mt-5" :padding="false">
        @if ($customers->isEmpty())
            <x-empty-state icon="heroicon-o-banknotes" title="No utang outstanding.">Customers with an unpaid balance will be listed here.</x-empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="num w-full text-left text-sm">
                    <thead class="bg-ivory text-label text-muted">
                        <tr class="[&>th]:px-4 [&>th]:py-3 [&>th]:font-medium">
                            <th>Customer</th><th>Phone</th><th class="text-right">Limit</th><th class="text-right">Balance</th>
                            <th class="text-right">Current</th><th class="text-right">1–30 days</th><th class="text-right">31–60 days</th>
                            <th class="text-right">61–90 days</th><th class="text-right">Over 90 days</th><th>Oldest due</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line [&>tr>td]:px-4 [&>tr>td]:py-2.5">
                        @foreach ($customers as $c)
                            <tr class="break-inside-avoid">
                                <td>
                                    <a href="{{ route('customers.statement', $c) }}" class="text-forest hover:underline">{{ $c->name }}</a>
                                    @if ($c->getAttribute('overdue'))
                                        <x-status-badge tone="danger" class="ml-1">Overdue</x-status-badge>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">{{ $c->phone ?: '—' }}</td>
                                <td class="text-right"><x-money :amount="$c->credit_limit" /></td>
                                <td class="text-right font-medium"><x-money :amount="$c->getAttribute('balance')" /></td>
                                @foreach (['current', '1_30', '31_60', '61_90', '90_plus'] as $key)
                                    <td class="text-right"><x-money :amount="$c->getAttribute('aging')[$key]" /></td>
                                @endforeach
                                <td class="whitespace-nowrap">{{ $c->getAttribute('oldest_due_on')?->format('M j, Y') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t border-line font-semibold">
                        <tr class="[&>td]:px-4 [&>td]:py-3">
                            <td colspan="3">Totals</td>
                            <td class="text-right"><x-money :amount="$outstanding" /></td>
                            @foreach (['current', '1_30', '31_60', '61_90', '90_plus'] as $key)
                                <td class="text-right"><x-money :amount="$totals[$key]" /></td>
                            @endforeach
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </x-card>
    <p class="mt-3 text-sm text-muted">Payments are applied to the oldest utang first. "Oldest due" is the earliest past-due date still unpaid.</p>
</x-layouts.app>
