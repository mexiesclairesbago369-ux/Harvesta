@props(['tone' => 'neutral'])
@php
    $tones = [
        'neutral' => 'bg-ivory text-muted border-line',
        'success' => 'bg-forest-soft text-forest border-transparent',
        'warn' => 'bg-warn-soft text-warn border-transparent',
        'danger' => 'bg-danger-soft text-danger border-transparent',
        'gold' => 'bg-gold-soft text-gold-ink border-transparent',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium '.($tones[$tone] ?? $tones['neutral'])]) }}>
    <span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>{{ $slot }}
</span>
