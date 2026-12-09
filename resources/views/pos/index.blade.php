@php
    $oldLines = collect(old('lines', []))
        ->map(fn ($l) => ['id' => (int) ($l['product_id'] ?? 0), 'qty' => (int) ($l['quantity'] ?? 0)])
        ->filter(fn ($l) => $l['id'] > 0 && $l['qty'] > 0)
        ->values()->all();
    $initial = [
        'lines' => $oldLines,
        'discount' => (string) old('discount', ''),
        'type' => in_array(old('payment_type'), ['cash', 'gcash', 'utang'], true) ? old('payment_type') : 'cash',
        'tendered' => (string) old('amount_tendered', ''),
        'reference' => (string) old('gcash_reference', ''),
        'customers' => $customers,
        'customerId' => (int) old('customer_id', 0),
        'creditDays' => $creditDays,
        'dueOn' => now()->addDays($creditDays)->format('M j, Y'),
    ];
    $serverErrors = collect($errors->all())->unique()->values();
@endphp
<x-layouts.app title="Point of sale">
    <div x-data="posScreen(@js($catalog), @js($initial))" @keydown.window="shortcut($event)" class="pb-28 lg:pb-0">
        <x-page-header title="Point of sale" description="Search or tap a product to add it. Press / to jump to the search box." class="!mb-4" />

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_24rem] lg:items-start">
            {{-- Products --}}
            <section aria-label="Products" class="min-w-0 space-y-4">
                <div class="rounded-lg border border-line bg-white p-4 shadow-card">
                    <label for="pos-search" class="sr-only">Search products by name, SKU or brand</label>
                    <div class="relative">
                        <x-heroicon-o-magnifying-glass class="pointer-events-none absolute left-3.5 top-1/2 size-5 -translate-y-1/2 text-muted" aria-hidden="true" />
                        <input id="pos-search" x-ref="search" x-model="q" type="search" autofocus autocomplete="off"
                            placeholder="Search by name, SKU or brand"
                            @keydown.enter.prevent="addFirst()" @keydown.escape="q = ''"
                            class="h-12 w-full rounded-md border border-line bg-white pl-11 pr-3 text-base text-ink placeholder:text-muted/70 focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold">
                    </div>

                    <div role="group" aria-label="Filter by category" class="-mx-1 mt-3 flex gap-2 overflow-x-auto px-1 pb-1">
                        <button type="button" @click="cat = null" :aria-pressed="cat === null ? 'true' : 'false'"
                            :class="cat === null ? 'bg-forest text-ivory' : 'bg-forest-soft text-forest hover:bg-forest-soft/70'"
                            class="h-11 shrink-0 rounded-full px-4 text-sm font-medium motion-safe:transition-colors motion-safe:duration-150">All</button>
                        @foreach ($categories as $category)
                            <button type="button" @click="cat = {{ $category->id }}" :aria-pressed="cat === {{ $category->id }} ? 'true' : 'false'"
                                :class="cat === {{ $category->id }} ? 'bg-forest text-ivory' : 'bg-forest-soft text-forest hover:bg-forest-soft/70'"
                                class="h-11 shrink-0 rounded-full px-4 text-sm font-medium motion-safe:transition-colors motion-safe:duration-150">{{ $category->name }}</button>
                        @endforeach
                    </div>

                    <p role="status" aria-live="polite" class="text-sm text-gold-ink" :class="message && 'mt-2'" x-text="message"></p>
                </div>

                @if (count($catalog) === 0)
                    <x-card>
                        <x-empty-state icon="heroicon-o-cube" title="No products to sell yet">
                            Products appear here once an admin adds them to the catalog.
                        </x-empty-state>
                    </x-card>
                @else
                    <div x-show="results.length === 0" x-cloak class="rounded-lg border border-line bg-white shadow-card">
                        <x-empty-state icon="heroicon-o-magnifying-glass" title="No products match">
                            Try a different name or SKU, or choose another category.
                        </x-empty-state>
                    </div>

                    <ul class="grid grid-cols-1 gap-3 min-[480px]:grid-cols-2 xl:grid-cols-3">
                        <template x-for="p in results" :key="p.id">
                            <li>
                                <button type="button" @click="add(p)" :disabled="p.stock <= 0"
                                    :aria-label="p.name + ', ' + peso(p.price) + ', ' + (p.stock <= 0 ? 'out of stock' : stockText(p))"
                                    class="group flex min-h-[88px] w-full flex-col justify-between gap-2 rounded-lg border border-line bg-white p-3.5 text-left shadow-card motion-safe:transition-colors motion-safe:duration-150 enabled:hover:border-gold enabled:hover:bg-gold-soft/40 enabled:active:bg-gold-soft disabled:cursor-not-allowed disabled:bg-ivory disabled:text-muted">
                                    <span class="flex items-start justify-between gap-2">
                                        <span class="min-w-0">
                                            <span class="block font-medium leading-snug text-ink group-disabled:text-muted" x-text="p.name"></span>
                                            <span class="mt-0.5 block text-sm text-muted" x-text="[p.unit_size, p.brand].filter(Boolean).join(', ') || p.unit"></span>
                                        </span>
                                        <span class="num shrink-0 font-display text-lg font-semibold text-forest group-disabled:text-muted" x-text="peso(p.price)"></span>
                                    </span>
                                    <span class="flex items-center justify-between gap-2 text-sm">
                                        <span x-show="p.stock > 0" :class="p.stock <= 5 ? 'text-warn' : 'text-muted'" class="num" x-text="stockText(p)"></span>
                                        <x-status-badge tone="danger" x-show="p.stock <= 0">Out of stock</x-status-badge>
                                        <span x-show="inCart(p.id) > 0" class="num rounded-full bg-forest-soft px-2 py-0.5 text-xs font-medium text-forest" x-text="inCart(p.id) + ' in cart'"></span>
                                    </span>
                                </button>
                            </li>
                        </template>
                    </ul>
                @endif
            </section>

            {{-- Cart and payment --}}
            <aside id="cart" aria-label="Current sale" tabindex="-1" class="scroll-mt-4 lg:sticky lg:top-4">
                <form method="POST" action="{{ route('sales.store') }}" novalidate @submit="onSubmit($event)"
                    class="rounded-lg border border-line bg-white shadow-card">
                    @csrf

                    @if ($serverErrors->isNotEmpty())
                        <div role="alert" class="m-4 rounded-md border border-danger/30 bg-danger-soft px-4 py-3 text-sm text-danger">
                            <p class="font-semibold">This sale was not completed.</p>
                            <ul class="mt-1 list-inside list-disc space-y-0.5">
                                @foreach ($serverErrors as $message)
                                    <li>{{ $message }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-4">
                        <h2 class="font-display text-lg font-semibold text-ink">Current sale</h2>
                        <div x-show="lines.length > 0" x-cloak class="flex items-center gap-1">
                            <button type="button" x-show="!confirmClear" @click="confirmClear = true"
                                class="h-9 rounded-md px-3 text-sm font-medium text-forest hover:bg-forest-soft">Clear cart</button>
                            <template x-if="confirmClear">
                                <span class="flex items-center gap-1" role="group" aria-label="Confirm clearing the cart">
                                    <span class="text-sm text-muted">Remove all items?</span>
                                    <button type="button" @click="clear()" class="h-9 rounded-md bg-danger px-3 text-sm font-medium text-white">Clear</button>
                                    <button type="button" @click="confirmClear = false" class="h-9 rounded-md px-3 text-sm font-medium text-forest hover:bg-forest-soft">Keep</button>
                                </span>
                            </template>
                        </div>
                    </header>

                    {{-- Lines --}}
                    <div class="max-h-[40vh] overflow-y-auto lg:max-h-[34vh]">
                        <p x-show="lines.length === 0" class="px-5 py-8 text-center text-muted">No items yet. Tap a product to add it.</p>
                        <ul class="divide-y divide-line">
                            <template x-for="(line, i) in lines" :key="line.id">
                                <li class="px-5 py-3">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="font-medium leading-snug text-ink" x-text="product(line.id).name"></p>
                                            <p class="num text-sm text-muted" x-text="peso(product(line.id).price) + ' per ' + product(line.id).unit"></p>
                                        </div>
                                        <button type="button" @click="remove(line.id)" :aria-label="'Remove ' + product(line.id).name"
                                            class="-mr-2 -mt-1 flex size-11 shrink-0 items-center justify-center rounded-md text-muted hover:bg-danger-soft hover:text-danger">
                                            <x-heroicon-o-trash class="size-5" aria-hidden="true" />
                                        </button>
                                    </div>
                                    <div class="mt-1 flex items-center justify-between gap-3">
                                        <div class="flex items-center">
                                            <button type="button" @click="step(line, -1)" :aria-label="'Decrease quantity of ' + product(line.id).name"
                                                class="flex size-11 items-center justify-center rounded-l-md border border-line bg-white text-ink hover:bg-forest-soft">
                                                <x-heroicon-o-minus class="size-5" aria-hidden="true" />
                                            </button>
                                            <input type="number" min="1" step="1" inputmode="numeric" :value="line.qty" :max="product(line.id).stock"
                                                @change="setQty(line, $event.target.value); $event.target.value = line.qty"
                                                :aria-label="'Quantity of ' + product(line.id).name"
                                                class="num h-11 w-16 border-y border-line bg-white text-center text-base text-ink [appearance:textfield] focus:z-10 focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
                                            <button type="button" @click="step(line, 1)" :disabled="line.qty >= product(line.id).stock" :aria-label="'Increase quantity of ' + product(line.id).name"
                                                class="flex size-11 items-center justify-center rounded-r-md border border-line bg-white text-ink hover:bg-forest-soft disabled:cursor-not-allowed disabled:opacity-40">
                                                <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                                            </button>
                                        </div>
                                        <p class="num text-base font-semibold text-ink" x-text="peso(line.qty * product(line.id).price)"></p>
                                    </div>
                                    <input type="hidden" :name="'lines[' + i + '][product_id]'" :value="line.id">
                                    <input type="hidden" :name="'lines[' + i + '][quantity]'" :value="line.qty">
                                </li>
                            </template>
                        </ul>
                    </div>

                    {{-- Totals --}}
                    <div class="space-y-3 border-t border-line px-5 py-4">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-muted">Subtotal</span>
                            <span class="num text-ink" x-text="peso(subtotal / 100)"></span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <label for="pos-discount" class="text-sm text-muted">Discount (₱)</label>
                            <input id="pos-discount" name="discount" type="number" min="0" step="0.01" inputmode="decimal" x-model="discount" placeholder="0.00"
                                :aria-invalid="discountTooHigh ? 'true' : null"
                                :class="discountTooHigh ? 'border-danger' : 'border-line'"
                                class="num h-11 w-32 rounded-md border bg-white px-3 text-right text-ink focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold">
                        </div>
                        <p x-show="discountTooHigh" x-cloak class="text-right text-sm text-danger">The discount can't be more than the subtotal.</p>

                        <div class="border-t border-line pt-3">
                            <p class="text-label text-muted">Total</p>
                            <p class="text-pos-total num font-display text-forest" x-text="peso(total / 100)" aria-live="polite">₱0.00</p>
                            <div class="mt-2 h-0.5 w-12 bg-gold" aria-hidden="true"></div>
                        </div>
                    </div>

                    {{-- Payment --}}
                    <div class="space-y-4 border-t border-line px-5 py-4">
                        <div>
                            <p id="pay-label" class="mb-1.5 text-label text-ink">Payment</p>
                            <div role="radiogroup" aria-labelledby="pay-label" class="grid grid-cols-3 gap-1 rounded-lg bg-forest-soft p-1"
                                @keydown.arrow-right.prevent="cycle(1)" @keydown.arrow-left.prevent="cycle(-1)">
                                <button type="button" role="radio" :aria-checked="type === 'cash' ? 'true' : 'false'" :tabindex="type === 'cash' ? 0 : -1" @click="type = 'cash'"
                                    :class="type === 'cash' ? 'bg-forest text-ivory shadow-card' : 'text-forest hover:bg-white/60'"
                                    class="h-11 rounded-md text-sm font-semibold motion-safe:transition-colors motion-safe:duration-150">Cash</button>
                                <button type="button" role="radio" :aria-checked="type === 'gcash' ? 'true' : 'false'" :tabindex="type === 'gcash' ? 0 : -1" @click="type = 'gcash'"
                                    :class="type === 'gcash' ? 'bg-forest text-ivory shadow-card' : 'text-forest hover:bg-white/60'"
                                    class="h-11 rounded-md text-sm font-semibold motion-safe:transition-colors motion-safe:duration-150">GCash</button>
                                <button type="button" role="radio" :aria-checked="type === 'utang' ? 'true' : 'false'" :tabindex="type === 'utang' ? 0 : -1" @click="type = 'utang'"
                                    :class="type === 'utang' ? 'bg-forest text-ivory shadow-card' : 'text-forest hover:bg-white/60'"
                                    class="h-11 rounded-md text-sm font-semibold motion-safe:transition-colors motion-safe:duration-150">Utang</button>
                            </div>
                            <input type="hidden" name="payment_type" :value="type">
                        </div>

                        <div x-show="type === 'cash'" class="space-y-3">
                            <div>
                                <label for="pos-tendered" class="mb-1.5 block text-label text-ink">Amount tendered (₱)</label>
                                <input id="pos-tendered" name="amount_tendered" type="number" min="0" step="0.01" inputmode="decimal" x-model="tendered" :disabled="type !== 'cash'"
                                    class="num h-12 w-full rounded-md border border-line bg-white px-3 text-lg text-ink focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold">
                                <div class="mt-2 flex flex-wrap gap-2">
                                    <button type="button" @click="tender(total)" :disabled="total <= 0" class="h-11 rounded-md border border-line bg-white px-4 text-sm font-medium text-forest hover:bg-forest-soft disabled:opacity-50">Exact</button>
                                    <button type="button" @click="tender(50000)" class="num h-11 rounded-md border border-line bg-white px-4 text-sm font-medium text-forest hover:bg-forest-soft">₱500</button>
                                    <button type="button" @click="tender(100000)" class="num h-11 rounded-md border border-line bg-white px-4 text-sm font-medium text-forest hover:bg-forest-soft">₱1,000</button>
                                </div>
                            </div>
                            <div class="rounded-md bg-ivory px-4 py-3" aria-live="polite">
                                <template x-if="total > 0 && tenderedCents !== null && tenderedCents < total">
                                    <p class="num text-lg font-semibold text-danger" x-text="peso((total - tenderedCents) / 100) + ' short'"></p>
                                </template>
                                <template x-if="!(total > 0 && tenderedCents !== null && tenderedCents < total)">
                                    <div>
                                        <p class="text-label text-muted">Change due</p>
                                        <p class="num font-display text-3xl font-semibold text-ink" x-text="peso(change / 100)"></p>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div x-show="type === 'gcash'" x-cloak>
                            <label for="pos-reference" class="mb-1.5 block text-label text-ink">GCash reference number</label>
                            <input id="pos-reference" name="gcash_reference" type="text" maxlength="50" autocomplete="off" x-model="reference" :disabled="type !== 'gcash'"
                                class="num h-12 w-full rounded-md border border-line bg-white px-3 text-lg text-ink focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold">
                        </div>

                        <div x-show="type === 'utang'" x-cloak class="space-y-3">
                            <input type="hidden" name="customer_id" :value="type === 'utang' && customer ? customer.id : ''">

                            <div x-show="!customer">
                                <label for="pos-customer" class="mb-1.5 block text-label text-ink">Customer</label>
                                <input id="pos-customer" type="search" x-model="custQ" autocomplete="off" placeholder="Search name, barangay or phone"
                                    @keydown.enter.prevent="if (customerResults.length) pick(customerResults[0])"
                                    class="h-12 w-full rounded-md border border-line bg-white px-3 text-base text-ink placeholder:text-muted/70 focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold">
                                <ul class="mt-2 max-h-56 divide-y divide-line overflow-y-auto rounded-md border border-line">
                                    <template x-for="c in customerResults" :key="c.id">
                                        <li>
                                            <button type="button" @click="pick(c)" class="flex min-h-11 w-full items-center justify-between gap-3 px-3 py-2 text-left hover:bg-forest-soft">
                                                <span class="min-w-0">
                                                    <span class="block truncate font-medium text-ink" x-text="c.name"></span>
                                                    <span class="block truncate text-sm text-muted" x-text="[c.address, c.phone].filter(Boolean).join(', ') || 'No contact details'"></span>
                                                </span>
                                                <span class="num shrink-0 text-sm text-muted" x-text="c.balance > 0 ? peso(c.balance) + ' owed' : 'No utang'"></span>
                                            </button>
                                        </li>
                                    </template>
                                    <li x-show="customerResults.length === 0" class="px-3 py-3 text-sm text-muted">No registered customer matches.</li>
                                </ul>
                                <a href="{{ route('customers.create') }}" target="_blank" rel="noopener" class="mt-2 inline-flex min-h-11 items-center text-sm font-medium text-forest underline">Add customer (opens in a new tab)</a>
                            </div>

                            <div x-show="customer" class="rounded-md border border-line bg-ivory px-4 py-3" aria-live="polite">
                                <template x-if="customer">
                                    <div>
                                        <div class="flex items-start justify-between gap-3">
                                            <p class="font-medium text-ink" x-text="customer.name"></p>
                                            <button type="button" @click="customerId = 0; custQ = ''" class="h-9 shrink-0 rounded-md px-3 text-sm font-medium text-forest hover:bg-forest-soft">Change</button>
                                        </div>
                                        <p x-show="customer.overdue" class="mt-1"><span class="inline-flex items-center gap-1.5 rounded-full bg-warn-soft px-2.5 py-0.5 text-xs font-medium text-warn"><span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>Overdue</span></p>
                                        <dl class="mt-2 space-y-1 text-sm">
                                            <div class="flex justify-between"><dt class="text-muted">Utang balance</dt><dd class="num text-ink" x-text="peso(customer.balance)"></dd></div>
                                            <div class="flex justify-between"><dt class="text-muted">Remaining limit</dt><dd class="num font-semibold text-ink" x-text="peso(customer.remaining)"></dd></div>
                                        </dl>
                                        <p x-show="overLimitCents > 0" class="num mt-2 text-base font-semibold text-danger" x-text="'Over the limit by ' + peso(overLimitCents / 100)"></p>
                                        <p class="mt-2 text-sm text-muted" x-text="'Due on ' + initial.dueOn + ' (' + initial.creditDays + ' days)'"></p>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div>
                            <x-button type="submit" size="lg" class="w-full" x-bind:disabled="!!blocker || submitting" aria-describedby="pos-blocker">
                                <x-heroicon-o-check-circle class="size-5" aria-hidden="true" /> Complete sale
                            </x-button>
                            <p id="pos-blocker" class="mt-2 min-h-5 text-center text-sm text-muted" x-text="blocker"></p>
                        </div>
                    </div>
                </form>
            </aside>
        </div>

        {{-- Phones and tablets: total stays in reach while browsing products. --}}
        <div class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-white px-4 py-3 shadow-[0_-2px_8px_rgb(23_63_53/0.08)] lg:hidden">
            <div class="mx-auto flex max-w-3xl items-center justify-between gap-4">
                <div>
                    <p class="num text-sm text-muted" x-text="itemCount + (itemCount === 1 ? ' item' : ' items')"></p>
                    <p class="num font-display text-2xl font-bold leading-none text-forest" x-text="peso(total / 100)"></p>
                </div>
                <x-button href="#cart" size="lg" @click.prevent="$nextTick(() => { document.getElementById('cart').scrollIntoView({ behavior: reduceMotion() ? 'auto' : 'smooth' }); document.getElementById('cart').focus({ preventScroll: true }); })">Review sale</x-button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('posScreen', (catalog, initial) => ({
                catalog,
                byId: Object.fromEntries(catalog.map((p) => [p.id, p])),
                q: '',
                cat: null,
                lines: [],
                discount: initial.discount,
                initial,
                type: initial.type,
                custQ: '',
                customerId: initial.customerId,
                tendered: initial.tendered,
                reference: initial.reference,
                message: '',
                messageTimer: null,
                confirmClear: false,
                submitting: false,

                init() {
                    // Restore the cart after a server error, clamped to what is in stock now.
                    this.lines = initial.lines
                        .filter((l) => this.byId[l.id] && this.byId[l.id].stock > 0)
                        .map((l) => ({ id: l.id, qty: Math.min(l.qty, this.byId[l.id].stock) }));
                    this.$nextTick(() => this.$refs.search && this.$refs.search.focus());
                },

                get results() {
                    const term = this.q.trim().toLowerCase();
                    return this.catalog.filter((p) =>
                        (this.cat === null || p.category_id === this.cat) &&
                        (term === '' || [p.name, p.sku, p.brand].some((v) => v && v.toLowerCase().includes(term))));
                },
                get subtotal() {
                    return this.lines.reduce((s, l) => s + Math.round(l.qty * this.byId[l.id].price * 100), 0);
                },
                get discountCents() {
                    const d = parseFloat(this.discount);
                    return Number.isFinite(d) && d > 0 ? Math.round(d * 100) : 0;
                },
                get discountTooHigh() {
                    return this.discountCents > this.subtotal;
                },
                get total() {
                    return Math.max(this.subtotal - this.discountCents, 0);
                },
                get itemCount() {
                    return this.lines.reduce((s, l) => s + l.qty, 0);
                },
                get customer() {
                    return this.customerId ? initial.customers.find((c) => c.id === this.customerId) || null : null;
                },
                get customerResults() {
                    const term = this.custQ.trim().toLowerCase();
                    return initial.customers
                        .filter((c) => term === '' || [c.name, c.address, c.phone].some((v) => v && v.toLowerCase().includes(term)))
                        .slice(0, 8);
                },
                get overLimitCents() {
                    if (!this.customer) return 0;
                    return Math.max(this.total - Math.round(this.customer.remaining * 100), 0);
                },
                get tenderedCents() {
                    const t = parseFloat(this.tendered);
                    return Number.isFinite(t) && this.tendered !== '' ? Math.round(t * 100) : null;
                },
                get change() {
                    return this.tenderedCents === null ? 0 : Math.max(this.tenderedCents - this.total, 0);
                },
                // Why "Complete sale" is disabled, in words. Empty when the sale can go through.
                get blocker() {
                    if (this.lines.length === 0) return 'Add a product to start a sale.';
                    if (this.discountTooHigh) return "The discount can't be more than the subtotal.";
                    if (this.type === 'cash') {
                        if (this.tenderedCents === null) return 'Enter the amount tendered.';
                        if (this.tenderedCents < this.total) return this.peso((this.total - this.tenderedCents) / 100) + ' short.';
                    }
                    if (this.type === 'gcash' && this.reference.trim() === '') return 'Enter the GCash reference number.';
                    if (this.type === 'utang') {
                        if (!this.customer) return 'Choose the customer for this utang sale.';
                        if (this.overLimitCents > 0) return 'Over the limit by ' + this.peso(this.overLimitCents / 100) + '.';
                    }
                    return '';
                },

                cycle(by) {
                    const types = ['cash', 'gcash', 'utang'];
                    this.type = types[(types.indexOf(this.type) + by + types.length) % types.length];
                },
                pick(c) { this.customerId = c.id; },
                product(id) { return this.byId[id]; },
                inCart(id) { const l = this.lines.find((x) => x.id === id); return l ? l.qty : 0; },
                stockText(p) { return p.stock + ' ' + p.unit + (p.stock === 1 ? '' : 's') + ' left'; },
                reduceMotion() { return window.matchMedia('(prefers-reduced-motion: reduce)').matches; },
                peso(n) { return '₱' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },

                say(text) {
                    this.message = text;
                    clearTimeout(this.messageTimer);
                    this.messageTimer = setTimeout(() => { this.message = ''; }, 3500);
                },
                add(p) {
                    if (p.stock <= 0) return;
                    const line = this.lines.find((l) => l.id === p.id);
                    if (!line) {
                        this.lines.push({ id: p.id, qty: 1 });
                        this.say(p.name + ' added.');
                    } else if (line.qty >= p.stock) {
                        this.say('Only ' + p.stock + ' left of ' + p.name + '.');
                    } else {
                        line.qty++;
                        this.say(p.name + ': ' + line.qty + ' in cart.');
                    }
                },
                addFirst() {
                    const first = this.results.find((p) => p.stock > 0);
                    if (first) {
                        this.add(first);
                        this.q = '';
                    }
                },
                step(line, by) {
                    this.setQty(line, line.qty + by);
                },
                setQty(line, value) {
                    const stock = this.byId[line.id].stock;
                    let n = parseInt(value, 10);
                    if (!Number.isFinite(n)) n = line.qty;
                    if (n > stock) {
                        n = stock;
                        this.say('Only ' + stock + ' left of ' + this.byId[line.id].name + '.');
                    }
                    if (n < 1) {
                        this.remove(line.id);
                        return;
                    }
                    line.qty = n;
                },
                remove(id) {
                    this.lines = this.lines.filter((l) => l.id !== id);
                },
                clear() {
                    this.lines = [];
                    this.discount = '';
                    this.tendered = '';
                    this.reference = '';
                    this.confirmClear = false;
                    this.$refs.search.focus();
                },
                tender(cents) {
                    this.tendered = (cents / 100).toFixed(2);
                },
                onSubmit(event) {
                    if (this.blocker || this.submitting) {
                        event.preventDefault();
                        return;
                    }
                    this.submitting = true;
                },
                shortcut(e) {
                    const tag = (e.target.tagName || '').toLowerCase();
                    const typing = ['input', 'textarea', 'select'].includes(tag) || e.target.isContentEditable;
                    if (e.key === '/' && !typing && !e.ctrlKey && !e.metaKey && !e.altKey) {
                        e.preventDefault();
                        this.$refs.search.focus();
                        this.$refs.search.select();
                    }
                },
            }));
        });
    </script>
</x-layouts.app>
