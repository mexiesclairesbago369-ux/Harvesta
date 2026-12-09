@props(['title' => null, 'padding' => true, 'actions' => null])
<section {{ $attributes->merge(['class' => 'rounded-lg border border-line bg-white shadow-card']) }}>
    @if ($title || $actions)
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
            @if ($title)
                <h2 class="font-display text-lg font-semibold text-ink">{{ $title }}</h2>
            @endif
            @if ($actions)
                <div class="flex items-center gap-2">{{ $actions }}</div>
            @endif
        </header>
    @endif
    <div @class(['p-5' => $padding])>{{ $slot }}</div>
</section>
