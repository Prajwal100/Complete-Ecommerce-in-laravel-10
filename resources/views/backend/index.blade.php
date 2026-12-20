@extends('backend.layouts.master')

@section('title', 'Dashboard')

@section('main-content')
    <x-admin.page-header :title="'Welcome back, '.\Illuminate\Support\Str::before(auth()->user()->name, ' ')" subtitle="Here is how your shop is doing.">
        <x-slot:actions>
            <a href="{{ route('product.create') }}" class="btn-primary rounded-lg"><x-icon name="plus" class="size-4" /> Add product</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat label="Sales" :value="'$'.number_format($stats['revenue'], 2)" icon="cash" note="All time, paid or delivered orders" />
        <x-admin.stat label="Orders" :value="number_format($stats['orders'])" icon="bag" :href="route('order.index')"
            :note="$stats['newOrders'] ? $stats['newOrders'].' new, waiting for you' : 'No new orders'" />
        <x-admin.stat label="Active products" :value="number_format($stats['products'])" icon="cube" :href="route('product.index')"
            :note="$stats['lowStock'] ? $stats['lowStock'].' low on stock' : 'Stock looks fine'" />
        <x-admin.stat label="Customers" :value="number_format($stats['customers'])" icon="users" :href="route('users.index')"
            :note="$stats['newCustomers'].' joined in the last 30 days'" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card p-5 min-w-0 lg:col-span-2" aria-labelledby="sales-title">
            <div class="flex items-baseline justify-between gap-4">
                <h2 id="sales-title" class="text-base font-semibold text-stone-900">Sales, last 12 months</h2>
                <p class="text-sm text-stone-500">${{ number_format($monthlySales->sum(), 2) }} in total</p>
            </div>
            <div class="mt-4 h-72" x-data="chart('line', null, @js($monthlySales))">
                <canvas x-ref="canvas" role="img" aria-label="Line chart of sales per month"></canvas>
            </div>
        </section>

        <section class="card p-5" aria-labelledby="status-title">
            <h2 id="status-title" class="text-base font-semibold text-stone-900">Orders by status</h2>
            @if ($orderStatuses->sum() > 0)
                <div class="mt-4 h-72" x-data="chart('doughnut', null, @js($orderStatuses))">
                    <canvas x-ref="canvas" role="img" aria-label="Doughnut chart of orders by status"></canvas>
                </div>
            @else
                <p class="mt-10 text-center text-sm text-stone-500">No orders yet.</p>
            @endif
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="min-w-0 lg:col-span-2" aria-labelledby="recent-title">
            <div class="mb-3 flex items-baseline justify-between">
                <h2 id="recent-title" class="text-base font-semibold text-stone-900">Recent orders</h2>
                <a href="{{ route('order.index') }}" class="text-sm font-medium text-stone-600 hover:text-stone-900">View all</a>
            </div>
            <x-admin.table>
                <thead>
                    <tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @forelse ($recentOrders as $order)
                        <tr>
                            <td>
                                <a href="{{ route('order.show', $order->id) }}" class="font-medium text-stone-900 hover:underline">{{ $order->order_number }}</a>
                                <span class="block text-xs text-stone-500">{{ $order->created_at?->format('M j, Y') }}</span>
                            </td>
                            <td>{{ $order->first_name }} {{ $order->last_name }}</td>
                            <td class="whitespace-nowrap">${{ number_format($order->total_amount, 2) }}</td>
                            <td><x-admin.status :value="$order->status" /></td>
                        </tr>
                    @empty
                        <x-admin.empty title="No orders yet" :colspan="4">Orders show up here as soon as customers check out.</x-admin.empty>
                    @endforelse
                </tbody>
            </x-admin.table>
        </section>

        <section aria-labelledby="stock-title">
            <div class="mb-3 flex items-baseline justify-between">
                <h2 id="stock-title" class="text-base font-semibold text-stone-900">Low stock</h2>
                <a href="{{ route('product.index', ['stock' => 'low']) }}" class="text-sm font-medium text-stone-600 hover:text-stone-900">View all</a>
            </div>
            <div class="card divide-y divide-stone-100">
                @forelse ($lowStockProducts as $product)
                    <a href="{{ route('product.edit', $product->id) }}" class="flex items-center gap-3 p-3 hover:bg-stone-50">
                        <x-admin.thumb :src="$product->photo" size="size-10" />
                        <span class="min-w-0 flex-1 truncate text-sm font-medium text-stone-800">{{ $product->title }}</span>
                        <span @class(['badge ring-1 ring-inset', 'bg-red-50 text-red-700 ring-red-600/20' => $product->stock <= 0, 'bg-amber-50 text-amber-800 ring-amber-600/20' => $product->stock > 0])>
                            {{ $product->stock <= 0 ? 'Sold out' : $product->stock.' left' }}
                        </span>
                    </a>
                @empty
                    <p class="p-6 text-center text-sm text-stone-500">Every active product has more than 5 in stock.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
