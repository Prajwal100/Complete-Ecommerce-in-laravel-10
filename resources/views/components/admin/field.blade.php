{{--
    Label, hint and validation error around any control (put the control in the slot).
    Use the other admin form components where they fit; this one is for custom controls.
--}}
@props(['name', 'label', 'for' => null, 'required' => false, 'hint' => null])

@php $errorKey = trim(str_replace(['[]', '[', ']'], ['', '.', ''], $name), '.'); @endphp

<div {{ $attributes }}>
    <label for="{{ $for ?? $name }}" class="label">
        {{ $label }} @if ($required)<span class="text-brand-600" aria-hidden="true">*</span>@endif
    </label>
    {{ $slot }}
    @if ($hint)
        <p id="{{ $for ?? $name }}-hint" class="mt-1.5 text-xs text-stone-500">{{ $hint }}</p>
    @endif
    @error($errorKey)
        <p class="input-error">{{ $message }}</p>
    @enderror
</div>
