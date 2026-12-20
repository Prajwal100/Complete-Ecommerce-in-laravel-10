{{-- Checkbox shown as a switch. Sends $value when on; nothing when off. --}}
@props(['name', 'label', 'checked' => false, 'value' => '1', 'hint' => null, 'wrapper' => ''])

<div class="{{ $wrapper }}">
    <label class="flex cursor-pointer items-start gap-3">
        <input type="checkbox" name="{{ $name }}" value="{{ $value }}" @checked(old($name, $checked ? $value : null) == $value) class="peer sr-only" {{ $attributes }}>
        <span class="relative mt-0.5 h-5 w-9 shrink-0 rounded-full bg-stone-300 transition peer-checked:bg-stone-900 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-500 after:absolute after:top-0.5 after:left-0.5 after:size-4 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-4"></span>
        <span>
            <span class="block text-sm font-medium text-stone-800">{{ $label }}</span>
            @if ($hint)
                <span class="block text-xs text-stone-500">{{ $hint }}</span>
            @endif
        </span>
    </label>
    @error($name)
        <p class="input-error">{{ $message }}</p>
    @enderror
</div>
