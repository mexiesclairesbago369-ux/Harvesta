@php
    $user = auth()->user();
    $initials = collect(preg_split('/\s+/', trim((string) $user?->name)))
        ->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
@endphp

<header data-print-hide class="sticky top-0 z-20 flex h-14 items-center justify-between border-b border-line bg-white px-4 sm:px-6 lg:px-10">
    <div class="flex items-center gap-2 lg:hidden">
        <button type="button" @click="open = true" aria-label="Open menu" aria-controls="sidebar" :aria-expanded="open.toString()"
            class="-ml-2 inline-flex size-10 items-center justify-center rounded-md text-forest hover:bg-forest-soft">
            <x-heroicon-o-bars-3 class="size-6" aria-hidden="true" />
        </button>
        <span class="font-display text-xl font-bold text-forest">{{ config('app.name') }}</span>
    </div>

    <p class="num hidden text-sm text-muted lg:block">{{ now()->format('D, j M Y') }}</p>

    <div class="flex items-center gap-3">
        <span class="hidden text-sm font-medium text-ink lg:inline">{{ $user?->name }}</span>
        <span class="inline-flex size-9 items-center justify-center rounded-full bg-forest-soft text-sm font-semibold text-forest lg:hidden" aria-hidden="true">{{ $initials }}</span>
    </div>
</header>
