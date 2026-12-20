@php
    $navLinks = [
        ['label' => 'Shop', 'url' => route('product-grids'), 'active' => request()->routeIs('product-grids', 'product-lists', 'product-cat', 'product-sub-cat', 'product-brand', 'product.search', 'product-detail')],
        ['label' => 'Blog', 'url' => route('blog'), 'active' => request()->routeIs('blog*')],
        ['label' => 'About', 'url' => route('about-us'), 'active' => request()->routeIs('about-us')],
        ['label' => 'Contact', 'url' => route('contact'), 'active' => request()->routeIs('contact')],
    ];
    $dashboardUrl = auth()->check() ? route(auth()->user()->role === 'admin' ? 'admin' : 'user') : null;
@endphp

<header x-data="{ menu: false, search: false }" @keydown.escape.window="menu = false; search = false" class="sticky top-0 z-40 border-b border-stone-200 bg-white">
    {{-- Top bar --}}
    <div class="hidden bg-ink text-xs text-stone-300 sm:block">
        <div class="container-shop flex h-9 items-center justify-between">
            <div class="flex items-center gap-5">
                @if ($shopSettings?->phone)
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $shopSettings->phone) }}" class="flex items-center gap-1.5 hover:text-white"><x-icon name="phone" class="size-3.5" />{{ $shopSettings->phone }}</a>
                @endif
                @if ($shopSettings?->email)
                    <a href="mailto:{{ $shopSettings->email }}" class="flex items-center gap-1.5 hover:text-white"><x-icon name="mail" class="size-3.5" />{{ $shopSettings->email }}</a>
                @endif
            </div>
            <a href="{{ route('order.track') }}" class="flex items-center gap-1.5 hover:text-white"><x-icon name="truck" class="size-3.5" />Track your order</a>
        </div>
    </div>

    {{-- Main bar --}}
    <div class="container-shop flex h-16 items-center gap-4 lg:h-20">
        <button type="button" class="-ml-2 rounded-full p-2 text-stone-700 hover:bg-stone-100 lg:hidden" @click="menu = true" aria-label="Open menu">
            <x-icon name="menu" class="size-6" />
        </button>

        <a href="{{ route('home') }}" class="flex shrink-0 items-center" aria-label="{{ config('app.name') }} home">
            @if ($shopSettings?->logo)
                <img src="{{ $shopSettings->logo }}" alt="{{ config('app.name') }}" class="h-8 w-auto lg:h-9">
            @else
                <span class="text-xl font-bold tracking-tight">{{ config('app.name') }}</span>
            @endif
        </a>

        <nav class="ml-8 hidden items-center gap-1 lg:flex" aria-label="Main">
            <a href="{{ route('home') }}" class="rounded-full px-3.5 py-2 text-sm font-medium {{ request()->routeIs('home') ? 'text-stone-900' : 'text-stone-600 hover:text-stone-900' }}">Home</a>

            @if ($menuCategories->isNotEmpty())
                <div class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
                    <button type="button" @click="open = !open" :aria-expanded="open" class="flex items-center gap-1 rounded-full px-3.5 py-2 text-sm font-medium text-stone-600 hover:text-stone-900">
                        Categories <x-icon name="chevron-down" class="size-4" />
                    </button>
                    <div x-cloak x-show="open" x-transition.origin.top.left @click.outside="open = false" class="absolute left-0 top-full w-[34rem] pt-2">
                        <div class="grid grid-cols-2 gap-x-6 gap-y-5 rounded-2xl border border-stone-200 bg-white p-6 shadow-xl shadow-stone-900/5">
                            @foreach ($menuCategories as $category)
                                <div>
                                    <a href="{{ route('product-cat', $category->slug) }}" class="text-sm font-semibold text-stone-900 hover:underline">{{ $category->title }}</a>
                                    @if ($category->child_cat->isNotEmpty())
                                        <ul class="mt-2 space-y-1.5">
                                            @foreach ($category->child_cat as $child)
                                                <li><a href="{{ route('product-sub-cat', [$category->slug, $child->slug]) }}" class="text-sm text-stone-600 hover:text-stone-900">{{ $child->title }}</a></li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            @foreach ($navLinks as $link)
                <a href="{{ $link['url'] }}" class="rounded-full px-3.5 py-2 text-sm font-medium {{ $link['active'] ? 'text-stone-900' : 'text-stone-600 hover:text-stone-900' }}" @if($link['active']) aria-current="page" @endif>{{ $link['label'] }}</a>
            @endforeach
        </nav>

        <div class="ml-auto flex items-center gap-1">
            <button type="button" class="rounded-full p-2.5 text-stone-700 hover:bg-stone-100" @click="search = !search; $nextTick(() => $refs.searchInput?.focus())" aria-label="Search">
                <x-icon name="search" />
            </button>

            {{-- Account --}}
            <div class="relative" x-data="{ open: false }">
                <button type="button" class="rounded-full p-2.5 text-stone-700 hover:bg-stone-100" @click="open = !open" :aria-expanded="open" aria-label="Account">
                    <x-icon name="user" />
                </button>
                <div x-cloak x-show="open" x-transition @click.outside="open = false" class="absolute right-0 top-full mt-2 w-56 rounded-2xl border border-stone-200 bg-white p-2 text-sm shadow-xl shadow-stone-900/5">
                    @auth
                        <p class="truncate px-3 pt-2 pb-3 text-xs text-stone-500">Signed in as<br><span class="font-medium text-stone-900">{{ auth()->user()->name }}</span></p>
                        <a href="{{ $dashboardUrl }}" class="block rounded-lg px-3 py-2 hover:bg-stone-100">My account</a>
                        @unless (auth()->user()->isAdmin())
                            <a href="{{ route('user.order.index') }}" class="block rounded-lg px-3 py-2 hover:bg-stone-100">Orders</a>
                        @endunless
                        <a href="{{ route('wishlist') }}" class="block rounded-lg px-3 py-2 hover:bg-stone-100">Wishlist</a>
                        <a href="{{ route('order.track') }}" class="block rounded-lg px-3 py-2 hover:bg-stone-100">Track order</a>
                        <a href="{{ route('user.logout') }}" data-method="post" class="mt-1 block rounded-lg border-t border-stone-100 px-3 py-2 text-stone-600 hover:bg-stone-100">Sign out</a>
                    @else
                        <a href="{{ route('login.form') }}" class="btn-primary w-full">Sign in</a>
                        <a href="{{ route('register.form') }}" class="mt-2 block rounded-lg px-3 py-2 text-center hover:bg-stone-100">Create an account</a>
                    @endauth
                </div>
            </div>

            <a href="{{ route('wishlist') }}" class="relative hidden rounded-full p-2.5 text-stone-700 hover:bg-stone-100 sm:block" aria-label="Wishlist, {{ $wishlistCount }} items">
                <x-icon name="heart" />
                @if ($wishlistCount)
                    <span class="absolute top-1 right-1 grid size-4 place-items-center rounded-full bg-brand-600 text-[10px] font-semibold text-white">{{ $wishlistCount }}</span>
                @endif
            </a>

            {{-- Mini cart --}}
            <div class="relative" x-data="{ open: false }">
                <button type="button" class="relative rounded-full p-2.5 text-stone-700 hover:bg-stone-100" @click="open = !open" :aria-expanded="open" aria-label="Cart, {{ $cartCount }} items">
                    <x-icon name="bag" />
                    @if ($cartCount)
                        <span class="absolute top-1 right-1 grid size-4 place-items-center rounded-full bg-ink text-[10px] font-semibold text-white">{{ $cartCount }}</span>
                    @endif
                </button>
                <div x-cloak x-show="open" x-transition @click.outside="open = false" class="absolute right-0 top-full mt-2 w-80 rounded-2xl border border-stone-200 bg-white shadow-xl shadow-stone-900/5">
                    @if ($cartItems->isEmpty())
                        <div class="p-6 text-center text-sm text-stone-500">
                            <x-icon name="bag" class="mx-auto mb-2 size-8 text-stone-300" />
                            Your cart is empty.
                            <a href="{{ route('product-grids') }}" class="link mt-3 block">Start shopping</a>
                        </div>
                    @else
                        <ul class="max-h-80 divide-y divide-stone-100 overflow-y-auto p-2">
                            @foreach ($cartItems as $item)
                                @continue(! $item->product)
                                <li class="flex gap-3 p-2">
                                    <img src="{{ \Illuminate\Support\Str::before($item->product->photo, ',') }}" alt="" class="size-16 shrink-0 rounded-lg bg-stone-100 object-cover">
                                    <div class="min-w-0 flex-1 text-sm">
                                        <a href="{{ route('product-detail', $item->product->slug) }}" class="line-clamp-1 font-medium text-stone-900 hover:underline">{{ $item->product->title }}</a>
                                        <p class="text-stone-500">{{ $item->quantity }} &times; ${{ number_format($item->price, 2) }}@if ($item->size) &middot; Size {{ $item->size }}@endif</p>
                                    </div>
                                    <a href="{{ route('cart-delete', $item->id) }}" data-method="delete" class="self-start rounded-full p-1 text-stone-400 hover:bg-stone-100 hover:text-stone-700" aria-label="Remove {{ $item->product->title }}">
                                        <x-icon name="x" class="size-4" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        <div class="border-t border-stone-100 p-4">
                            <div class="mb-3 flex justify-between text-sm"><span class="text-stone-600">Subtotal</span><span class="font-semibold">${{ number_format($cartTotal, 2) }}</span></div>
                            <div class="grid grid-cols-2 gap-2">
                                <a href="{{ route('cart') }}" class="btn-secondary">View cart</a>
                                <a href="{{ route('checkout') }}" class="btn-primary">Checkout</a>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Search --}}
    <div x-cloak x-show="search" x-transition class="border-t border-stone-200 bg-white">
        <form action="{{ route('product.search') }}" method="GET" class="container-shop flex items-center gap-3 py-4" role="search">
            <x-icon name="search" class="size-5 text-stone-400" />
            <label for="site-search" class="sr-only">Search products</label>
            <input x-ref="searchInput" id="site-search" type="search" name="search" value="{{ request('search') }}" placeholder="Search products…" class="flex-1 border-0 bg-transparent p-0 text-base focus:ring-0">
            <button type="submit" class="btn-primary">Search</button>
        </form>
    </div>

    {{-- Mobile menu --}}
    <div x-cloak x-show="menu" class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu">
        <div x-show="menu" x-transition.opacity class="absolute inset-0 bg-stone-900/40" @click="menu = false"></div>
        <div x-show="menu" x-transition:enter="transition duration-200" x-transition:enter-start="-translate-x-full" x-transition:leave="transition duration-150" x-transition:leave-end="-translate-x-full" class="absolute inset-y-0 left-0 flex w-80 max-w-[85vw] flex-col overflow-y-auto bg-white">
            <div class="flex items-center justify-between border-b border-stone-200 p-4">
                <span class="font-semibold">Menu</span>
                <button type="button" class="rounded-full p-2 hover:bg-stone-100" @click="menu = false" aria-label="Close menu"><x-icon name="x" /></button>
            </div>
            <nav class="flex-1 p-4 text-base" aria-label="Mobile">
                <a href="{{ route('home') }}" class="block rounded-lg px-3 py-2.5 font-medium hover:bg-stone-100">Home</a>
                @foreach ($navLinks as $link)
                    <a href="{{ $link['url'] }}" class="block rounded-lg px-3 py-2.5 font-medium hover:bg-stone-100">{{ $link['label'] }}</a>
                @endforeach
                @if ($menuCategories->isNotEmpty())
                    <p class="eyebrow mt-6 mb-2 px-3">Categories</p>
                    @foreach ($menuCategories as $category)
                        <div x-data="{ open: false }">
                            <div class="flex items-center">
                                <a href="{{ route('product-cat', $category->slug) }}" class="flex-1 rounded-lg px-3 py-2.5 hover:bg-stone-100">{{ $category->title }}</a>
                                @if ($category->child_cat->isNotEmpty())
                                    <button type="button" @click="open = !open" class="rounded-lg p-2.5 hover:bg-stone-100" :aria-expanded="open" aria-label="Show {{ $category->title }} sub-categories">
                                        <x-icon name="chevron-down" class="size-4 transition" ::class="open && 'rotate-180'" />
                                    </button>
                                @endif
                            </div>
                            @if ($category->child_cat->isNotEmpty())
                                <div x-show="open" x-transition class="ml-3 border-l border-stone-200 pl-2">
                                    @foreach ($category->child_cat as $child)
                                        <a href="{{ route('product-sub-cat', [$category->slug, $child->slug]) }}" class="block rounded-lg px-3 py-2 text-sm text-stone-600 hover:bg-stone-100">{{ $child->title }}</a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                @endif
            </nav>
            <div class="border-t border-stone-200 p-4 text-sm">
                <a href="{{ route('order.track') }}" class="flex items-center gap-2 py-2"><x-icon name="truck" class="size-4" />Track your order</a>
                <a href="{{ route('wishlist') }}" class="flex items-center gap-2 py-2"><x-icon name="heart" class="size-4" />Wishlist</a>
            </div>
        </div>
    </div>
</header>
