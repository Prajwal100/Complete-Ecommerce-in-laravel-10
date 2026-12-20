@extends('backend.layouts.master')

@section('title', 'Update order '.$order->order_number)

@section('main-content')
    <x-admin.page-header :title="'Order '.$order->order_number" subtitle="Update the order status" :back="route('order.show', $order->id)">
        <x-slot:actions>
            <a href="{{ route('order.show', $order->id) }}" class="btn-secondary rounded-lg"><x-icon name="eye" class="size-4" /> View order</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-admin.form-section title="Status" class="min-w-0 lg:col-span-2">
            @include('backend.order.status-form')
        </x-admin.form-section>

        <x-admin.form-section title="Summary">
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-stone-600">Customer</dt><dd class="text-right text-stone-900">{{ $order->first_name }} {{ $order->last_name }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-stone-600">Items</dt><dd class="text-stone-900">{{ $order->quantity }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-stone-600">Total</dt><dd class="font-medium text-stone-900">${{ number_format((float) $order->total_amount, 2) }}</dd></div>
                <div class="flex items-center justify-between gap-4"><dt class="text-stone-600">Current status</dt><dd><x-admin.status :value="$order->status" /></dd></div>
                <div class="flex items-center justify-between gap-4"><dt class="text-stone-600">Payment</dt><dd><x-admin.status :value="$order->payment_status" /></dd></div>
            </dl>
        </x-admin.form-section>
    </div>
@endsection
