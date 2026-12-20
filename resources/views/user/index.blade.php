@extends('user.layouts.master')

@php
    $user = auth()->user();
    $firstName = \Illuminate\Support\Str::before(trim($user->name), ' ') ?: $user->name;
    $recentOrders = \App\Models\Order::where('user_id', $user->id)->latest('id')->take(3)->get();
    $stats = [
        ['label' => 'Orders', 'icon' => 'bag', 'url' => route('user.order.index'), 'count' => \App\Models\Order::where('user_id', $user->id)->count()],
        ['label' => 'Reviews', 'icon' => 'star', 'url' => route('user.productreview.index'), 'count' => \App\Models\ProductReview::where('user_id', $user->id)->count()],
        ['label' => 'Comments', 'icon' => 'chat', 'url' => route('user.post-comment.index'), 'count' => \App\Models\PostComment::where('user_id', $user->id)->count()],
    ];
@endphp

@section('title', 'My account | '.config('app.name'))

@section('main-content')
    <div class="space-y-10">
        <section aria-labelledby="greeting">
            <h2 id="greeting" class="section-title">Hello, {{ $firstName }}</h2>
            <p class="mt-2 text-stone-600">Track your orders, manage your reviews and keep your details up to date.</p>

            <ul class="mt-6 grid gap-4 sm:grid-cols-3">
                @foreach ($stats as $stat)
                    <li>
                        <a href="{{ $stat['url'] }}" class="card group flex items-center gap-4 p-5 transition hover:border-stone-400">
                            <span class="grid size-11 shrink-0 place-items-center rounded-full bg-stone-100 text-stone-600 transition group-hover:bg-ink group-hover:text-white">
                                <x-icon :name="$stat['icon']" class="size-5" />
                            </span>
                            <span>
                                <span class="block text-2xl font-semibold tracking-tight text-stone-900">{{ $stat['count'] }}</span>
                                <span class="block text-sm text-stone-500">{{ $stat['label'] }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>

        <section aria-labelledby="recent-orders">
            <div class="flex items-end justify-between gap-4">
                <h2 id="recent-orders" class="text-lg font-semibold text-stone-900">Recent orders</h2>
                @if ($recentOrders->isNotEmpty())
                    <a href="{{ route('user.order.index') }}" class="link text-sm">View all</a>
                @endif
            </div>

            @if ($recentOrders->isEmpty())
                <div class="card mt-4">
                    <x-shop.empty-state icon="bag" title="No orders yet" action="Start shopping" :action-url="route('product-grids')" class="py-12">
                        When you place an order it will show up here.
                    </x-shop.empty-state>
                </div>
            @else
                <ul class="card mt-4 divide-y divide-stone-200">
                    @foreach ($recentOrders as $order)
                        <li class="flex flex-wrap items-center gap-x-6 gap-y-2 p-4 sm:p-5">
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('user.order.show', $order->id) }}" class="font-semibold text-stone-900 hover:underline">{{ $order->order_number }}</a>
                                <p class="text-sm text-stone-500">
                                    <time datetime="{{ $order->created_at->toDateString() }}">{{ $order->created_at->format('M j, Y') }}</time>
                                    · {{ $order->quantity }} {{ \Illuminate\Support\Str::plural('item', (int) $order->quantity) }}
                                </p>
                            </div>
                            @include('user.partials.order-status', ['status' => $order->status])
                            <p class="w-24 text-right font-semibold text-stone-900">${{ number_format((float) $order->total_amount, 2) }}</p>
                            <a href="{{ route('user.order.show', $order->id) }}" class="grid size-9 place-items-center rounded-full text-stone-500 hover:bg-stone-100 hover:text-stone-900">
                                <x-icon name="chevron-right" class="size-4" />
                                <span class="sr-only">View order {{ $order->order_number }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section aria-labelledby="shortcuts">
            <h2 id="shortcuts" class="text-lg font-semibold text-stone-900">Shortcuts</h2>
            <ul class="mt-4 grid gap-4 sm:grid-cols-3">
                <li>
                    <a href="{{ route('product-grids') }}" class="card flex h-full flex-col gap-1 p-5 transition hover:border-stone-400">
                        <x-icon name="bag" class="size-5 text-stone-500" />
                        <span class="mt-2 font-semibold text-stone-900">Continue shopping</span>
                        <span class="text-sm text-stone-500">Browse the latest products.</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('wishlist') }}" class="card flex h-full flex-col gap-1 p-5 transition hover:border-stone-400">
                        <x-icon name="heart" class="size-5 text-stone-500" />
                        <span class="mt-2 font-semibold text-stone-900">Wishlist</span>
                        <span class="text-sm text-stone-500">{{ $wishlistCount }} saved {{ \Illuminate\Support\Str::plural('item', $wishlistCount) }}.</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('user-profile') }}" class="card flex h-full flex-col gap-1 p-5 transition hover:border-stone-400">
                        <x-icon name="user" class="size-5 text-stone-500" />
                        <span class="mt-2 font-semibold text-stone-900">Edit profile</span>
                        <span class="text-sm text-stone-500">Update your name and photo.</span>
                    </a>
                </li>
            </ul>
        </section>
    </div>
@endsection
