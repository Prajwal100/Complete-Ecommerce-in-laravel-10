{{-- Text-like input with label and error. Extra attributes (min, step, placeholder, ...) go on the <input>. --}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null, 'id' => null, 'wrapper' => ''])

@php
    $id ??= str_replace(['[', ']'], ['-', ''], $name);
    $errorKey = trim(str_replace(['[]', '[', ']'], ['', '.', ''], $name), '.');
@endphp

<x-admin.field :name="$name" :for="$id" :label="$label" :required="$required" :hint="$hint" :class="$wrapper">
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($errorKey, $value) }}" @endif
        @if ($required) required @endif
        @if ($hint) aria-describedby="{{ $id }}-hint" @endif
        @error($errorKey) aria-invalid="true" @enderror
        {{ $attributes->merge(['class' => 'input']) }}>
</x-admin.field>
