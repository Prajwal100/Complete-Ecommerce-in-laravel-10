@extends('frontend.layouts.master')
@section('title', 'Wishlist | '.config('app.name'))

@php
    $wishlist = \App\Models\Wishlist::with('product')->where('user_id', auth()->id())->whereNull('cart_id')->latest('id')->get()->filter(fn ($row) => $row->product);
@endphp

@section('main-content')
    <x-shop.page-header title="Wishlist" :crumbs="['Wishlist' => null]" :subtitle="$wishlist->count() ? $wishlist->count().' saved '.\Illuminate\Support\Str::plural('item', $wishlist->count()) : null" />

    <div class="container-shop py-10">
        @if ($wishlist->isEmpty())
            <x-shop.empty-state icon="heart" title="Your wishlist is empty" action="Browse the shop" :action-url="route('product-grids')">
                Tap the heart on any product to save it for later.
            </x-shop.empty-state>
        @else
            <ul class="grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 lg:grid-cols-4">
                @foreach ($wishlist as $row)
                    @php
                        $product = $row->product;
                        $needsOptions = count($product->sizeOptions()) > 1;
                    @endphp
                    <li class="flex flex-col">
                        <a href="{{ route('product-detail', $product->slug) }}" class="block overflow-hidden rounded-2xl bg-stone-100">
                            <img src="{{ \Illuminate\Support\Str::before($product->photo, ',') }}" alt="{{ $product->title }}" loading="lazy" class="aspect-[4/5] w-full object-cover">
                        </a>
                        <h2 class="mt-3 line-clamp-1 text-sm font-medium text-stone-900"><a href="{{ route('product-detail', $product->slug) }}" class="hover:underline">{{ $product->title }}</a></h2>
                        <x-shop.price :product="$product" size="sm" class="mt-1" />
                        <div class="mt-3 flex gap-2">
                            @if ($product->stock > 0)
                                <a href="{{ $needsOptions ? route('product-detail', $product->slug) : route('add-to-cart', $product->slug) }}" class="btn-primary flex-1 px-3">{{ $needsOptions ? 'Choose size' : 'Add to cart' }}</a>
                            @else
                                <span class="btn-secondary flex-1 px-3 opacity-60">Sold out</span>
                            @endif
                            <a href="{{ route('wishlist-delete', $row->id) }}" data-method="delete" class="btn-secondary grid size-10 shrink-0 place-items-center p-0" aria-label="Remove {{ $product->title }} from wishlist"><x-icon name="trash" class="size-4" /></a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
