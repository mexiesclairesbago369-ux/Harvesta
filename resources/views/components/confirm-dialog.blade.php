@props(['title', 'message', 'confirmLabel' => 'Confirm', 'variant' => 'primary', 'triggerLabel' => 'Confirm', 'action', 'method' => 'POST', 'triggerVariant' => null])
@php
    $uid = 'confirm-'.\Illuminate\Support\Str::random(6);
    $verb = strtoupper($method);
@endphp
<div x-data class="inline-block" {{ $attributes }}>
    <x-button :variant="$triggerVariant ?? ($variant === 'danger' ? 'secondary' : $variant)" size="md" @click="$refs.dialog.showModal()">{{ $triggerLabel }}</x-button>

    <dialog x-ref="dialog" aria-labelledby="{{ $uid }}-title" aria-describedby="{{ $uid }}-message"
        @click="if ($event.target === $el) $el.close()"
        class="m-auto w-[calc(100%-2rem)] max-w-md rounded-lg border border-line bg-white p-0 text-ink shadow-card backdrop:bg-ink/40">
        <form method="POST" action="{{ $action }}" class="p-6">
            @csrf
            @if (! in_array($verb, ['GET', 'POST'], true))
                @method($verb)
            @endif
            <h2 id="{{ $uid }}-title" class="font-display text-xl font-semibold">{{ $title }}</h2>
            <p id="{{ $uid }}-message" class="mt-2 text-muted">{{ $message }}</p>
            @if ($slot->isNotEmpty())
                <div class="mt-4 space-y-3">{{ $slot }}</div>
            @endif
            <div class="mt-6 flex justify-end gap-2">
                <x-button variant="secondary" @click="$refs.dialog.close()">Cancel</x-button>
                <x-button type="submit" :variant="$variant">{{ $confirmLabel }}</x-button>
            </div>
        </form>
    </dialog>
</div>
