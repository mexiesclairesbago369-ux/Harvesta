@php
    $unit = strtolower($product->unit->label());
    $direction = old('direction');
@endphp
<x-layouts.app title="Adjust stock">
    <x-page-header title="Adjust stock" description="Correct stock for damage, expiry, counts or returns. Every change is recorded in the stock card." />

    <form method="POST" action="{{ route('products.adjustments.store', $product) }}" novalidate class="max-w-2xl space-y-5">
        @csrf

        <x-card>
            <p class="text-label text-muted">Product</p>
            <p class="mt-1 font-display text-xl font-semibold text-ink">{{ $product->name }}</p>
            <p class="mt-3 text-label text-muted">Current stock</p>
            <p class="font-display text-4xl font-semibold text-ink num">{{ number_format($product->stock_on_hand) }}
                <span class="text-lg font-medium text-muted">{{ \Illuminate\Support\Str::plural($unit, $product->stock_on_hand) }}</span></p>
        </x-card>

        <x-card>
            <div class="space-y-5">
                <fieldset @error('direction') aria-describedby="direction-error" @enderror>
                    <legend class="mb-1.5 text-label text-ink">What are you doing?<span class="text-danger" aria-hidden="true"> *</span></legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach (['add' => ['Add to stock', 'heroicon-o-plus-circle'], 'remove' => ['Remove from stock', 'heroicon-o-minus-circle']] as $value => [$label, $icon])
                            <label class="relative flex min-h-14 cursor-pointer items-center gap-3 rounded-lg border border-line bg-white px-4 py-3 text-ink has-[:checked]:border-forest has-[:checked]:bg-forest-soft has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-gold motion-safe:transition-colors motion-safe:duration-150">
                                <input type="radio" name="direction" value="{{ $value }}" class="sr-only" @checked($direction === $value)>
                                <x-dynamic-component :component="$icon" class="size-6 text-forest" aria-hidden="true" />
                                <span class="font-medium">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('direction')<p id="direction-error" class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
                </fieldset>

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-field label="Quantity" name="quantity" type="number" required min="1" step="1" inputmode="numeric" :hint="'In '.\Illuminate\Support\Str::plural($unit, 2).'.'" />
                    <x-field label="Reason" name="reason" required>
                        <x-select name="reason" :options="$reasons" placeholder="Choose a reason" required />
                    </x-field>
                </div>

                <x-field label="Notes" name="notes" hint="Required when the reason is Other.">
                    <x-textarea name="notes" hint="Required when the reason is Other." rows="3" />
                </x-field>
            </div>
        </x-card>

        <div class="flex items-center justify-end gap-2">
            <x-button :href="route('products.show', $product)" variant="ghost">Cancel</x-button>
            <x-button type="submit" size="lg">Save adjustment</x-button>
        </div>
    </form>
</x-layouts.app>
