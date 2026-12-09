{{--
    Select styled like x-field's input. Use alone (filters) or inside x-field's slot (forms).
    Options: ['value' => 'Label', ...]; or pass <option> elements in the slot.
    In forms, pass the same id as the x-field and `hint` when the field has one, so aria wiring matches.
--}}
@props(['name', 'id' => null, 'options' => [], 'selected' => null, 'placeholder' => null, 'hint' => false])
@php
    $id = $id ?? $name;
    $error = isset($errors) ? $errors->first($name) : null;
    $describedBy = trim(($hint ? $id.'-hint ' : '').($error ? $id.'-error' : ''));
    $current = (string) old($name, $selected instanceof \BackedEnum ? $selected->value : $selected);
@endphp
<select id="{{ $id }}" name="{{ $name }}"
    @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
    @if ($error) aria-invalid="true" @endif
    {{ $attributes->class([
        'h-11 w-full rounded-md border bg-white pl-3 pr-9 text-ink focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold',
        'border-danger' => $error,
        'border-line' => ! $error,
    ]) }}>
    @if ($placeholder !== null)
        <option value="">{{ $placeholder }}</option>
    @endif
    @foreach ($options as $value => $label)
        <option value="{{ $value }}" @selected($current === (string) $value)>{{ $label }}</option>
    @endforeach
    {{ $slot }}
</select>
