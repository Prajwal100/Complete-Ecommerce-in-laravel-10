{{-- Empty state for a list. Use inside <tbody> with :colspan, or on its own. --}}
@props(['title', 'action' => null, 'actionUrl' => null, 'colspan' => null])

@php
    $searching = collect(request()->except('page'))->filter(fn ($v) => filled($v))->isNotEmpty();
@endphp

@if ($colspan)<tr><td colspan="{{ $colspan }}" class="!p-0">@endif
<div class="px-6 py-14 text-center">
    <p class="text-sm font-semibold text-stone-900">{{ $searching ? 'Nothing matches your search' : $title }}</p>
    @if ($searching)
        <p class="mt-1 text-sm text-stone-500">Try other words or <a href="{{ url()->current() }}" class="link">clear the filters</a>.</p>
    @elseif (trim($slot) !== '')
        <p class="mt-1 text-sm text-stone-500">{{ $slot }}</p>
    @endif
    @if ($action && $actionUrl && ! $searching)
        <a href="{{ $actionUrl }}" class="btn-primary btn-sm mt-4 rounded-lg"><x-icon name="plus" class="size-4" /> {{ $action }}</a>
    @endif
</div>
@if ($colspan)</td></tr>@endif
