@php $editing = $supplier->exists; @endphp
<form method="POST" action="{{ $editing ? route('suppliers.update', $supplier) : route('suppliers.store') }}">
    @csrf
    @if ($editing) @method('PUT') @endif

    <x-card>
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <x-field label="Supplier name" name="name" :value="$supplier->name" required />
            </div>
            <x-field label="Contact person" name="contact_person" :value="$supplier->contact_person" />
            <x-field label="Phone" name="phone" type="tel" :value="$supplier->phone" hint="Like 0917 123 4567." />
            <x-field label="Email" name="email" type="email" :value="$supplier->email" />
            <x-field label="Address" name="address" :value="$supplier->address" />
            <div class="sm:col-span-2">
                <x-field label="Notes" name="notes">
                    <x-textarea name="notes" :value="$supplier->notes" />
                </x-field>
            </div>
        </div>

        <div class="mt-6 flex justify-end gap-2 border-t border-line pt-5">
            <x-button :href="$editing ? route('suppliers.show', $supplier) : route('suppliers.index')" variant="ghost">Cancel</x-button>
            <x-button type="submit">{{ $editing ? 'Save supplier' : 'Add supplier' }}</x-button>
        </div>
    </x-card>
</form>
