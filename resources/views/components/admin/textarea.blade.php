{{-- Plain textarea with label and error. --}}
@props(['name', 'label', 'value' => null, 'required' => false, 'hint' => null, 'rows' => 4, 'wrapper' => ''])

<x-admin.field :name="$name" :label="$label" :required="$required" :hint="$hint" :class="$wrapper">
    <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" @if ($required) required @endif
        @if ($hint) aria-describedby="{{ $name }}-hint" @endif @error($name) aria-invalid="true" @enderror
        {{ $attributes->merge(['class' => 'input']) }}>{{ old($name, $value) }}</textarea>
</x-admin.field>
