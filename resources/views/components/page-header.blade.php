@props(['title', 'description' => null, 'actions' => null])
<div {{ $attributes->merge(['class' => 'mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between']) }}>
    <div class="min-w-0">
        <h1 class="font-display text-[28px] font-semibold leading-tight text-ink">{{ $title }}</h1>
        @if ($description)
            <p class="mt-1 max-w-prose text-muted">{{ $description }}</p>
        @endif
    </div>
    @if ($actions && $actions->isNotEmpty())
        <div data-print-hide class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endif
</div>
