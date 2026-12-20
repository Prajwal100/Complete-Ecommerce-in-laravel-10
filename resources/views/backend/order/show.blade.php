@extends('backend.layouts.master')

@php
    $paymentMethods = ['cod' => 'Cash on delivery', 'paypal' => 'PayPal'];
@endphp

@section('title', 'Order '.$order->order_number)

@section('main-content')
    <x-admin.page-header :title="'Order '.$order->order_number" :back="route('order.index')"
        :subtitle="'Placed on '.$order->created_at?->format('F j, Y \a\t g:i a')">
        <x-slot:actions>
            <x-admin.status :value="$order->status" class="mr-1" />
            <a href="{{ route('order.pdf', $order->id) }}" class="btn-secondary rounded-lg"><x-icon name="download" class="size-4" /> Invoice (PDF)</a>
            <form method="POST" action="{{ route('order.destroy', $order->id) }}" data-confirm="Delete this order? This cannot be undone.">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-ghost rounded-lg text-red-600 hover:bg-red-50 hover:text-red-700"><x-icon name="trash" class="size-4" /> Delete</button>
            </form>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
        {{-- Items and totals --}}
        <section aria-labelledby="order-items" class="card overflow-hidden">
            <h2 id="order-items" class="border-b border-stone-200 px-5 py-4 text-base font-semibold text-stone-900">
                Items <span class="font-normal text-stone-500">({{ $order->quantity }})</span>
            </h2>
            <div class="overflow-x-auto">
                <table class="table-admin">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Size</th>
                            <th class="text-right">Price</th>
                            <th class="text-right">Qty</th>
                            <th class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($order->cart_info as $item)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <x-admin.thumb :src="$item->product?->photo" :alt="$item->product?->title ?? ''" />
                                        @if ($item->product)
                                            <a href="{{ route('product.edit', $item->product->id) }}" class="max-w-xs truncate font-medium text-stone-900 hover:underline">{{ $item->product->title }}</a>
                                        @else
                                            <span class="text-stone-500">Deleted product</span>
                                        @endif
                                    </div>
                                </td>
                                <td>{{ filled($item->size) ? $item->size : '—' }}</td>
                                <td class="text-right whitespace-nowrap">${{ number_format((float) $item->price, 2) }}</td>
                                <td class="text-right">{{ $item->quantity }}</td>
                                <td class="text-right font-medium whitespace-nowrap text-stone-900">${{ number_format((float) $item->amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-8 text-center text-stone-500">No items were recorded for this order.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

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

        <div class="grid content-start gap-6">
            {{-- Status --}}
            <section aria-labelledby="order-status" class="card p-5">
                <h2 id="order-status" class="mb-4 text-base font-semibold text-stone-900">Status</h2>
                @include('backend.order.status-form')
            </section>

            {{-- Customer and address --}}
            <section aria-labelledby="order-customer" class="card p-5">
                <h2 id="order-customer" class="flex items-center gap-2 text-base font-semibold text-stone-900"><x-icon name="map-pin" class="size-5 text-stone-400" /> Customer and shipping</h2>
                <address class="mt-3 space-y-0.5 text-sm leading-6 text-stone-600 not-italic">
                    <span class="block font-medium text-stone-900">{{ $order->first_name }} {{ $order->last_name }}</span>
                    <span class="block">{{ $order->address1 }}</span>
                    @if (filled($order->address2))
                        <span class="block">{{ $order->address2 }}</span>
                    @endif
                    <span class="block">{{ collect([$order->post_code, $order->country])->filter()->implode(', ') }}</span>
                    @if (filled($order->phone))
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $order->phone) }}" class="mt-2 flex items-center gap-2 hover:text-stone-900"><x-icon name="phone" class="size-4 text-stone-400" />{{ $order->phone }}</a>
                    @endif
                    @if (filled($order->email))
                        <a href="mailto:{{ $order->email }}" class="flex items-center gap-2 break-all hover:text-stone-900"><x-icon name="mail" class="size-4 shrink-0 text-stone-400" />{{ $order->email }}</a>
                    @endif
                </address>
                <p class="mt-3 border-t border-stone-100 pt-3 text-xs text-stone-500">
                    @if ($order->user)
                        Account: <span class="font-medium text-stone-700">{{ $order->user->name }}</span> ({{ $order->user->email }})
                    @else
                        The customer's account no longer exists.
                    @endif
                </p>
            </section>

            {{-- Payment --}}
            <section aria-labelledby="order-payment" class="card p-5">
                <h2 id="order-payment" class="flex items-center gap-2 text-base font-semibold text-stone-900"><x-icon name="credit-card" class="size-5 text-stone-400" /> Payment</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-stone-600">Method</dt>
                        <dd class="text-stone-900">{{ $paymentMethods[$order->payment_method] ?? ucfirst((string) $order->payment_method) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-stone-600">Status</dt>
                        <dd><x-admin.status :value="$order->payment_status" /></dd>
                    </div>
                </dl>
            </section>
        </div>
    </div>
@endsection
