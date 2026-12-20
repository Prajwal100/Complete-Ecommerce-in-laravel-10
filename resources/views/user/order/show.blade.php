@extends('user.layouts.master')

@php
    $order->loadMissing(['cart_info.product', 'shipping']);
    $paymentMethods = ['cod' => 'Cash on delivery', 'paypal' => 'PayPal'];
@endphp

@section('title', 'Order '.$order->order_number.' | '.config('app.name'))
@section('account-title', 'Order '.$order->order_number)

@section('main-content')
    <a href="{{ route('user.order.index') }}" class="inline-flex items-center gap-1 text-sm text-stone-500 hover:text-stone-900">
        <x-icon name="chevron-left" class="size-4" />All orders
    </a>

    <div class="mt-4 flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="section-title">Order {{ $order->order_number }}</h2>
                @include('user.partials.order-status', ['status' => $order->status])
            </div>
            <p class="mt-1 text-sm text-stone-500">
                Placed on <time datetime="{{ $order->created_at->toIso8601String() }}">{{ $order->created_at->format('F j, Y \a\t g:i a') }}</time>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('order.pdf', $order->id) }}" class="btn-secondary"><x-icon name="download" class="size-4" />Download invoice</a>
            @include('user.partials.order-delete', ['order' => $order])
        </div>
    </div>

    <div class="mt-8 grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        {{-- Items --}}
        <section aria-labelledby="order-items" class="card overflow-hidden">
            <h3 id="order-items" class="border-b border-stone-200 px-5 py-4 font-semibold text-stone-900">
                Items <span class="font-normal text-stone-500">({{ $order->quantity }})</span>
            </h3>
            <ul class="divide-y divide-stone-200">
                @forelse ($order->cart_info as $item)
                    @php
                        $product = $item->product;
                        $photo = $product ? trim(explode(',', (string) $product->photo)[0]) : '';
                    @endphp
                    <li class="flex gap-4 p-5">
                        <div class="size-20 shrink-0 overflow-hidden rounded-xl bg-stone-100">
                            @if ($photo !== '')
                                <img src="{{ $photo }}" alt="{{ $product->title }}" loading="lazy" class="size-full object-cover">
                            @else
                                <div class="grid size-full place-items-center text-stone-300"><x-icon name="bag" class="size-6" /></div>
                            @endif
                        </div>
                        <div class="flex min-w-0 flex-1 flex-col gap-1 sm:flex-row sm:justify-between sm:gap-4">
                            <div class="min-w-0">
                                @if ($product)
                                    <a href="{{ route('product-detail', $product->slug) }}" class="font-medium text-stone-900 hover:underline">{{ $product->title }}</a>
                                @else
                                    <p class="font-medium text-stone-500">Product no longer available</p>
                                @endif
                                <dl class="mt-1 flex flex-wrap gap-x-4 text-sm text-stone-500">
                                    @if (filled($item->size))
                                        <div class="flex gap-1"><dt>Size:</dt><dd class="text-stone-700">{{ $item->size }}</dd></div>
                                    @endif
                                    <div class="flex gap-1"><dt>Qty:</dt><dd class="text-stone-700">{{ $item->quantity }}</dd></div>
                                    <div class="flex gap-1"><dt>Price:</dt><dd class="text-stone-700">${{ number_format((float) $item->price, 2) }}</dd></div>
                                </dl>
                            </div>
                            <p class="font-semibold whitespace-nowrap text-stone-900 sm:text-right">${{ number_format((float) $item->amount, 2) }}</p>
                        </div>
                    </li>
                @empty
                    <li class="p-5 text-sm text-stone-500">No items were recorded for this order.</li>
                @endforelse
            </ul>

            <dl class="space-y-2 border-t border-stone-200 bg-stone-50 px-5 py-4 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-stone-600">Subtotal</dt>
                    <dd class="text-stone-900">${{ number_format((float) $order->sub_total, 2) }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-stone-600">Shipping @if ($order->shipping)<span class="text-stone-400">({{ $order->shipping->type }})</span>@endif</dt>
                    <dd class="text-stone-900">${{ number_format((float) $order->shipping_charge, 2) }}</dd>
                </div>
                @if ((float) $order->coupon > 0)
                    <div class="flex justify-between gap-4">
                        <dt class="text-stone-600">Coupon</dt>
                        <dd class="text-brand-700">&minus;${{ number_format((float) $order->coupon, 2) }}</dd>
                    </div>
                @endif
                <div class="flex justify-between gap-4 border-t border-stone-200 pt-3 text-base">
                    <dt class="font-semibold text-stone-900">Total</dt>
                    <dd class="font-semibold text-stone-900">${{ number_format((float) $order->total_amount, 2) }}</dd>
                </div>
            </dl>
        </section>

        <div class="space-y-6">
            {{-- Shipping address --}}
            <section aria-labelledby="order-shipping" class="card p-5">
                <h3 id="order-shipping" class="flex items-center gap-2 font-semibold text-stone-900"><x-icon name="map-pin" class="size-5 text-stone-400" />Shipping address</h3>
                <address class="mt-3 space-y-0.5 text-sm leading-6 text-stone-600 not-italic">
                    <span class="block font-medium text-stone-900">{{ $order->first_name }} {{ $order->last_name }}</span>
                    <span class="block">{{ $order->address1 }}</span>
                    @if (filled($order->address2))
                        <span class="block">{{ $order->address2 }}</span>
                    @endif
                    <span class="block">{{ collect([$order->post_code, $order->country])->filter()->implode(', ') }}</span>
                    @if (filled($order->phone))
                        <span class="mt-2 flex items-center gap-2"><x-icon name="phone" class="size-4 text-stone-400" />{{ $order->phone }}</span>
                    @endif
                    @if (filled($order->email))
                        <span class="flex items-center gap-2 break-all"><x-icon name="mail" class="size-4 shrink-0 text-stone-400" />{{ $order->email }}</span>
                    @endif
                </address>
            </section>

            {{-- Payment --}}
            <section aria-labelledby="order-payment" class="card p-5">
                <h3 id="order-payment" class="flex items-center gap-2 font-semibold text-stone-900"><x-icon name="credit-card" class="size-5 text-stone-400" />Payment</h3>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-stone-600">Method</dt>
                        <dd class="text-stone-900">{{ $paymentMethods[$order->payment_method] ?? ucfirst((string) $order->payment_method) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-stone-600">Status</dt>
                        <dd>
                            @if ($order->payment_status === 'paid')
                                <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800">Paid</span>
                            @else
                                <span class="inline-flex rounded-full bg-stone-100 px-2.5 py-1 text-xs font-semibold text-stone-700">Unpaid</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>
        </div>
    </div>
@endsection
