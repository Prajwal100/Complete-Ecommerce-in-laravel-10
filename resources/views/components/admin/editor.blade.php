{{-- Rich-text editor (Trix). Saves HTML into a hidden input called $name. --}}
@props(['name', 'label', 'value' => null, 'required' => false, 'hint' => null, 'small' => false, 'wrapper' => ''])

@php $id = $name.'-input'; @endphp

<x-admin.field :name="$name" :for="$name.'-editor'" :label="$label" :required="$required" :hint="$hint" :class="$wrapper">
    <input type="hidden" id="{{ $id }}" name="{{ $name }}" value="{{ old($name, $value) }}">
    <trix-editor id="{{ $name }}-editor" input="{{ $id }}" @class(['trix-content', 'min-h-24' => $small])
        @error($name) aria-invalid="true" @enderror {{ $attributes }}></trix-editor>
</x-admin.field>
