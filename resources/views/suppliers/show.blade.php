<x-layouts.app :title="$supplier->name">
    <x-page-header :title="$supplier->name" :description="$supplier->contact_person ? 'Contact person: '.$supplier->contact_person : null">
        <x-slot:actions>
            <x-button :href="route('suppliers.edit', $supplier)" variant="secondary">Edit</x-button>
            <x-confirm-dialog variant="danger" trigger-label="Delete" confirm-label="Delete supplier"
                title="Delete this supplier?"
                message="{{ $supplier->name }} will be removed. Suppliers with deliveries on record can't be deleted."
                :action="route('suppliers.destroy', $supplier)" method="DELETE" />
        </x-slot:actions>
    </x-page-header>

    <x-card title="Details">
        <dl class="grid gap-5 sm:grid-cols-2">
            <div><dt class="text-label text-muted">Contact person</dt><dd class="mt-1 text-ink">{{ $supplier->contact_person ?: '—' }}</dd></div>
            <div><dt class="text-label text-muted">Phone</dt><dd class="mt-1 text-ink num">{{ $supplier->phone ?: '—' }}</dd></div>
            <div><dt class="text-label text-muted">Email</dt><dd class="mt-1 text-ink">{{ $supplier->email ?: '—' }}</dd></div>
            <div><dt class="text-label text-muted">Address</dt><dd class="mt-1 text-ink">{{ $supplier->address ?: '—' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-label text-muted">Notes</dt><dd class="mt-1 whitespace-pre-line text-ink">{{ $supplier->notes ?: '—' }}</dd></div>
        </dl>
    </x-card>
</x-layouts.app>
