@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'button'])
@php
    $variants = [
        'primary' => 'bg-forest text-ivory hover:bg-forest-deep border border-transparent',
        'secondary' => 'bg-white text-ink border border-line hover:bg-forest-soft',
        'ghost' => 'text-forest hover:bg-forest-soft border border-transparent',
        'danger' => 'bg-danger text-white hover:bg-danger/90 border border-transparent',
    ];
    $sizes = ['md' => 'h-10 px-4 text-sm', 'lg' => 'h-12 px-5 text-base'];
    $classes = 'inline-flex items-center justify-center gap-2 rounded-md font-medium whitespace-nowrap motion-safe:transition-colors motion-safe:duration-150 disabled:cursor-not-allowed disabled:opacity-50 '
        .($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
