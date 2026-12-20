{{--
    Search box (GET ?search=) for list pages. Put extra filters (selects named like the
    query parameter) in the slot; they submit with the form.
--}}
@props(['placeholder' => 'Search…'])

<form method="GET" action="{{ url()->current() }}" role="search" {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2']) }}>
    <div class="relative min-w-0 flex-1 sm:max-w-xs">
        <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-stone-400" />
        <label for="admin-search" class="sr-only">Search</label>
        <input id="admin-search" type="search" name="search" value="{{ request('search') }}" placeholder="{{ $placeholder }}" class="input py-2 pl-9">
    </div>
    {{ $slot }}
    <button type="submit" class="btn-secondary btn-sm rounded-lg py-2">Search</button>
    @if (collect(request()->except('page'))->filter(fn ($v) => filled($v))->isNotEmpty())
        <a href="{{ url()->current() }}" class="btn-ghost btn-sm rounded-lg py-2">Clear</a>
    @endif
</form>
