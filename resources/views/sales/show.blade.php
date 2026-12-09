@php
    $canSeeCost = auth()->user()->can('viewCost', $sale);
@endphp
<x-layouts.app :title="'Sale '.$sale->number">
    <x-page-header :title="$sale->number"
        :description="'Sold on '.$sale->sold_at->format('M j, Y').' at '.$sale->sold_at->format('g:i A').' by '.($sale->cashier?->name ?? 'a former user').'.'">
        <x-slot:actions>
            @if ($sale->isVoided())
                <x-status-badge tone="danger">Voided</x-status-badge>
            @endif
            <x-button :href="route('sales.receipt', $sale)" variant="secondary">Print receipt</x-button>
            @can('void', $sale)
                @unless ($sale->isVoided())
                    <x-confirm-dialog :action="route('sales.void', $sale)" title="Void sale {{ $sale->number }}?"
                        message="The items go back into stock and the sale no longer counts in totals. This can't be undone."
                        triggerLabel="Void sale" confirmLabel="Void sale" variant="danger">
                        <x-field label="Reason" name="reason" required>
                            <x-textarea name="reason" rows="3" required maxlength="500" />
                        </x-field>
                    </x-confirm-dialog>
                @endunless
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($errors->has('reason'))
        <div role="alert" class="mb-4 rounded-md border border-danger/30 bg-danger-soft px-4 py-3 text-sm text-danger">{{ $errors->first('reason') }}</div>
    @endif

    @if ($sale->isVoided())
        <div role="note" class="mb-4 rounded-lg border border-danger/30 bg-danger-soft px-5 py-4 text-danger">
            <p class="font-semibold">This sale was voided.</p>
            <p class="mt-1 text-sm">
                Voided by {{ $sale->voidedBy?->name ?? 'an admin' }} on {{ $sale->voided_at?->format('M j, Y \a\t g:i A') }}.
                Reason: {{ $sale->void_reason }}
            </p>
        </div>
    @endif

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start">
        <x-table>
            <x-slot:head>
                <th>Product</th>
                <th class="text-right">Quantity</th>
                <th class="text-right">Unit price</th>
                @if ($canSeeCost)
                    <th class="hidden text-right md:table-cell">Unit cost</th>
                @endif
                <th class="text-right">Line total</th>
                @if ($canSeeCost)
                    <th class="hidden text-right md:table-cell">Profit</th>
                @endif
            </x-slot:head>
            @foreach ($sale->items as $item)
                <tr>
                    <td><a href="{{ route('products.show', $item->product) }}" class="font-medium text-forest hover:underline">{{ $item->product->name }}</a></td>
                    <td class="text-right">{{ number_format($item->quantity) }} <span class="text-muted">{{ \Illuminate\Support\Str::plural(strtolower($item->product->unit->label()), $item->quantity) }}</span></td>
                    <td class="text-right"><x-money :amount="$item->unit_price" /></td>
                    @if ($canSeeCost)
                        <td class="hidden text-right md:table-cell"><x-money :amount="$item->unit_cost" /></td>
                    @endif
                    <td class="text-right"><x-money :amount="$item->line_total" /></td>
                    @if ($canSeeCost)
                        <td class="hidden text-right md:table-cell"><x-money :amount="$item->lineProfit()" /></td>
                    @endif
                </tr>
            @endforeach
        </x-table>

        <x-card title="Payment">
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-muted">Subtotal</dt><dd class="num"><x-money :amount="$sale->subtotal" /></dd></div>
                <div class="flex justify-between"><dt class="text-muted">Discount</dt><dd class="num"><x-money :amount="$sale->discount" /></dd></div>
                <div class="flex items-baseline justify-between border-t border-line pt-3">
                    <dt class="font-medium text-ink">Total</dt>
                    <dd @class(['num font-display text-2xl font-bold text-forest', 'line-through' => $sale->isVoided()])><x-money :amount="$sale->total" /></dd>
                </div>
                <div class="h-0.5 w-12 bg-gold" aria-hidden="true"></div>
                <div class="flex justify-between pt-2"><dt class="text-muted">{{ $sale->payment_type === \App\Enums\PaymentType::Utang ? 'Paid by' : 'Paid with' }}</dt><dd><x-status-badge :tone="$sale->payment_type->tone()">{{ $sale->payment_type->label() }}</x-status-badge></dd></div>
                @if ($sale->payment_type === \App\Enums\PaymentType::Cash)
                    <div class="flex justify-between"><dt class="text-muted">Amount tendered</dt><dd class="num"><x-money :amount="$sale->amount_tendered" /></dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Change</dt><dd class="num"><x-money :amount="$sale->change_due" /></dd></div>
                @elseif ($sale->payment_type === \App\Enums\PaymentType::Gcash)
                    <div class="flex justify-between"><dt class="text-muted">GCash reference</dt><dd class="num">{{ $sale->gcash_reference }}</dd></div>
                @endif
                @if ($sale->payment_type === \App\Enums\PaymentType::Utang)
                    <div class="flex justify-between"><dt class="text-muted">Due on</dt><dd class="num">{{ $sale->credit_due_on?->format('M j, Y') ?? '—' }}</dd></div>
                @endif
                <div class="flex justify-between"><dt class="text-muted">Customer</dt><dd>@if ($sale->customer)<a href="{{ route('customers.show', $sale->customer) }}" class="text-forest hover:underline">{{ $sale->customer->name }}</a>@else Walk-in @endif</dd></div>
            </dl>
        </x-card>
    </div>
</x-layouts.app>
