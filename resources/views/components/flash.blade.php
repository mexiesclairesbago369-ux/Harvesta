@php
    $messages = collect([
        ['text' => session('success') ?? session('status'), 'error' => false],
        ['text' => session('error'), 'error' => true],
    ])->filter(fn ($m) => filled($m['text']));
@endphp
@foreach ($messages as $m)
    <div x-data="{ show: true }" x-show="show" @if ($m['error']) role="alert" @else role="status" @endif
        @class([
            'mb-4 flex items-start gap-3 rounded-lg border px-4 py-3 text-sm',
            'border-danger/20 bg-danger-soft text-danger' => $m['error'],
            'border-forest/15 bg-forest-soft text-forest' => ! $m['error'],
        ])>
        <p class="flex-1"><span class="font-semibold">{{ $m['error'] ? 'Error:' : 'Done:' }}</span> {{ $m['text'] }}</p>
        <button type="button" @click="show = false" aria-label="Dismiss" class="-m-1 rounded p-1 hover:bg-white/60">
            <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
        </button>
    </div>
@endforeach
