@php
    $hasBalance = bccomp($balance, '0', 2) === 1;
    $agingLabels = ['current' => 'Current', '1_30' => '1–30 days', '31_60' => '31–60 days', '61_90' => '61–90 days', '90_plus' => 'Over 90 days'];
    $payErrors = $errors->hasAny(['amount', 'method', 'reference', 'notes']);
    $oldMethod = old('method', 'cash') === 'gcash' ? 'gcash' : 'cash';
@endphp
<x-layouts.app :title="$customer->name">
    <x-page-header :title="$customer->name" :description="$customer->address">
        <x-slot:actions>
            <x-button :href="route('customers.edit', $customer)" variant="secondary">Edit</x-button>
            @can('delete', $customer)
                <x-confirm-dialog variant="danger" trigger-label="Delete" confirm-label="Delete customer"
                    title="Delete this customer?"
                    message="{{ $customer->name }} will be removed. Customers with sales or utang payments on record can't be deleted."
                    :action="route('customers.destroy', $customer)" method="DELETE" />
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 *:min-w-0 lg:grid-cols-2 lg:items-start">
        <x-card title="Details">
            <dl class="grid gap-5 sm:grid-cols-2">
                <div><dt class="text-label text-muted">Phone</dt><dd class="mt-1 text-ink num">{{ $customer->phone ?: '—' }}</dd></div>
                <div><dt class="text-label text-muted">Barangay / town</dt><dd class="mt-1 text-ink">{{ $customer->address ?: '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-label text-muted">Farm notes</dt><dd class="mt-1 whitespace-pre-line text-ink">{{ $customer->farm_notes ?: '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-label text-muted">Notes</dt><dd class="mt-1 whitespace-pre-line text-ink">{{ $customer->notes ?: '—' }}</dd></div>
            </dl>
        </x-card>

        <x-card title="Utang">
            <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
                <div>
                    <p class="text-label text-muted">Utang balance</p>
                    @if ($hasBalance)
                        <p class="num font-display text-4xl font-semibold leading-tight text-forest"><x-money :amount="$balance" /></p>
                    @else
                        <p class="font-display text-4xl font-semibold leading-tight text-forest">No utang</p>
                    @endif
                    @if ($overdueSince)
                        <p class="mt-2 flex flex-wrap items-center gap-2 text-sm text-muted">
                            <x-status-badge tone="warn">Overdue</x-status-badge>
                            <span>since <span class="num">{{ $overdueSince->format('M j, Y') }}</span></span>
                        </p>
                    @endif
                </div>
                <dl class="space-y-1 text-sm">
                    <div class="flex justify-between gap-6"><dt class="text-muted">Utang limit</dt><dd><x-money :amount="$customer->credit_limit" /></dd></div>
                    <div class="flex justify-between gap-6"><dt class="text-muted">Remaining limit</dt><dd class="font-medium text-ink"><x-money :amount="$remaining" /></dd></div>
                </dl>
            </div>

            @if ($hasBalance)
                <table class="num mt-5 w-full text-sm">
                    <caption class="sr-only">Utang by days past due</caption>
                    <thead class="text-label text-muted">
                        <tr class="border-b border-line [&>th]:pb-2 [&>th]:text-right [&>th]:font-medium">
                            @foreach ($agingLabels as $label)
                                <th scope="col">{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="[&>td]:pt-2 [&>td]:text-right">
                            @foreach ($agingLabels as $key => $label)
                                <td @class(['text-muted' => bccomp($aging[$key], '0', 2) === 0, 'font-medium text-ink' => bccomp($aging[$key], '0', 2) === 1])><x-money :amount="$aging[$key]" /></td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            @endif

            <div class="mt-5 flex flex-wrap gap-2 border-t border-line pt-4">
                @if ($hasBalance)
                    <x-button type="button" x-data x-on:click="$dispatch('open-pay')" aria-controls="pay">Pay utang</x-button>
                @endif
                <x-button :href="route('customers.statement', $customer)" variant="secondary">Statement of account</x-button>
            </div>

            @if ($hasBalance)
                <div id="pay" x-data="{ open: {{ $payErrors ? 'true' : 'false' }} || location.hash === '#pay', method: '{{ $oldMethod }}', amount: @js((string) old('amount', $balance)) }"
                    x-on:open-pay.window="open = true; $nextTick(() => $refs.amount.focus())"
                    x-init="if (open) $nextTick(() => $el.scrollIntoView({ block: 'nearest' }))" class="scroll-mt-4">
                    <form x-show="open" x-cloak x-transition.opacity.duration.150ms method="POST" action="{{ route('customers.payments.store', $customer) }}"
                        class="mt-4 space-y-4 rounded-md border border-line bg-ivory p-4">
                        @csrf
                        <h3 class="font-display text-base font-semibold text-ink">Record an utang payment</h3>

                        <x-field label="Amount (₱)" name="amount" required :hint="'Balance is '.\App\Support\Money::format($balance).'.'">
                            <div class="flex gap-2">
                                <input id="amount" name="amount" type="number" step="0.01" min="0.01" inputmode="decimal" required x-ref="amount" x-model="amount"
                                    @if ($errors->has('amount')) aria-invalid="true" aria-describedby="amount-error" @endif
                                    class="num h-11 w-full rounded-md border bg-white px-3 text-ink focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold {{ $errors->has('amount') ? 'border-danger' : 'border-line' }}">
                                <x-button type="button" variant="secondary" class="shrink-0" @click="amount = '{{ $balance }}'">Full balance</x-button>
                            </div>
                        </x-field>

                        <fieldset>
                            <legend class="mb-1.5 text-label text-ink">Method</legend>
                            <div class="flex gap-2">
                                @foreach (['cash' => 'Cash', 'gcash' => 'GCash'] as $value => $label)
                                    <label class="flex h-11 cursor-pointer items-center gap-2 rounded-md border border-line bg-white px-4 text-sm font-medium text-ink has-[:checked]:border-forest has-[:checked]:bg-forest-soft has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-gold">
                                        <input type="radio" name="method" value="{{ $value }}" x-model="method" class="accent-forest"> {{ $label }}
                                    </label>
                                @endforeach
                            </div>
                            @error('method') <p class="mt-1.5 text-sm text-danger">{{ $message }}</p> @enderror
                        </fieldset>

                        <div x-show="method === 'gcash'" x-cloak>
                            <x-field label="GCash reference number" name="reference" maxlength="50" autocomplete="off" x-bind:required="method === 'gcash'" />
                        </div>

                        <x-field label="Notes" name="notes" hint="Optional.">
                            <x-textarea name="notes" id="notes" hint="Optional." rows="2" maxlength="500" />
                        </x-field>

                        <div class="flex flex-wrap gap-2">
                            <x-button type="submit">Record payment</x-button>
                            <x-button type="button" variant="ghost" @click="open = false">Cancel</x-button>
                        </div>
                    </form>
                </div>
            @endif
        </x-card>
    </div>

    <div class="mt-6 grid gap-6 *:min-w-0 xl:grid-cols-2 xl:items-start">
        <section aria-labelledby="recent-sales" class="[&_td]:whitespace-nowrap [&_th]:whitespace-nowrap">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 id="recent-sales" class="font-display text-lg font-semibold text-ink">Recent utang sales</h2>
                <a href="{{ route('customers.statement', $customer) }}" class="text-sm font-medium text-forest hover:underline">Full statement</a>
            </div>
            <x-table>
                <x-slot:head>
                    <th>Sale</th>
                    <th>Date</th>
                    <th class="hidden sm:table-cell">Due</th>
                    <th class="text-right">Total</th>
                    <th class="text-right">Remaining</th>
                    <th>Status</th>
                </x-slot:head>
                @forelse ($recentSales as $sale)
                    @php
                        $open = $openSales->get($sale->id);
                        $isOverdue = $open && $sale->credit_due_on && $sale->credit_due_on->copy()->startOfDay()->lt($today);
                    @endphp
                    <tr>
                        <td><a href="{{ route('sales.show', $sale) }}" class="font-medium text-forest hover:underline">{{ $sale->number }}</a></td>
                        <td>{{ $sale->sold_at->format('M j, Y') }}</td>
                        <td class="hidden sm:table-cell">{{ $sale->credit_due_on?->format('M j, Y') ?? '—' }}</td>
                        <td class="text-right"><x-money :amount="$sale->total" /></td>
                        <td class="text-right">@if ($open)<x-money :amount="$open['remaining']" />@else <span class="text-muted">—</span>@endif</td>
                        <td>
                            @if ($isOverdue)
                                <x-status-badge tone="warn">Overdue</x-status-badge>
                            @elseif ($open)
                                <x-status-badge>Open</x-status-badge>
                            @else
                                <x-status-badge tone="success">Paid</x-status-badge>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="!py-8 text-center text-muted">No utang sales yet.</td></tr>
                @endforelse
            </x-table>
        </section>

        <section aria-labelledby="recent-payments" class="[&_td]:whitespace-nowrap [&_th]:whitespace-nowrap">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 id="recent-payments" class="font-display text-lg font-semibold text-ink">Recent payments</h2>
                <a href="{{ route('customers.statement', $customer) }}" class="text-sm font-medium text-forest hover:underline">Full statement</a>
            </div>
            <x-table>
                <x-slot:head>
                    <th>Date</th>
                    <th class="text-right">Amount</th>
                    <th>Method</th>
                    <th class="hidden sm:table-cell">Reference</th>
                    <th class="hidden md:table-cell">Received by</th>
                </x-slot:head>
                @forelse ($recentPayments as $payment)
                    <tr>
                        <td>{{ $payment->paid_at->format('M j, Y') }}</td>
                        <td class="text-right"><x-money :amount="$payment->amount" /></td>
                        <td>{{ $payment->method->label() }}</td>
                        <td class="hidden sm:table-cell">{{ $payment->reference ?: '—' }}</td>
                        <td class="hidden md:table-cell">{{ $payment->receivedBy?->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="!py-8 text-center text-muted">No payments recorded yet.</td></tr>
                @endforelse
            </x-table>
        </section>
    </div>
</x-layouts.app>
