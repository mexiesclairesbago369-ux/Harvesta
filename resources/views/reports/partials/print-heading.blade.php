@props(['title', 'subtitle' => null])
{{-- Shown only when printing: the on-screen header and filters are hidden then. --}}
<div class="mb-4 hidden border-b border-black pb-3 print:block">
    <p class="font-display text-lg font-bold">{{ config('app.name') }}</p>
    <h1 class="font-display text-2xl font-semibold">{{ $title }}</h1>
    @if ($subtitle)
        <p class="text-sm">{{ $subtitle }}</p>
    @endif
    <p class="mt-1 text-xs">Printed {{ now()->format('M j, Y g:i A') }} by {{ auth()->user()->name }}</p>
</div>
