@php
    $user = auth()->user();
    $items = [
        ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'heroicon-o-chart-bar-square', 'admin' => true],
        ['route' => 'reports.index', 'match' => 'reports.*', 'label' => 'Reports', 'icon' => 'heroicon-o-document-chart-bar', 'admin' => true],
        ['route' => 'pos.index', 'match' => 'pos.*', 'label' => 'Point of sale', 'icon' => 'heroicon-o-shopping-cart', 'admin' => false],
        ['route' => 'sales.index', 'match' => 'sales.*', 'label' => 'Sales', 'icon' => 'heroicon-o-receipt-percent', 'admin' => false],
        ['route' => 'products.index', 'match' => 'products.*', 'label' => 'Products', 'icon' => 'heroicon-o-cube', 'admin' => false],
        ['route' => 'stock.low', 'match' => 'stock.low', 'label' => 'Low stock', 'icon' => 'heroicon-o-exclamation-triangle', 'admin' => false],
        ['route' => 'deliveries.index', 'match' => 'deliveries.*', 'label' => 'Deliveries', 'icon' => 'heroicon-o-inbox-arrow-down', 'admin' => true],
        ['route' => 'utang.index', 'match' => 'utang.*', 'label' => 'Utang', 'icon' => 'heroicon-o-banknotes', 'admin' => false],
        ['route' => 'customers.index', 'match' => 'customers.*', 'label' => 'Customers', 'icon' => 'heroicon-o-user-group', 'admin' => false],
        ['route' => 'suppliers.index', 'match' => 'suppliers.*', 'label' => 'Suppliers', 'icon' => 'heroicon-o-truck', 'admin' => true],
        ['route' => 'users.index', 'match' => 'users.*', 'label' => 'Users', 'icon' => 'heroicon-o-identification', 'admin' => true],
    ];
@endphp

<div class="flex h-16 shrink-0 items-center justify-between px-5">
    <span class="font-display text-2xl font-bold tracking-tight text-ivory">{{ config('app.name') }}</span>
    <button type="button" x-ref="closeButton" @click="open = false" aria-label="Close menu"
        class="-mr-2 inline-flex size-10 items-center justify-center rounded-md text-ivory hover:bg-forest-deep lg:hidden">
        <x-heroicon-o-x-mark class="size-6" aria-hidden="true" />
    </button>
</div>

<nav aria-label="Main" class="flex-1 overflow-y-auto px-3 py-4">
    <ul class="space-y-1">
        @foreach ($items as $item)
            @continue(($item['admin'] && ! $user?->isAdmin()) || ! Route::has($item['route']))
            @php $active = request()->routeIs($item['match']); @endphp
            <li>
                <a href="{{ route($item['route']) }}"
                    @if ($active) aria-current="page" @endif
                    @class([
                        'relative flex h-11 items-center gap-3 rounded-md px-3 text-[15px] font-medium text-ivory motion-safe:transition-colors motion-safe:duration-150 hover:bg-forest-deep',
                        'bg-forest-deep' => $active,
                    ])>
                    @if ($active)
                        <span class="absolute inset-y-1.5 left-0 w-[3px] rounded-r bg-gold" aria-hidden="true"></span>
                    @endif
                    <x-dynamic-component :component="$item['icon']" class="size-5 shrink-0" aria-hidden="true" />
                    {{ $item['label'] }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>

<div class="shrink-0 border-t border-forest-deep p-4">
    <p class="truncate text-sm font-medium text-ivory">{{ $user?->name }}</p>
    <p class="text-label text-ivory/70">{{ $user?->role?->label() }}</p>
    @if (Route::has('logout'))
        <form method="POST" action="{{ route('logout') }}" class="mt-3">
            @csrf
            <button type="submit"
                class="flex h-10 w-full items-center gap-2 rounded-md px-3 text-sm font-medium text-ivory motion-safe:transition-colors motion-safe:duration-150 hover:bg-forest-deep">
                <x-heroicon-o-arrow-right-start-on-rectangle class="size-5" aria-hidden="true" />
                Sign out
            </button>
        </form>
    @endif
</div>
