{{--
    Card with an optional toolbar (slot "toolbar"), a table and pagination.
    Put <thead> and <tbody> in the slot. Pass :paginator to show page links.
--}}
@props(['paginator' => null])

<div {{ $attributes->merge(['class' => 'card overflow-hidden']) }}>
    @isset($toolbar)
        <div class="border-b border-stone-200 p-4">{{ $toolbar }}</div>
    @endisset
    <div class="overflow-x-auto">
        <table class="table-admin">{{ $slot }}</table>
    </div>
    @if ($paginator && $paginator->hasPages())
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-200 px-4 py-3">
            <p class="text-sm text-stone-500">
                Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}
            </p>
            {{ $paginator->withQueryString()->links('frontend.partials.pagination') }}
        </div>
    @endif
</div>
