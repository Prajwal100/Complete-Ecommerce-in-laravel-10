@extends('backend.layouts.master')

@section('title', 'Orders')

@section('main-content')
    <x-admin.page-header title="Orders" :subtitle="number_format($orders->total()).' '.\Illuminate\Support\Str::plural('order', $orders->total())" />

    <x-admin.table :paginator="$orders">
        <x-slot:toolbar>
            <x-admin.search placeholder="Order number, name or email">
                <x-admin.filter name="status" label="Any status" :options="['new' => 'New', 'process' => 'Processing', 'delivered' => 'Delivered', 'cancel' => 'Cancelled']" />
                <x-admin.filter name="payment" label="Any payment" :options="['paid' => 'Paid', 'unpaid' => 'Unpaid']" />
            </x-admin.search>
        </x-slot:toolbar>

        <thead>
            <tr>
                <th>Order</th>
                <th>Customer</th>
                <th class="text-right">Items</th>
                <th class="text-right">Total</th>
                <th>Payment</th>
                <th>Status</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td class="whitespace-nowrap">
                        <a href="{{ route('order.show', $order->id) }}" class="font-medium text-stone-900 hover:underline">{{ $order->order_number }}</a>
                        <span class="block text-xs text-stone-500">{{ $order->created_at?->format('M j, Y g:i a') }}</span>
                    </td>
                    <td>
                        <span class="block font-medium text-stone-800">{{ $order->first_name }} {{ $order->last_name }}</span>
                        <span class="block max-w-56 truncate text-xs text-stone-500">{{ $order->email }}</span>
                    </td>
                    <td class="text-right">{{ $order->quantity }}</td>
                    <td class="text-right whitespace-nowrap">
                        <span class="font-medium text-stone-900">${{ number_format((float) $order->total_amount, 2) }}</span>
                        @if ((float) $order->shipping_charge > 0)
                            <span class="block text-xs text-stone-500">incl. ${{ number_format((float) $order->shipping_charge, 2) }} shipping</span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap">
                        <x-admin.status :value="$order->payment_status" />
                        <span class="block pt-1 text-xs text-stone-500">{{ ['cod' => 'Cash on delivery', 'paypal' => 'PayPal'][$order->payment_method] ?? ucfirst((string) $order->payment_method) }}</span>
                    </td>
                    <td><x-admin.status :value="$order->status" /></td>
                    <td>
                        <x-admin.actions :label="'order '.$order->order_number"
                            :show="route('order.show', $order->id)"
                            :edit="route('order.edit', $order->id)"
                            :delete="route('order.destroy', $order->id)"
                            confirm="Delete this order? This cannot be undone." />
                    </td>
                </tr>
            @empty
                <x-admin.empty title="No orders yet" :colspan="7">Orders show up here as soon as customers check out.</x-admin.empty>
            @endforelse
        </tbody>
    </x-admin.table>
@endsection
