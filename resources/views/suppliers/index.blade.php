<x-layouts.app title="Suppliers">
    <x-page-header title="Suppliers" description="The companies you buy stock from.">
        <x-slot:actions>
            @can('create', App\Models\Supplier::class)
                <x-button :href="route('suppliers.create')">Add supplier</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($hasAny)
        <x-card class="mb-4">
            <form method="GET" action="{{ route('suppliers.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <label for="q" class="sr-only">Search suppliers</label>
                <input id="q" name="q" type="search" value="{{ $q }}" placeholder="Search name, contact person, phone or email"
                    class="h-11 w-full rounded-md border border-line bg-white px-3 text-ink placeholder:text-muted/70 focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold sm:max-w-md">
                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="secondary">Filter</x-button>
                    @if ($q !== '')
                        <x-button :href="route('suppliers.index')" variant="ghost">Clear</x-button>
                    @endif
                </div>
            </form>
        </x-card>

        <x-table>
            <x-slot:head>
                <th>Supplier</th>
                <th class="hidden md:table-cell">Contact person</th>
                <th class="hidden sm:table-cell">Phone</th>
                <th class="hidden lg:table-cell">Email</th>
            </x-slot:head>
            @forelse ($suppliers as $supplier)
                <tr>
                    <td><a href="{{ route('suppliers.show', $supplier) }}" class="font-medium text-forest hover:underline">{{ $supplier->name }}</a></td>
                    <td class="hidden md:table-cell">{{ $supplier->contact_person ?: '—' }}</td>
                    <td class="hidden sm:table-cell">{{ $supplier->phone ?: '—' }}</td>
                    <td class="hidden lg:table-cell">{{ $supplier->email ?: '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="!py-8 text-center text-muted">
                        No suppliers match your search. <a href="{{ route('suppliers.index') }}" class="text-forest underline">Clear filters</a>
                    </td>
                </tr>
            @endforelse
        </x-table>

        <div class="mt-4">{{ $suppliers->links() }}</div>
    @else
        <x-card>
            <x-empty-state icon="heroicon-o-truck" title="No suppliers yet">
                Add the companies you buy from so you can record their deliveries.
                <x-slot:action>
                    <x-button :href="route('suppliers.create')">Add supplier</x-button>
                </x-slot:action>
            </x-empty-state>
        </x-card>
    @endif
</x-layouts.app>
