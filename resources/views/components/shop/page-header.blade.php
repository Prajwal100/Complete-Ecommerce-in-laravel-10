@props(['title', 'crumbs' => [], 'subtitle' => null])
{{-- Page title with breadcrumbs. $crumbs: ['Label' => url, 'Current page' => null] --}}
<div {{ $attributes->class('border-b border-stone-200 bg-stone-50') }}>
    <div class="container-shop py-8 sm:py-10">
        @if ($crumbs)
            <nav aria-label="Breadcrumb" class="mb-3">
                <ol class="flex flex-wrap items-center gap-1.5 text-xs text-stone-500">
                    <li><a href="{{ route('home') }}" class="hover:text-stone-900">Home</a></li>
                    @foreach ($crumbs as $label => $url)
                        <li class="flex items-center gap-1.5">
                            <x-icon name="chevron-right" class="size-3" />
                            @if ($url)
                                <a href="{{ $url }}" class="hover:text-stone-900">{{ $label }}</a>
                            @else
                                <span aria-current="page" class="text-stone-700">{{ $label }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif
        <h1 class="text-3xl font-semibold tracking-tight text-stone-900 sm:text-4xl">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-2 text-stone-600">{{ $subtitle }}</p>
        @endif
        {{ $slot }}
    </div>
</div>
