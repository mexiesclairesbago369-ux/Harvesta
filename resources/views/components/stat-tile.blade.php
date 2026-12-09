@props(['label', 'value' => null, 'hint' => null, 'accent' => false])
@php
    $shown = $value ?? $slot;
    // Long figures (₱2,822,672.83) step down a size so they stay on one line in a narrow tile.
    $long = mb_strlen(trim(strip_tags((string) $shown))) > 11;
@endphp
<div {{ $attributes->class(['min-w-0 rounded-lg border border-line bg-white p-4 shadow-card sm:p-5', 'border-l-2 border-l-gold' => $accent]) }}>
    <p @class([
        'num font-display font-semibold leading-tight text-forest whitespace-nowrap',
        'text-2xl sm:text-[32px]' => ! $long,
        'text-xl sm:text-2xl' => $long,
    ])>{{ $shown }}</p>
    <p class="mt-1 text-label text-muted">{{ $label }}</p>
    @if ($hint)
        <p class="mt-0.5 text-sm text-muted">{{ $hint }}</p>
    @endif
</div>
