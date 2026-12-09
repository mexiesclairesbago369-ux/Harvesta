@php
    $a4 = $format === 'a4';
    $other = $a4 ? route('sales.receipt', $sale) : route('sales.receipt', [$sale, 'format' => 'a4']);
    $unit = fn ($item) => \Illuminate\Support\Str::plural(strtolower($item->product->unit->label()), $item->quantity);
@endphp
<x-layouts.print :paper="$a4 ? 'a4' : '80mm'" :header="$a4" :title="'Receipt '.$sale->number">
    <div data-print-hide class="mb-5 space-y-3">
        @if (session('success'))
            <p role="status" class="rounded-md bg-forest-soft px-3 py-2 text-sm text-forest"><span class="font-semibold">Done:</span> {{ session('success') }}</p>
        @endif
        <div class="flex flex-wrap gap-2">
            <x-button :href="route('pos.index')" size="lg">New sale</x-button>
            <x-button variant="secondary" onclick="window.print()">Print</x-button>
            <x-button :href="$other" variant="secondary">{{ $a4 ? 'Switch to 80 mm' : 'Switch to A4' }}</x-button>
            <x-button :href="route('sales.show', $sale)" variant="ghost">View sale</x-button>
        </div>
    </div>

    @if ($a4)
        <article class="relative text-ink">
            @if ($sale->isVoided())
                <p class="absolute right-0 top-0 -rotate-6 rounded border-4 border-black px-4 py-1 text-3xl font-bold tracking-widest text-black">VOIDED</p>
            @endif
            <h1 class="mt-2 font-display text-3xl font-bold text-forest">Receipt {{ $sale->number }}</h1>
            <dl class="mt-3 grid max-w-md grid-cols-[8rem_1fr] gap-y-1 text-sm">
                <dt class="text-muted">Date</dt><dd class="num">{{ $sale->sold_at->format('M j, Y g:i A') }}</dd>
                <dt class="text-muted">Cashier</dt><dd>{{ $sale->cashier?->name ?? '—' }}</dd>
                @if ($sale->customer)
                    <dt class="text-muted">Customer</dt><dd>{{ $sale->customer->name }}</dd>
                @endif
                <dt class="text-muted">Payment</dt><dd>{{ $sale->payment_type->label() }}@if ($sale->gcash_reference) <span class="num">(ref. {{ $sale->gcash_reference }})</span>@endif</dd>
            </dl>

            <table class="num mt-6 w-full border-collapse text-left text-sm">
                <thead>
                    <tr class="border-b-2 border-ink [&>th]:py-2 [&>th]:font-semibold">
                        <th>Item</th><th class="text-right">Qty</th><th class="text-right">Unit price</th><th class="text-right">Amount</th>
                    </tr>
                </thead>
                <tbody class="[&>tr]:border-b [&>tr]:border-line [&>tr>td]:py-2">
                    @foreach ($sale->items as $item)
                        <tr>
                            <td>{{ $item->product->name }}@if ($item->product->unit_size) <span class="text-muted">({{ $item->product->unit_size }})</span>@endif</td>
                            <td class="text-right">{{ number_format($item->quantity) }} {{ $unit($item) }}</td>
                            <td class="text-right"><x-money :amount="$item->unit_price" /></td>
                            <td class="text-right"><x-money :amount="$item->line_total" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <dl class="num ml-auto mt-4 w-full max-w-xs space-y-1 text-sm">
                <div class="flex justify-between"><dt>Subtotal</dt><dd><x-money :amount="$sale->subtotal" /></dd></div>
                @if ((float) $sale->discount > 0)
                    <div class="flex justify-between"><dt>Discount</dt><dd>−<x-money :amount="$sale->discount" /></dd></div>
                @endif
                <div class="flex justify-between border-t-2 border-ink pt-2 text-xl font-bold"><dt>Total</dt><dd><x-money :amount="$sale->total" /></dd></div>
                @if ($sale->payment_type === \App\Enums\PaymentType::Utang)
                    <div class="flex justify-between"><dt>Paid by</dt><dd>Utang</dd></div>
                    <div class="flex justify-between"><dt>Due on</dt><dd>{{ $sale->credit_due_on?->format('M j, Y') ?? '�' }}</dd></div>
                @endif
                @if ($sale->payment_type === \App\Enums\PaymentType::Cash)
                    <div class="flex justify-between"><dt>Cash tendered</dt><dd><x-money :amount="$sale->amount_tendered" /></dd></div>
                    <div class="flex justify-between"><dt>Change</dt><dd><x-money :amount="$sale->change_due" /></dd></div>
                @endif
            </dl>

            @if ($sale->payment_type === \App\Enums\PaymentType::Utang && $sale->credit_due_on)
                <p class="mt-6 text-sm text-ink">Please pay by {{ $sale->credit_due_on->format('M j, Y') }}.</p>
            @endif
            <p class="mt-10 text-sm text-muted">Thank you! Please keep this receipt. — {{ config('app.name') }}</p>
        </article>
    @else
        <article class="receipt-80mm">
            <p class="text-center font-display text-lg font-bold">{{ config('app.name') }}</p>
            @if ($sale->isVoided())
                <p class="my-2 border-2 border-black py-1 text-center text-base font-bold tracking-widest">VOIDED</p>
            @endif
            <p class="mt-1 text-center">Sale {{ $sale->number }}</p>
            <p class="text-center">{{ $sale->sold_at->format('M j, Y g:i A') }}</p>
            <p class="text-center">Cashier: {{ $sale->cashier?->name ?? '—' }}</p>
            @if ($sale->customer)
                <p class="text-center">Customer: {{ $sale->customer->name }}</p>
            @endif
            <hr>
            @foreach ($sale->items as $item)
                <div class="mb-1">
                    <p>{{ $item->product->name }}</p>
                    <p class="flex justify-between"><span class="num">{{ number_format($item->quantity) }} × <x-money :amount="$item->unit_price" /></span><span class="num"><x-money :amount="$item->line_total" /></span></p>
                </div>
            @endforeach
            <hr>
            <p class="flex justify-between"><span>Subtotal</span><span class="num"><x-money :amount="$sale->subtotal" /></span></p>
            @if ((float) $sale->discount > 0)
                <p class="flex justify-between"><span>Discount</span><span class="num">−<x-money :amount="$sale->discount" /></span></p>
            @endif
            <p class="flex justify-between text-base font-bold"><span>TOTAL</span><span class="num"><x-money :amount="$sale->total" /></span></p>
            <hr>
            <p class="flex justify-between"><span>Paid by</span><span>{{ $sale->payment_type->label() }}</span></p>
            @if ($sale->payment_type === \App\Enums\PaymentType::Cash)
                <p class="flex justify-between"><span>Tendered</span><span class="num"><x-money :amount="$sale->amount_tendered" /></span></p>
                <p class="flex justify-between"><span>Change</span><span class="num"><x-money :amount="$sale->change_due" /></span></p>
            @elseif ($sale->payment_type === \App\Enums\PaymentType::Gcash)
                <p class="flex justify-between"><span>GCash ref.</span><span class="num">{{ $sale->gcash_reference }}</span></p>
            @elseif ($sale->payment_type === \App\Enums\PaymentType::Utang)
                <p class="flex justify-between"><span>Due on</span><span class="num">{{ $sale->credit_due_on?->format('M j, Y') ?? '�' }}</span></p>
                @if ($sale->credit_due_on)
                    <p class="mt-1 text-center">Please pay by {{ $sale->credit_due_on->format('M j, Y') }}.</p>
                @endif
            @endif
            <hr>
            <p class="text-center">Thank you!</p>
            <p class="text-center">Please keep this receipt.</p>
        </article>
    @endif
</x-layouts.print>
