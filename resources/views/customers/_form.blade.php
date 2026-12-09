@php $editing = $customer->exists; @endphp
<form method="POST" action="{{ $editing ? route('customers.update', $customer) : route('customers.store') }}">
    @csrf
    @if ($editing) @method('PUT') @endif

    <x-card>
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <x-field label="Customer name" name="name" :value="$customer->name" required />
            </div>
            <x-field label="Phone" name="phone" type="tel" :value="$customer->phone" hint="Like 0917 123 4567." />
            <x-field label="Barangay / town" name="address" :value="$customer->address" hint="For example, Brgy. San Isidro, Cabanatuan City." />
            @can('updateCreditLimit', App\Models\Customer::class)
                <x-field label="Utang limit (₱)" name="credit_limit" type="number" step="0.01" min="0" inputmode="decimal"
                    :value="$editing ? $customer->credit_limit : config('harvesta.default_credit_limit')"
                    hint="The most this customer can owe at one time." />
            @endcan
            <div class="sm:col-span-2">
                <x-field label="Farm notes" name="farm_notes" hint="Crops, farm size and anything that helps you serve them.">
                    <x-textarea name="farm_notes" :value="$customer->farm_notes" hint />
                </x-field>
            </div>
            <div class="sm:col-span-2">
                <x-field label="Notes" name="notes">
                    <x-textarea name="notes" :value="$customer->notes" />
                </x-field>
            </div>
        </div>

        <div class="mt-6 flex justify-end gap-2 border-t border-line pt-5">
            <x-button :href="$editing ? route('customers.show', $customer) : route('customers.index')" variant="ghost">Cancel</x-button>
            <x-button type="submit">{{ $editing ? 'Save customer' : 'Add customer' }}</x-button>
        </div>
    </x-card>
</form>
