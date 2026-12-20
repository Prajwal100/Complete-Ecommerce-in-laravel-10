@extends('frontend.layouts.master')
@section('title', config('app.name').' | Home')

@section('main-content')
    {{-- Hero --}}
    @if ($banners->isNotEmpty())
        <section class="container-shop pt-6" aria-roledescription="carousel" aria-label="Highlights">
            <div x-data="slider({{ $banners->count() }})" @mouseenter="stop()" @mouseleave="start()" class="relative overflow-hidden rounded-3xl bg-stone-100">
                @foreach ($banners as $banner)
                    @php $text = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode((string) $banner->description)))); @endphp
                    <div x-show="active === {{ $loop->index }}" @if (! $loop->first) x-cloak @endif
                         x-transition:enter="transition duration-700" x-transition:enter-start="opacity-0" x-transition:leave="absolute inset-0 transition duration-700" x-transition:leave-end="opacity-0"
                         class="grid min-h-[26rem] items-center md:min-h-[32rem] md:grid-cols-2" aria-roledescription="slide" aria-label="{{ $loop->iteration }} of {{ $loop->count }}">
                        <div class="order-2 px-6 pb-16 sm:px-12 md:order-1 md:py-16 lg:px-16">
                            <p class="eyebrow">New season</p>
                            <h1 class="mt-3 text-4xl font-semibold tracking-tight text-stone-900 sm:text-5xl lg:text-6xl">{{ $banner->title }}</h1>
                            @if ($text)
                                <p class="mt-4 max-w-md text-lg text-stone-600">{{ \Illuminate\Support\Str::limit($text, 140) }}</p>
                            @endif
                            <div class="mt-8 flex flex-wrap gap-3">
                                <a href="{{ route('product-grids') }}" class="btn-primary btn-lg">Shop now <x-icon name="arrow-right" class="size-4" /></a>
                                @if ($category_lists->isNotEmpty())
                                    <a href="{{ route('product-cat', $category_lists->first()->slug) }}" class="btn-secondary btn-lg">{{ $category_lists->first()->title }}</a>
                                @endif
                            </div>
                        </div>
                        <div class="order-1 h-64 sm:h-80 md:order-2 md:h-full">
                            <img src="{{ $banner->photo }}" alt="" class="size-full object-cover object-right mix-blend-multiply" @if (! $loop->first) loading="lazy" @endif>
                        </div>
                    </div>
                @endforeach

                @if ($banners->count() > 1)
                    <div class="absolute right-6 bottom-6 hidden items-center gap-2 sm:flex">
                        <button type="button" @click="prev()" class="grid size-10 place-items-center rounded-full bg-white text-stone-700 shadow-sm hover:text-stone-900" aria-label="Previous slide"><x-icon name="chevron-left" class="size-4" /></button>
                        <button type="button" @click="next()" class="grid size-10 place-items-center rounded-full bg-white text-stone-700 shadow-sm hover:text-stone-900" aria-label="Next slide"><x-icon name="chevron-right" class="size-4" /></button>
                    </div>
                    <div class="absolute bottom-7 left-6 flex gap-2 sm:left-12 lg:left-16">
                        @foreach ($banners as $banner)
                            <button type="button" @click="go({{ $loop->index }})" class="h-1.5 rounded-full transition-all" :class="active === {{ $loop->index }} ? 'w-8 bg-stone-900' : 'w-3 bg-stone-300'" aria-label="Go to slide {{ $loop->iteration }}"></button>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- Shop by category --}}
    @if ($category_lists->isNotEmpty())
        <section class="container-shop py-16 sm:py-20">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <p class="eyebrow">Collections</p>
                    <h2 class="section-title mt-2">Shop by category</h2>
                </div>
                <a href="{{ route('product-grids') }}" class="link hidden text-sm sm:inline">View all products</a>
            </div>
            <div class="mt-8 grid grid-cols-2 gap-4 sm:gap-6 {{ [1 => 'lg:grid-cols-2', 2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3'][$category_lists->count()] ?? 'lg:grid-cols-4' }}">
                @foreach ($category_lists->take(4) as $category)
                    <a href="{{ route('product-cat', $category->slug) }}" class="group relative overflow-hidden rounded-2xl bg-stone-100 {{ $loop->first && $category_lists->count() === 3 ? 'col-span-2 lg:col-span-1' : '' }}">
                        <div class="aspect-[4/3] sm:aspect-[5/4]">
                            @if ($category->photo)
                                <img src="{{ $category->photo }}" alt="" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105">
                            @endif
                        </div>
                        <div class="absolute inset-0 bg-gradient-to-t from-stone-900/60 via-stone-900/0"></div>
                        <div class="absolute inset-x-0 bottom-0 flex items-center justify-between p-5 text-white">
                            <span class="text-lg font-semibold">{{ $category->title }}</span>
                            <span class="grid size-9 place-items-center rounded-full bg-white/20 backdrop-blur transition group-hover:bg-white group-hover:text-stone-900"><x-icon name="arrow-right" class="size-4" /></span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- New arrivals --}}
    @if ($product_lists->isNotEmpty())
        <section class="container-shop pb-16 sm:pb-20">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <p class="eyebrow">Just in</p>
                    <h2 class="section-title mt-2">New arrivals</h2>
                </div>
                <a href="{{ route('product-grids') }}" class="link text-sm">Shop all</a>
            </div>
            <div class="mt-8 grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 lg:grid-cols-4">
                @foreach ($product_lists as $product)
                    <x-shop.product-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- Featured --}}
    @if ($featured->isNotEmpty())
        <section class="bg-stone-50 py-16 sm:py-20">
            <div class="container-shop">
                <p class="eyebrow">Editor's pick</p>
                <h2 class="section-title mt-2">Featured</h2>
                <div class="mt-8 grid gap-6 md:grid-cols-2">
                    @foreach ($featured as $product)
                        @php $photo = \Illuminate\Support\Str::before($product->photo, ','); @endphp
                        <a href="{{ route('product-detail', $product->slug) }}" class="group grid overflow-hidden rounded-2xl bg-white sm:grid-cols-2">
                            <div class="aspect-[4/3] overflow-hidden bg-stone-100 sm:aspect-auto">
                                <img src="{{ $photo }}" alt="" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105">
                            </div>
                            <div class="flex flex-col justify-center p-6 sm:p-8">
                                @if ($product->cat_info)
                                    <p class="text-xs text-stone-500">{{ $product->cat_info->title }}</p>
                                @endif
                                <h3 class="mt-1 text-xl font-semibold text-stone-900">{{ $product->title }}</h3>
                                <x-shop.price :product="$product" class="mt-2" />
                                @if ($product->summary)
                                    <p class="mt-3 line-clamp-2 text-sm text-stone-600">{{ strip_tags(html_entity_decode($product->summary)) }}</p>
                                @endif
                                <span class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-stone-900">Shop now <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-1" /></span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Why shop with us --}}
    <section class="container-shop py-14">
        <ul class="grid gap-6 sm:grid-cols-3">
            <li class="flex items-start gap-4">
                <span class="grid size-11 shrink-0 place-items-center rounded-full bg-stone-100"><x-icon name="cash" /></span>
                <div><p class="font-semibold text-stone-900">Cash on delivery</p><p class="text-sm text-stone-600">Pay when your order arrives{{ Helper::paypalConfigured() ? ', or online with PayPal' : '' }}.</p></div>
            </li>
            <li class="flex items-start gap-4">
                <span class="grid size-11 shrink-0 place-items-center rounded-full bg-stone-100"><x-icon name="truck" /></span>
                <div><p class="font-semibold text-stone-900">Order tracking</p><p class="text-sm text-stone-600">Follow your order from your account at any time.</p></div>
            </li>
            <li class="flex items-start gap-4">
                <span class="grid size-11 shrink-0 place-items-center rounded-full bg-stone-100"><x-icon name="lock" /></span>
                <div><p class="font-semibold text-stone-900">Secure checkout</p><p class="text-sm text-stone-600">Your account and payment details stay protected.</p></div>
            </li>
        </ul>
    </section>

    {{-- From the blog --}}
    @if ($posts->isNotEmpty())
        <section class="container-shop border-t border-stone-200 py-16 sm:py-20">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <p class="eyebrow">Journal</p>
                    <h2 class="section-title mt-2">From the blog</h2>
                </div>
                <a href="{{ route('blog') }}" class="link text-sm">All posts</a>
            </div>
            <div class="mt-8 grid gap-8 md:grid-cols-3">
                @foreach ($posts as $post)
                    @include('frontend.partials.post-card', ['post' => $post])
                @endforeach
            </div>
        </section>
    @endif

    @include('frontend.layouts.newsletter')
@endsection
