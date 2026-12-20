<footer class="mt-auto border-t border-stone-200 bg-white">
    <div class="container-shop grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-12">
        <div class="lg:col-span-5">
            <a href="{{ route('home') }}" class="inline-block" aria-label="{{ config('app.name') }} home">
                @if ($shopSettings?->logo)
                    <img src="{{ $shopSettings->logo }}" alt="{{ config('app.name') }}" class="h-8 w-auto">
                @else
                    <span class="text-xl font-bold tracking-tight">{{ config('app.name') }}</span>
                @endif
            </a>
            @if ($shopSettings?->short_des)
                <p class="mt-4 max-w-sm text-sm leading-6 text-stone-600">{{ \Illuminate\Support\Str::limit(strip_tags($shopSettings->short_des), 220) }}</p>
            @endif
        </div>

        <div class="lg:col-span-2">
            <h2 class="text-sm font-semibold text-stone-900">Shop</h2>
            <ul class="mt-4 space-y-2.5 text-sm text-stone-600">
                <li><a href="{{ route('product-grids') }}" class="hover:text-stone-900">All products</a></li>
                @foreach ($menuCategories->take(4) as $category)
                    <li><a href="{{ route('product-cat', $category->slug) }}" class="hover:text-stone-900">{{ $category->title }}</a></li>
                @endforeach
            </ul>
        </div>

        <div class="lg:col-span-2">
            <h2 class="text-sm font-semibold text-stone-900">Help</h2>
            <ul class="mt-4 space-y-2.5 text-sm text-stone-600">
                <li><a href="{{ route('order.track') }}" class="hover:text-stone-900">Track your order</a></li>
                <li><a href="{{ route('contact') }}" class="hover:text-stone-900">Contact us</a></li>
                <li><a href="{{ route('about-us') }}" class="hover:text-stone-900">About us</a></li>
                <li><a href="{{ route('blog') }}" class="hover:text-stone-900">Blog</a></li>
            </ul>
        </div>

        <div class="lg:col-span-3">
            <h2 class="text-sm font-semibold text-stone-900">Get in touch</h2>
            <ul class="mt-4 space-y-3 text-sm text-stone-600">
                @if ($shopSettings?->address)
                    <li class="flex gap-2.5"><x-icon name="map-pin" class="mt-0.5 size-4 shrink-0" />{{ $shopSettings->address }}</li>
                @endif
                @if ($shopSettings?->email)
                    <li class="flex gap-2.5"><x-icon name="mail" class="mt-0.5 size-4 shrink-0" /><a href="mailto:{{ $shopSettings->email }}" class="hover:text-stone-900">{{ $shopSettings->email }}</a></li>
                @endif
                @if ($shopSettings?->phone)
                    <li class="flex gap-2.5"><x-icon name="phone" class="mt-0.5 size-4 shrink-0" /><a href="tel:{{ preg_replace('/[^0-9+]/', '', $shopSettings->phone) }}" class="hover:text-stone-900">{{ $shopSettings->phone }}</a></li>
                @endif
            </ul>
        </div>
    </div>

    <div class="border-t border-stone-200">
        <div class="container-shop flex flex-col gap-3 py-6 text-xs text-stone-500 sm:flex-row sm:items-center sm:justify-between">
            <div class="space-y-1">
                <p>&copy; {{ date('Y') }} {{ config('app.name') }}. Shop template by <a href="https://github.com/Prajwal100" target="_blank" class="hover:text-stone-900">Prajwal Rai</a>.</p>
                @if ($shopSettings && $shopSettings->show_powered_by)
                    {{-- Visible sponsor credit. Shop owners can turn it off in Admin > Settings. --}}
                    <p class="powered-by">
                        @if ($shopSettings->listenButtonActive())
                            Product audio powered by <a href="https://nepvox.com/text-to-speech" target="_blank" rel="sponsored nofollow noopener">Nepvox AI</a>
                        @else
                            Free shop template sponsored by <a href="https://nepvox.com/" target="_blank" rel="sponsored nofollow noopener">Nepvox AI</a>
                        @endif
                    </p>
                @endif
            </div>
            <p class="flex items-center gap-2">
                <x-icon name="lock" class="size-4" />
                Secure checkout: cash on delivery{{ Helper::paypalConfigured() ? ' or PayPal' : '' }}
            </p>
        </div>
    </div>
</footer>
