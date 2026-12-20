{{-- Small thumbnail from a photo URL (or the first of a comma-separated list). --}}
@props(['src' => null, 'alt' => '', 'size' => 'size-11', 'round' => false])

@php $first = trim(explode(',', (string) $src)[0] ?? ''); @endphp

@if ($first !== '')
    <img src="{{ $first }}" alt="{{ $alt }}" loading="lazy" @class([$size, 'shrink-0 border border-stone-200 bg-stone-50 object-cover', $round ? 'rounded-full' : 'rounded-lg'])>
@else
    <span @class([$size, 'flex shrink-0 items-center justify-center bg-stone-100 text-stone-400', $round ? 'rounded-full' : 'rounded-lg'])>
        <x-icon name="photo" class="size-5" />
    </span>
@endif
