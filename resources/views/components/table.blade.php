@props(['head' => null, 'empty' => null])
<div {{ $attributes->merge(['class' => 'overflow-x-auto rounded-lg border border-line bg-white shadow-card']) }}>
    <table class="num w-full text-left text-sm">
        @if ($head)
            <thead class="bg-ivory text-label text-muted">
                <tr class="[&>th]:px-4 [&>th]:py-3 [&>th]:font-medium">{{ $head }}</tr>
            </thead>
        @endif
        <tbody class="divide-y divide-line [&>tr>td]:px-4 [&>tr>td]:py-3">
            @if ($slot->isEmpty() && $empty)
                <tr><td colspan="99" class="!py-8 text-center text-muted">{{ $empty }}</td></tr>
            @else
                {{ $slot }}
            @endif
        </tbody>
    </table>
</div>
