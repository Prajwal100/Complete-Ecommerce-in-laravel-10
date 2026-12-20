{{-- Save / Cancel buttons at the bottom of a form. --}}
@props(['cancel' => null, 'submit' => 'Save'])

<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center justify-end gap-3']) }}>
    @if ($cancel)
        <a href="{{ $cancel }}" class="btn-ghost rounded-lg">Cancel</a>
    @endif
    {{ $slot }}
    <button type="submit" class="btn-primary rounded-lg">
        <x-icon name="check" class="size-4" /> {{ $submit }}
    </button>
</div>
