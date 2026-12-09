@props(['label', 'name', 'type' => 'text', 'hint' => null, 'required' => false, 'value' => null, 'id' => null])
@php
    $id = $id ?? $name;
    $error = isset($errors) ? $errors->first($name) : null;
    $describedBy = trim(($hint ? $id.'-hint ' : '').($error ? $id.'-error' : ''));
    $inputClasses = 'h-11 w-full rounded-md border bg-white px-3 text-ink placeholder:text-muted/70 focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold '
        .($error ? 'border-danger' : 'border-line');
@endphp
<div>
    <label for="{{ $id }}" class="mb-1.5 block text-label text-ink">
        {{ $label }}@if ($required)<span class="text-danger" aria-hidden="true"> *</span>@endif
    </label>

    @if ($slot->isNotEmpty())
        {{ $slot }}
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
            @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
            @required($required)
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @if ($error) aria-invalid="true" @endif
            {{ $attributes->merge(['class' => $inputClasses]) }}>
    @endif

    @if ($hint)
        <p id="{{ $id }}-hint" class="mt-1.5 text-sm text-muted">{{ $hint }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="mt-1.5 text-sm text-danger">{{ $error }}</p>
    @endif
</div>
