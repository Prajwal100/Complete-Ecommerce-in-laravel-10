@extends('frontend.layouts.master')
@section('title', 'Cart | '.config('app.name'))

@section('main-content')
    <x-shop.page-header title="Your cart" :crumbs="['Cart' => null]" :subtitle="$totals->quantity ? $totals->quantity.' '.\Illuminate\Support\Str::plural('item', $totals->quantity) : null" />

    <div class="container-shop py-10">
        @if ($totals->items->isEmpty())
            <x-shop.empty-state icon="bag" title="Your cart is empty" action="Start shopping" :action-url="route('product-grids')">
                Browse the shop and add something you like.
            </x-shop.empty-state>
        @else
            <div class="grid gap-10 lg:grid-cols-[1fr_24rem] lg:items-start">
                {{-- Items --}}
                <form action="{{ route('cart.update') }}" method="POST" id="cart-form">
                    @csrf
                    <ul class="divide-y divide-stone-200 border-y border-stone-200">
                        @foreach ($totals->items as $key => $cart)
                            @continue(! $cart->product)
                            @php
                                $product = $cart->product;
                                $unit = $product->finalPrice();
                                $maxQty = max(1, min(1000, (int) $product->stock));
                            @endphp
                            <li class="flex gap-4 py-6 sm:gap-6">
                                <a href="{{ route('product-detail', $product->slug) }}" class="shrink-0">
                                    <img src="{{ \Illuminate\Support\Str::before($product->photo, ',') }}" alt="{{ $product->title }}" class="aspect-[4/5] w-24 rounded-xl bg-stone-100 object-cover sm:w-28">
                                </a>
                                <div class="flex min-w-0 flex-1 flex-col">
                                    <div class="flex items-start justify-between gap-4">
                                        <div class="min-w-0">
                                            <h2 class="font-medium text-stone-900"><a href="{{ route('product-detail', $product->slug) }}" class="hover:underline">{{ $product->title }}</a></h2>
                                            <p class="mt-1 text-sm text-stone-500">
                                                @if ($cart->size)Size {{ $cart->size }} &middot; @endif
                                                ${{ number_format($unit, 2) }} each
                                            </p>
                                        </div>
                                        <p class="shrink-0 font-semibold text-stone-900">${{ number_format($unit * $cart->quantity, 2) }}</p>
                                    </div>
                                    <div class="mt-auto flex items-center justify-between gap-4 pt-4">
                                        <div x-data="quantity({{ (int) $cart->quantity }}, 1, {{ $maxQty }})" class="flex h-10 items-center rounded-full border border-stone-300">
                                            <button type="button" @click="dec()" :disabled="value <= min" class="grid size-10 place-items-center rounded-full text-stone-600 hover:text-stone-900 disabled:opacity-30" aria-label="Decrease quantity of {{ $product->title }}">&minus;</button>
                                            <label for="qty-{{ $cart->id }}" class="sr-only">Quantity of {{ $product->title }}</label>
                                            <input id="qty-{{ $cart->id }}" type="number" name="quant[{{ $key }}]" x-model.number="value" value="{{ (int) $cart->quantity }}" min="1" max="{{ $maxQty }}" inputmode="numeric" class="w-10 border-0 p-0 text-center text-sm font-semibold [appearance:textfield] focus:ring-0 [&::-webkit-inner-spin-button]:appearance-none">
                                            <input type="hidden" name="qty_id[{{ $key }}]" value="{{ $cart->id }}">
                                            <button type="button" @click="inc()" :disabled="value >= max" class="grid size-10 place-items-center rounded-full text-stone-600 hover:text-stone-900 disabled:opacity-30" aria-label="Increase quantity of {{ $product->title }}">+</button>
                                        </div>
                                        <a href="{{ route('cart-delete', $cart->id) }}" data-method="delete" class="inline-flex items-center gap-1.5 text-sm text-stone-500 hover:text-red-600">
                                            <x-icon name="trash" class="size-4" /> Remove
                                        </a>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    @error('quant.*')<p class="input-error">{{ $message }}</p>@enderror
                    <div class="mt-6 flex flex-wrap justify-between gap-3">
                        <a href="{{ route('product-grids') }}" class="btn-ghost"><x-icon name="chevron-left" class="size-4" /> Continue shopping</a>
                        <button type="submit" class="btn-secondary">Update cart</button>
                    </div>
                </form>

                {{-- Summary --}}
                <aside class="card p-6 lg:sticky lg:top-28">
                    <h2 class="text-lg font-semibold text-stone-900">Order summary</h2>

                    <form action="{{ route('coupon-store') }}" method="POST" class="mt-5">
                        @csrf
                        <label for="coupon-code" class="label">Coupon code</label>
                        <div class="flex gap-2">
                            <input id="coupon-code" name="code" value="{{ old('code', session('coupon.code')) }}" class="input" autocomplete="off" placeholder="Enter code">
                            <button type="submit" class="btn-secondary shrink-0">Apply</button>
                        </div>
                        @error('code')<p class="input-error">{{ $message }}</p>@enderror
                    </form>

                    <dl class="mt-6 space-y-3 border-t border-stone-200 pt-6 text-sm">
                        <div class="flex justify-between"><dt class="text-stone-600">Subtotal</dt><dd class="font-medium">${{ number_format($totals->subTotal, 2) }}</dd></div>
                        @if ($totals->discount > 0)
                            <div class="flex justify-between text-emerald-700"><dt>Discount @if ($totals->coupon)<span class="rounded bg-emerald-50 px-1.5 py-0.5 text-xs font-semibold">{{ $totals->coupon->code }}</span>@endif</dt><dd>&minus;${{ number_format($totals->discount, 2) }}</dd></div>
                        @endif
                        <div class="flex justify-between"><dt class="text-stone-600">Shipping</dt><dd class="text-stone-500">Calculated at checkout</dd></div>
                        <div class="flex justify-between border-t border-stone-200 pt-3 text-base"><dt class="font-semibold">Total</dt><dd class="font-semibold">${{ number_format($totals->total, 2) }}</dd></div>
                    </dl>

                    <a href="{{ route('checkout') }}" class="btn-primary btn-lg mt-6 w-full">Checkout <x-icon name="arrow-right" class="size-4" /></a>
                    <p class="mt-4 flex items-center justify-center gap-1.5 text-xs text-stone-500"><x-icon name="lock" class="size-3.5" />Secure checkout</p>
                </aside>
            </div>
        @endif
    </div>
@endsection
