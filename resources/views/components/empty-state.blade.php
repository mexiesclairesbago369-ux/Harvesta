@props(['icon' => 'heroicon-o-inbox', 'title', 'action' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center px-6 py-12 text-center']) }}>
    <span class="flex size-12 items-center justify-center rounded-full bg-forest-soft text-forest">
        <x-dynamic-component :component="$icon" class="size-6" aria-hidden="true" />
    </span>
    <h3 class="mt-4 font-display text-lg font-semibold text-ink">{{ $title }}</h3>
    @if ($slot->isNotEmpty())
        <p class="mt-1 max-w-prose text-muted">{{ $slot }}</p>
    @endif
    @if ($action)
        <div class="mt-5">{{ $action }}</div>
    @endif
</div>
