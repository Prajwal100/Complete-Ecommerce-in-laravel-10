@extends('user.layouts.master')

@section('title', 'My orders | '.config('app.name'))
@section('account-title', 'Orders')

@section('main-content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 class="section-title">Orders</h2>
            @if ($orders->total())
                <p class="mt-1 text-sm text-stone-500">{{ $orders->total() }} {{ \Illuminate\Support\Str::plural('order', $orders->total()) }}</p>
            @endif
        </div>
        <a href="{{ route('order.track') }}" class="btn-secondary"><x-icon name="truck" class="size-4" />Track an order</a>
    </div>

    @if ($orders->isEmpty())
        <div class="card mt-6">
            <x-shop.empty-state icon="bag" title="No orders yet" action="Start shopping" :action-url="route('product-grids')">
                When you place an order it will show up here.
            </x-shop.empty-state>
        </div>
    @else
        <div class="card mt-6 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">Your orders, newest first</caption>
                <thead class="border-b border-stone-200 text-xs font-semibold tracking-wide text-stone-500 uppercase">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-semibold sm:px-5">Order</th>
                        <th scope="col" class="hidden px-4 py-3 font-semibold sm:table-cell">Date</th>
                        <th scope="col" class="px-2 py-3 font-semibold sm:px-4">Status</th>
                        <th scope="col" class="py-3 pr-4 pl-2 text-right font-semibold sm:px-4">Total</th>
                        <th scope="col" class="hidden px-4 py-3 sm:table-cell sm:px-5"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    @foreach ($orders as $order)
                        <tr>
                            <td class="px-4 py-4 sm:px-5">
                                <a href="{{ route('user.order.show', $order->id) }}" class="font-semibold whitespace-nowrap text-stone-900 underline decoration-stone-300 underline-offset-4 hover:decoration-stone-900 sm:no-underline">{{ $order->order_number }}</a>
                                <p class="mt-0.5 text-stone-500 sm:hidden">{{ $order->created_at->format('M j, Y') }}</p>
                                <p class="mt-0.5 text-stone-500">{{ $order->quantity }} {{ \Illuminate\Support\Str::plural('item', (int) $order->quantity) }}</p>
                            </td>
                            <td class="hidden px-4 py-4 whitespace-nowrap text-stone-600 sm:table-cell">
                                <time datetime="{{ $order->created_at->toDateString() }}">{{ $order->created_at->format('M j, Y') }}</time>
                            </td>
                            <td class="px-2 py-4 sm:px-4">@include('user.partials.order-status', ['status' => $order->status])</td>
                            <td class="py-4 pr-4 pl-2 text-right font-semibold sm:px-4 whitespace-nowrap text-stone-900">${{ number_format((float) $order->total_amount, 2) }}</td>
                            {{-- On phones the order number links to the order, which has the same actions. --}}
                            <td class="hidden px-4 py-4 sm:table-cell sm:px-5">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('user.order.show', $order->id) }}" class="btn-secondary">View<span class="sr-only"> order {{ $order->order_number }}</span></a>
                                    @include('user.partials.order-delete', ['order' => $order, 'iconOnly' => true, 'buttonClass' => 'grid size-9 place-items-center rounded-full text-stone-500 transition hover:bg-red-50 hover:text-red-700'])
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            {{ $orders->links('frontend.partials.pagination') }}
        </div>
    @endif
@endsection
