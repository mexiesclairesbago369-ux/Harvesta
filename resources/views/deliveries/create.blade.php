@php
    $oldLines = old('lines');
    $initial = is_array($oldLines) && $oldLines !== []
        ? collect($oldLines)->map(fn ($l) => [
            'product_id' => (string) ($l['product_id'] ?? ''),
            'quantity' => (string) ($l['quantity'] ?? ''),
            'unit_cost' => (string) ($l['unit_cost'] ?? ''),
        ])->values()->all()
        : [[
            'product_id' => $preselect ? (string) $preselect : '',
            'quantity' => '',
            'unit_cost' => $preselect ? number_format($catalog[$preselect]['cost'], 2, '.', '') : '',
        ]];
    $lineErrors = collect($errors->getMessages())
        ->filter(fn ($m, $key) => str_starts_with($key, 'lines'))
        ->flatten()->unique()->values();
    // Which line fields failed (e.g. "lines.1.quantity"), so the editor can mark them.
    $lineErrorKeys = collect($errors->getMessages())->keys()
        ->filter(fn ($key) => str_starts_with($key, 'lines.'))->values()->all();
@endphp
<x-layouts.app title="Receive delivery">
    <x-page-header title="Receive delivery" description="Record what the supplier delivered. Stock goes up and each product's cost price follows the unit cost you enter." />

    <form method="POST" action="{{ route('deliveries.store') }}" novalidate
        x-data="deliveryForm(@js($initial), @js($catalog), @js($lineErrorKeys))" class="space-y-5">
        @csrf

        <x-card title="Delivery details">
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <x-field label="Supplier" name="supplier_id" required>
                    <x-select name="supplier_id" :options="$suppliers" placeholder="Choose a supplier" required />
                </x-field>
                <x-field label="Supplier reference" name="reference" required hint="The delivery receipt or invoice number." maxlength="50" />
                <x-field label="Date received" name="received_on" type="date" :value="$today" :max="$today" required />
                <div class="sm:col-span-2 lg:col-span-3">
                    <x-field label="Notes" name="notes">
                        <x-textarea name="notes" rows="2" />
                    </x-field>
                </div>
            </div>
        </x-card>

        <x-card title="Products received">
            @if ($lineErrors->isNotEmpty())
                <div id="line-errors" role="alert" class="mb-4 rounded-md border border-danger/30 bg-danger-soft px-4 py-3 text-sm text-danger">
                    <ul class="list-inside list-disc space-y-0.5">
                        @foreach ($lineErrors as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="space-y-4">
                <template x-for="(line, i) in lines" :key="line.key">
                    <div class="grid gap-3 rounded-lg border border-line bg-ivory/50 p-3 sm:grid-cols-[minmax(0,1fr)_7rem_8rem_8rem_auto] sm:items-end">
                        <div>
                            <label :for="'line-product-' + i" class="mb-1.5 block text-label text-ink" x-text="'Product (line ' + (i + 1) + ')'"></label>
                            <select :id="'line-product-' + i" :name="'lines[' + i + '][product_id]'" x-model="line.product_id" @change="pick(line)"
                                :aria-invalid="bad(i, 'product_id') ? 'true' : null" :aria-describedby="bad(i, 'product_id') ? 'line-errors' : null"
                                :class="bad(i, 'product_id') ? 'border-danger' : 'border-line'"
                                class="h-11 w-full rounded-md border bg-white pl-3 pr-9 text-ink focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold">
                                <option value="">Choose a product</option>
                                @foreach ($groups as $category => $items)
                                    <optgroup label="{{ $category }}">
                                        @foreach ($items as $p)
                                            <option value="{{ $p->id }}">{{ $p->name }}{{ $p->unit_size ? ' ('.$p->unit_size.')' : '' }}, stock {{ number_format($p->stock_on_hand) }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label :for="'line-qty-' + i" class="mb-1.5 block text-label text-ink">Quantity</label>
                            <input :id="'line-qty-' + i" :name="'lines[' + i + '][quantity]'" type="number" min="1" step="1" inputmode="numeric" x-model="line.quantity"
                                :aria-invalid="bad(i, 'quantity') ? 'true' : null" :aria-describedby="bad(i, 'quantity') ? 'line-errors' : null"
                                :class="bad(i, 'quantity') ? 'border-danger' : 'border-line'"
                                class="num h-11 w-full rounded-md border bg-white px-3 text-ink focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold">
                            <p class="mt-1 text-xs text-muted" x-show="unitOf(line)" x-text="unitOf(line)"></p>
                        </div>
                        <div>
                            <label :for="'line-cost-' + i" class="mb-1.5 block text-label text-ink">Unit cost (₱)</label>
                            <input :id="'line-cost-' + i" :name="'lines[' + i + '][unit_cost]'" type="number" min="0" step="0.01" inputmode="decimal" x-model="line.unit_cost"
                                :aria-invalid="bad(i, 'unit_cost') ? 'true' : null" :aria-describedby="bad(i, 'unit_cost') ? 'line-errors' : null"
                                :class="bad(i, 'unit_cost') ? 'border-danger' : 'border-line'"
                                class="num h-11 w-full rounded-md border bg-white px-3 text-ink focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold">
                        </div>
                        <div class="flex items-center justify-between sm:block sm:text-right">
                            <span class="text-label text-muted sm:mb-1.5 sm:block">Line total</span>
                            <span class="num block font-medium text-ink sm:flex sm:h-11 sm:items-center sm:justify-end" x-text="peso(lineTotal(line))"></span>
                        </div>
                        <div class="flex justify-end">
                            <button type="button" x-show="lines.length > 1" @click="remove(i)" :aria-label="'Remove line ' + (i + 1)"
                                class="flex size-11 items-center justify-center rounded-md text-muted hover:bg-danger-soft hover:text-danger focus:outline-none focus:ring-2 focus:ring-gold">
                                <x-heroicon-o-trash class="size-5" aria-hidden="true" />
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-4">
                <x-button variant="secondary" @click="add()">
                    <x-heroicon-o-plus class="size-4" aria-hidden="true" /> Add line
                </x-button>
                <p class="text-ink">
                    <span class="text-label text-muted">Delivery total</span>
                    <span class="num ml-2 font-display text-2xl font-semibold" x-text="peso(grandTotal())"></span>
                </p>
            </div>
        </x-card>

        <div class="flex items-center justify-end gap-2">
            <x-button :href="route('deliveries.index')" variant="ghost">Cancel</x-button>
            <x-button type="submit" size="lg">Save delivery</x-button>
        </div>
    </form>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('deliveryForm', (initial, catalog, errorKeys) => ({
                seq: 0,
                errorKeys,
                lines: [],
                catalog,
                init() {
                    this.lines = initial.map((l) => ({ ...l, key: ++this.seq }));
                },
                add() {
                    this.errorKeys = [];
                    this.lines.push({ key: ++this.seq, product_id: '', quantity: '', unit_cost: '' });
                },
                remove(i) {
                    this.errorKeys = [];
                    if (this.lines.length > 1) this.lines.splice(i, 1);
                },
                pick(line) {
                    const p = this.catalog[line.product_id];
                    line.unit_cost = p ? Number(p.cost).toFixed(2) : '';
                },
                // Server errors refer to line positions as submitted; marks clear once lines are added or removed.
                bad(i, field) {
                    return this.errorKeys.includes('lines.' + i + '.' + field);
                },
                unitOf(line) {
                    const p = this.catalog[line.product_id];
                    return p ? 'in ' + p.unit + 's' : '';
                },
                lineTotal(line) {
                    return (parseInt(line.quantity) || 0) * (parseFloat(line.unit_cost) || 0);
                },
                grandTotal() {
                    return this.lines.reduce((sum, l) => sum + this.lineTotal(l), 0);
                },
                peso(n) {
                    return '₱' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                },
            }));
        });
    </script>
</x-layouts.app>
