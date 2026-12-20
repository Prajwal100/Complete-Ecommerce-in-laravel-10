{{-- Dashboard number tile. --}}
@props(['label', 'value', 'icon' => 'chart', 'href' => null, 'note' => null])

<{!! $href ? 'a href="'.e($href).'"' : 'div' !!} {{ $attributes->merge(['class' => 'card group flex items-start gap-4 p-5 transition'.($href ? ' hover:border-stone-300 hover:shadow-sm' : '')]) }}>
    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-stone-100 text-stone-700">
        <x-icon :name="$icon" class="size-5" />
    </span>
    <span class="min-w-0">
        <span class="block text-sm text-stone-500">{{ $label }}</span>
        <span class="mt-0.5 block text-2xl font-semibold tracking-tight text-stone-900">{{ $value }}</span>
        @if ($note)
            <span class="mt-0.5 block text-xs text-stone-500">{{ $note }}</span>
        @endif
    </span>
</{{ $href ? 'a' : 'div' }}>
