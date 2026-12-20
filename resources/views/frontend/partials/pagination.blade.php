@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex items-center justify-between gap-4 border-t border-stone-200 pt-6">
        @if ($paginator->onFirstPage())
            <span class="btn-secondary pointer-events-none opacity-40"><x-icon name="chevron-left" class="size-4" />Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn-secondary"><x-icon name="chevron-left" class="size-4" />Previous</a>
        @endif

        <ul class="hidden items-center gap-1 sm:flex">
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="px-2 text-sm text-stone-400">{{ $element }}</li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="grid size-10 place-items-center rounded-full bg-ink text-sm font-semibold text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="grid size-10 place-items-center rounded-full text-sm text-stone-700 hover:bg-stone-100" aria-label="Page {{ $page }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
        </ul>
        <p class="text-sm text-stone-500 sm:hidden">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</p>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-secondary">Next<x-icon name="chevron-right" class="size-4" /></a>
        @else
            <span class="btn-secondary pointer-events-none opacity-40">Next<x-icon name="chevron-right" class="size-4" /></span>
        @endif
    </nav>
@endif
