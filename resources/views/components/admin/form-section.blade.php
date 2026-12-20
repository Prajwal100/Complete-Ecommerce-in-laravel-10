{{-- A titled card that groups form fields. --}}
@props(['title' => null, 'description' => null])

<section {{ $attributes->merge(['class' => 'card p-5 sm:p-6']) }}>
    @if ($title)
        <header class="mb-5">
            <h2 class="text-base font-semibold text-stone-900">{{ $title }}</h2>
            @if ($description)
                <p class="mt-1 text-sm text-stone-500">{{ $description }}</p>
            @endif
        </header>
    @endif
    <div class="grid gap-5">{{ $slot }}</div>
</section>
