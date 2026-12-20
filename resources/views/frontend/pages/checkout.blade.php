@extends('frontend.layouts.master')
@section('title', 'Checkout | '.config('app.name'))

@php
    $prefill = fn (string $field, $fallback = '') => old($field, $lastOrder?->{$field} ?? $fallback);
    $selectedCountry = strtoupper((string) old('country', $lastOrder?->country ?? 'NP'));
    $shippingMethods = Helper::shipping();
    $selectedShipping = (string) old('shipping', $shippingMethods->count() === 1 ? $shippingMethods->first()->id : '');
    $paymentMethod = old('payment_method', 'cod');
    $beforeShipping = max($totals->subTotal - $totals->discount, 0);
    $shippingPrices = $shippingMethods->mapWithKeys(fn ($s) => [(string) $s->id => (float) $s->price]);
@endphp

@section('main-content')
    <x-shop.page-header title="Checkout" :crumbs="['Cart' => route('cart'), 'Checkout' => null]" />

    <div class="container-shop py-10">
        @if ($totals->items->isEmpty())
            <x-shop.empty-state icon="bag" title="Your cart is empty" action="Start shopping" :action-url="route('product-grids')">
                Add something to your cart before checking out.
            </x-shop.empty-state>
        @else
            <form action="{{ route('cart.order') }}" method="POST"
                  x-data="{ shipping: @js($selectedShipping), prices: @js($shippingPrices), base: {{ $beforeShipping }}, get shippingCost() { return this.prices[this.shipping] ?? 0 }, get total() { return this.base + this.shippingCost }, money(v) { return '$' + v.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) } }"
                  class="grid gap-10 lg:grid-cols-[1fr_26rem] lg:items-start">
                @csrf

                <div class="space-y-10">
                    @if ($errors->any())
                        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert">
                            <p class="font-semibold">Please check the highlighted fields.</p>
                        </div>
                    @endif

                    {{-- Contact --}}
                    <section>
                        <h2 class="text-lg font-semibold text-stone-900">Contact</h2>
                        <div class="mt-5 grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="email" class="label">Email</label>
                                <input id="email" type="email" name="email" autocomplete="email" required value="{{ $prefill('email', $user->email) }}" @class(['input', 'border-red-400' => $errors->has('email')])>
                                @error('email')<p class="input-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="phone" class="label">Phone</label>
                                <input id="phone" type="tel" name="phone" autocomplete="tel" required placeholder="+977 98XXXXXXXX" value="{{ $prefill('phone') }}" @class(['input', 'border-red-400' => $errors->has('phone')])>
                                @error('phone')<p class="input-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </section>

                    {{-- Address --}}
                    <section class="border-t border-stone-200 pt-10">
                        <h2 class="text-lg font-semibold text-stone-900">Delivery address</h2>
                        <div class="mt-5 grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="first_name" class="label">First name</label>
                                <input id="first_name" name="first_name" autocomplete="given-name" required value="{{ $prefill('first_name', $firstName) }}" @class(['input', 'border-red-400' => $errors->has('first_name')])>
                                @error('first_name')<p class="input-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="last_name" class="label">Last name</label>
                                <input id="last_name" name="last_name" autocomplete="family-name" required value="{{ $prefill('last_name', $lastName) }}" @class(['input', 'border-red-400' => $errors->has('last_name')])>
                                @error('last_name')<p class="input-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label for="address1" class="label">Address</label>
                                <input id="address1" name="address1" autocomplete="address-line1" required placeholder="Street and house number" value="{{ $prefill('address1') }}" @class(['input', 'border-red-400' => $errors->has('address1')])>
                                @error('address1')<p class="input-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label for="address2" class="label">Apartment, suite, etc. <span class="font-normal text-stone-400">(optional)</span></label>
                                <input id="address2" name="address2" autocomplete="address-line2" value="{{ $prefill('address2') }}" class="input">
                                @error('address2')<p class="input-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="country" class="label">Country</label>
                                <select id="country" name="country" autocomplete="country" required @class(['input', 'border-red-400' => $errors->has('country')])>
                                    <option value="">Select a country</option>
                                    @foreach (\App\Support\Countries::ALL as $code => $name)
                                        <option value="{{ $code }}" @selected($selectedCountry === $code)>{{ $name }}</option>
                                    @endforeach
                                </select>
                                @error('country')<p class="input-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="post_code" class="label">Postal code <span class="font-normal text-stone-400">(optional)</span></label>
                                <input id="post_code" name="post_code" autocomplete="postal-code" value="{{ $prefill('post_code') }}" class="input">
                                @error('post_code')<p class="input-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </section>

                    {{-- Shipping --}}
                    @if ($shippingMethods->isNotEmpty())
                        <section class="border-t border-stone-200 pt-10">
                            <fieldset>
                                <legend class="text-lg font-semibold text-stone-900">Delivery method</legend>
                                <div class="mt-5 grid gap-3 sm:grid-cols-2">
                                    @foreach ($shippingMethods as $method)
                                        <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-stone-300 p-4 transition has-[:checked]:border-stone-900 has-[:checked]:ring-1 has-[:checked]:ring-stone-900">
                                            <span class="flex items-center gap-3">
                                                <input type="radio" name="shipping" value="{{ $method->id }}" x-model="shipping" @checked($selectedShipping === (string) $method->id) class="size-4 border-stone-300 text-stone-900 focus:ring-stone-900">
                                                <span class="text-sm font-medium text-stone-900">{{ $method->type }}</span>
                                            </span>
                                            <span class="text-sm text-stone-600">{{ (float) $method->price > 0 ? '$'.number_format($method->price, 2) : 'Free' }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('shipping')<p class="input-error">{{ $message }}</p>@enderror
                            </fieldset>
                        </section>
                    @endif

                    {{-- Payment --}}
                    <section class="border-t border-stone-200 pt-10">
                        <fieldset>
                            <legend class="text-lg font-semibold text-stone-900">Payment</legend>
                            <div class="mt-5 space-y-3">
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-stone-300 p-4 transition has-[:checked]:border-stone-900 has-[:checked]:ring-1 has-[:checked]:ring-stone-900">
                                    <input type="radio" name="payment_method" value="cod" @checked($paymentMethod === 'cod') class="mt-0.5 size-4 border-stone-300 text-stone-900 focus:ring-stone-900">
                                    <span>
                                        <span class="block text-sm font-medium text-stone-900">Cash on delivery</span>
                                        <span class="block text-sm text-stone-500">Pay when your order arrives.</span>
                                    </span>
                                </label>
                                @if (Helper::paypalConfigured())
                                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-stone-300 p-4 transition has-[:checked]:border-stone-900 has-[:checked]:ring-1 has-[:checked]:ring-stone-900">
                                        <input type="radio" name="payment_method" value="paypal" @checked($paymentMethod === 'paypal') class="mt-0.5 size-4 border-stone-300 text-stone-900 focus:ring-stone-900">
                                        <span>
                                            <span class="block text-sm font-medium text-stone-900">PayPal</span>
                                            <span class="block text-sm text-stone-500">You'll be sent to PayPal to pay securely, then brought back here.</span>
                                        </span>
                                    </label>
                                @endif
                            </div>
                            @error('payment_method')<p class="input-error">{{ $message }}</p>@enderror
                        </fieldset>
                    </section>
                </div>

                {{-- Summary --}}
                <aside class="card p-6 lg:sticky lg:top-28">
                    <h2 class="text-lg font-semibold text-stone-900">Order summary</h2>
                    <ul class="mt-5 max-h-80 divide-y divide-stone-100 overflow-y-auto">
                        @foreach ($totals->items as $item)
                            @continue(! $item->product)
                            <li class="flex gap-3 py-3">
                                <div class="relative shrink-0">
                                    <img src="{{ \Illuminate\Support\Str::before($item->product->photo, ',') }}" alt="" class="size-16 rounded-lg bg-stone-100 object-cover">
                                    <span class="absolute -top-2 -right-2 grid size-5 place-items-center rounded-full bg-stone-700 text-[11px] font-semibold text-white">{{ $item->quantity }}</span>
                                </div>
                                <div class="min-w-0 flex-1 text-sm">
                                    <p class="line-clamp-1 font-medium text-stone-900">{{ $item->product->title }}</p>
                                    @if ($item->size)<p class="text-stone-500">Size {{ $item->size }}</p>@endif
                                </div>
                                <p class="text-sm font-medium">${{ number_format($item->product->finalPrice() * $item->quantity, 2) }}</p>
                            </li>
                        @endforeach
                    </ul>

                    <dl class="mt-4 space-y-3 border-t border-stone-200 pt-4 text-sm">
                        <div class="flex justify-between"><dt class="text-stone-600">Subtotal</dt><dd>${{ number_format($totals->subTotal, 2) }}</dd></div>
                        @if ($totals->discount > 0)
                            <div class="flex justify-between text-emerald-700"><dt>Discount @if ($totals->coupon)({{ $totals->coupon->code }})@endif</dt><dd>&minus;${{ number_format($totals->discount, 2) }}</dd></div>
                        @endif
                        <div class="flex justify-between">
                            <dt class="text-stone-600">Shipping</dt>
                            <dd x-text="shipping ? (shippingCost > 0 ? money(shippingCost) : 'Free') : 'Choose a method'">{{ $shippingMethods->isEmpty() ? 'Free' : 'Choose a method' }}</dd>
                        </div>
                        <div class="flex justify-between border-t border-stone-200 pt-3 text-base font-semibold">
                            <dt>Total</dt>
                            <dd x-text="money(total)">${{ number_format($beforeShipping, 2) }}</dd>
                        </div>
                    </dl>

                    <button type="submit" class="btn-primary btn-lg mt-6 w-full">Place order</button>
                    <p class="mt-4 text-center text-xs text-stone-500">Prices and totals are checked again when you place the order.</p>
                </aside>
            </form>
        @endif
    </div>
@endsection
