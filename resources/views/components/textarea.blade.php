{{--
    Textarea styled like x-field's input. Use inside x-field's slot with the same id;
    pass `hint` when the field has one, so aria-describedby matches.
--}}
@props(['name', 'id' => null, 'value' => null, 'rows' => 3, 'hint' => false])
@php
    $id = $id ?? $name;
    $error = isset($errors) ? $errors->first($name) : null;
    $describedBy = trim(($hint ? $id.'-hint ' : '').($error ? $id.'-error' : ''));
@endphp
<textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}"
    @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
    @if ($error) aria-invalid="true" @endif
    {{ $attributes->class([
        'w-full rounded-md border bg-white px-3 py-2.5 text-ink placeholder:text-muted/70 focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold',
        'border-danger' => $error,
        'border-line' => ! $error,
    ]) }}>{{ old($name, $value) }}</textarea>
