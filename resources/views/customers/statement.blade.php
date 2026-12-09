@php
    $agingLabels = ['current' => 'Current', '1_30' => '1–30 days past due', '31_60' => '31–60 days', '61_90' => '61–90 days', '90_plus' => 'Over 90 days'];
@endphp
<x-layouts.print paper="a4" :title="'Statement of account - '.$customer->name">
    <div data-print-hide class="mb-5 flex flex-wrap gap-2">
        <x-button variant="secondary" onclick="window.print()">Print</x-button>
        <x-button :href="route('customers.show', $customer)" variant="ghost">Back to customer</x-button>
    </div>

    <article class="text-ink">
        <h1 class="mt-2 font-display text-3xl font-bold text-forest">Statement of account</h1>
        <dl class="mt-3 grid max-w-lg grid-cols-[9rem_1fr] gap-y-1 text-sm">
            <dt class="text-muted">Customer</dt><dd class="font-medium">{{ $customer->name }}</dd>
            @if ($customer->address)<dt class="text-muted">Address</dt><dd>{{ $customer->address }}</dd>@endif
            @if ($customer->phone)<dt class="text-muted">Phone</dt><dd class="num">{{ $customer->phone }}</dd>@endif
            <dt class="text-muted">Statement date</dt><dd class="num">{{ now()->format('M j, Y') }}</dd>
            <dt class="text-muted">Utang limit</dt><dd><x-money :amount="$customer->credit_limit" /></dd>
        </dl>

        <table class="num mt-6 w-full border-collapse text-left text-sm">
            <thead>
                <tr class="border-b-2 border-ink [&>th]:py-2 [&>th]:font-semibold">
                    <th>Date</th><th>Description</th><th class="text-right">Charges</th><th class="text-right">Payments</th><th class="text-right">Balance</th>
                </tr>
            </thead>
            <tbody class="[&>tr]:border-b [&>tr]:border-line [&>tr>td]:py-2">
                @forelse ($rows as $row)
                    <tr>
                        <td>{{ $row['date']->format('M j, Y') }}</td>
                        <td>{{ $row['description'] }}</td>
                        <td class="text-right">@if ($row['type'] === 'sale')<x-money :amount="$row['debit']" />@endif</td>
                        <td class="text-right">@if ($row['type'] === 'payment')<x-money :amount="$row['credit']" />@endif</td>
                        <td class="text-right"><x-money :amount="$row['balance']" /></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center text-muted">No utang sales or payments yet.</td></tr>
                @endforelse
            </tbody>
        </table>

        <dl class="num ml-auto mt-4 w-full max-w-xs text-sm">
            <div class="flex justify-between border-t-2 border-ink pt-2 text-xl font-bold"><dt>Balance due</dt><dd><x-money :amount="$balance" /></dd></div>
        </dl>

        <table class="num mt-8 w-full max-w-xl border-collapse text-sm">
            <caption class="mb-2 text-left font-semibold">Unpaid utang by days past due</caption>
            <thead>
                <tr class="border-b border-ink [&>th]:py-1.5 [&>th]:text-right [&>th]:font-medium">
                    @foreach ($agingLabels as $label)<th scope="col">{{ $label }}</th>@endforeach
                </tr>
            </thead>
            <tbody>
                <tr class="[&>td]:py-1.5 [&>td]:text-right">
                    @foreach ($agingLabels as $key => $label)<td><x-money :amount="$aging[$key]" /></td>@endforeach
                </tr>
            </tbody>
        </table>

        <p class="mt-8 text-sm">Please settle overdue utang at the counter.</p>
    </article>
</x-layouts.print>
