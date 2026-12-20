@extends('user.layouts.master')

@php
    $reviews->getCollection()->loadMissing('product');
@endphp

@section('title', 'My reviews | '.config('app.name'))
@section('account-title', 'Reviews')

@section('main-content')
    <h2 class="section-title">Reviews</h2>
    <p class="mt-1 text-sm text-stone-500">Product reviews you have written.</p>

    @if ($reviews->isEmpty())
        <div class="card mt-6">
            <x-shop.empty-state icon="star" title="No reviews yet" action="Browse products" :action-url="route('product-grids')">
                Reviews you write on product pages will show up here.
            </x-shop.empty-state>
        </div>
    @else
        <ul class="mt-6 space-y-4">
            @foreach ($reviews as $review)
                @php
                    $product = $review->product;
                    $photo = $product ? trim(explode(',', (string) $product->photo)[0]) : '';
                @endphp
                <li class="card flex flex-col gap-4 p-5 sm:flex-row">
                    <div class="size-16 shrink-0 overflow-hidden rounded-xl bg-stone-100">
                        @if ($photo !== '')
                            <img src="{{ $photo }}" alt="{{ $product->title }}" loading="lazy" class="size-full object-cover">
                        @else
                            <div class="grid size-full place-items-center text-stone-300"><x-icon name="bag" class="size-6" /></div>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                            <div class="min-w-0">
                                @if ($product)
                                    <a href="{{ route('product-detail', $product->slug) }}" class="font-semibold text-stone-900 hover:underline">{{ $product->title }}</a>
                                @else
                                    <p class="font-semibold text-stone-500">Product no longer available</p>
                                @endif
                                <div class="mt-1 flex flex-wrap items-center gap-3 text-sm text-stone-500">
                                    <span class="flex" role="img" aria-label="{{ (int) $review->rate }} out of 5 stars">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <x-icon name="star" class="size-4 {{ $i <= $review->rate ? 'fill-amber-400 text-amber-400' : 'text-stone-300' }}" />
                                        @endfor
                                    </span>
                                    <time datetime="{{ $review->created_at->toDateString() }}">{{ $review->created_at->format('M j, Y') }}</time>
                                </div>
                            </div>
                            @include('user.partials.publish-status', ['status' => $review->status])
                        </div>

                        @if (filled($review->review))
                            <p class="mt-3 text-sm leading-6 whitespace-pre-line text-stone-600">{{ $review->review }}</p>
                        @endif

                        <div class="mt-4 flex flex-wrap items-center gap-2">
                            <a href="{{ route('user.productreview.edit', $review->id) }}" class="btn-secondary"><x-icon name="pencil" class="size-4" />Edit<span class="sr-only"> review of {{ $product?->title ?? 'this product' }}</span></a>
                            <form method="POST" action="{{ route('user.productreview.delete', $review->id) }}" x-data @submit="if (! confirm('Delete this review? This cannot be undone.')) $event.preventDefault()">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn text-stone-600 hover:bg-red-50 hover:text-red-700"><x-icon name="trash" class="size-4" />Delete<span class="sr-only"> review of {{ $product?->title ?? 'this product' }}</span></button>
                            </form>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="mt-6">
            {{ $reviews->links('frontend.partials.pagination') }}
        </div>
    @endif
@endsection
