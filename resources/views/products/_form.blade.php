@php
    $method = $method ?? 'POST';
    $submitLabel = $submitLabel ?? 'Save product';
@endphp
<form method="POST" action="{{ $action }}" novalidate>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-card>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field label="SKU" name="sku" :value="$product->sku" :required="true" hint="Stored in capital letters, for example URE-50." maxlength="30" />
            <x-field label="Product name" name="name" :value="$product->name" :required="true" />

            <x-field label="Category" name="category_id" :required="true">
                <x-select name="category_id" :options="$categories" :selected="$product->category_id" placeholder="Choose a category" required />
            </x-field>
            <x-field label="Brand" name="brand" :value="$product->brand" />

            <x-field label="Sold per" name="unit" :required="true">
                <x-select name="unit" :options="$units" :selected="$product->unit" required />
            </x-field>
            <x-field label="Unit size" name="unit_size" :value="$product->unit_size" hint="For example 50 kg or 1 L." maxlength="30" />

            <x-field label="Cost price (₱)" name="cost_price" type="number" :value="$product->cost_price" :required="true" step="0.01" min="0" inputmode="decimal" />
            <x-field label="Selling price (₱)" name="selling_price" type="number" :value="$product->selling_price" :required="true" step="0.01" min="0" inputmode="decimal" />

            <x-field label="Reorder level" name="reorder_level" type="number" :value="$product->reorder_level" :required="true" min="0" step="1" hint="The product shows as low stock at or below this number." />

            <div class="sm:col-span-2">
                <x-field label="Notes" name="notes">
                    <x-textarea name="notes" :value="$product->notes" />
                </x-field>
            </div>
        </div>
    </x-card>

    <div class="mt-6 flex items-center justify-end gap-2">
        <x-button variant="ghost" :href="$product->exists ? route('products.show', $product) : route('products.index')">Cancel</x-button>
        <x-button type="submit">{{ $submitLabel }}</x-button>
    </div>
</form>
