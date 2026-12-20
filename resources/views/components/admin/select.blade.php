{{--
    Select with label and error. $options is [value => label]. For a multiple select pass
    name="size[]" multiple and an array $value.
--}}
@props(['name', 'label', 'options' => [], 'value' => null, 'required' => false, 'hint' => null, 'placeholder' => null, 'wrapper' => ''])

@php
    $id = str_replace(['[', ']'], ['-', ''], $name);
    $errorKey = trim(str_replace(['[]', '[', ']'], ['', '.', ''], $name), '.');
    $selected = old($errorKey, $value);
    $selected = is_array($selected) ? array_map('strval', $selected) : [(string) $selected];
@endphp

<x-admin.field :name="$name" :for="$id" :label="$label" :required="$required" :hint="$hint" :class="$wrapper">
    <select id="{{ $id }}" name="{{ $name }}" @if ($required) required @endif @error($errorKey) aria-invalid="true" @enderror
        {{ $attributes->merge(['class' => 'input']) }}>
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected(in_array((string) $optionValue, $selected, true))>{{ $optionLabel }}</option>
        @endforeach
    </select>
</x-admin.field>
