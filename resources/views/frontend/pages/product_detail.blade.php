@extends('frontend.layouts.master')

@php
    $product = $product_detail;
    $photos = array_values(array_filter(array_map('trim', explode(',', (string) $product->photo))));
    $sizes = $product->sizeOptions();
    $reviews = $product->getReview;
    $rating = $reviews->count() ? round($reviews->avg('rate'), 1) : 0;
    $summaryText = \Illuminate\Support\Str::limit(trim(strip_tags(html_entity_decode((string) $product->summary))), 160);
    $related = $product->rel_prods->where('id', '!=', $product->id)->take(4)->load('cat_info');
    $listen = $shopSettings && $shopSettings->listenButtonActive() && filled($shopSettings->nepvox_voice_id);
    $inStock = $product->stock > 0;
@endphp

@section('title', $product->title.' | '.config('app.name'))

@section('meta')
    <meta name="description" content="{{ $summaryText }}">
    <link rel="canonical" href="{{ route('product-detail', $product->slug) }}">
    <meta property="og:type" content="product">
    <meta property="og:url" content="{{ route('product-detail', $product->slug) }}">
    <meta property="og:title" content="{{ $product->title }}">
    <meta property="og:description" content="{{ $summaryText }}">
    @if (isset($photos[0]))
        <meta property="og:image" content="{{ url($photos[0]) }}">
    @endif
@endsection

@section('main-content')
    <div class="container-shop py-6 sm:py-10">
        <nav aria-label="Breadcrumb" class="mb-6">
            <ol class="flex flex-wrap items-center gap-1.5 text-xs text-stone-500">
                <li><a href="{{ route('home') }}" class="hover:text-stone-900">Home</a></li>
                <li class="flex items-center gap-1.5"><x-icon name="chevron-right" class="size-3" /><a href="{{ route('product-grids') }}" class="hover:text-stone-900">Shop</a></li>
                @if ($product->cat_info)
                    <li class="flex items-center gap-1.5"><x-icon name="chevron-right" class="size-3" /><a href="{{ route('product-cat', $product->cat_info->slug) }}" class="hover:text-stone-900">{{ $product->cat_info->title }}</a></li>
                @endif
                <li class="flex items-center gap-1.5"><x-icon name="chevron-right" class="size-3" /><span aria-current="page" class="text-stone-700">{{ $product->title }}</span></li>
            </ol>
        </nav>

        <div class="grid gap-10 lg:grid-cols-2 lg:gap-16">
            {{-- Gallery --}}
            <div x-data="gallery({{ max(count($photos), 1) }})" class="lg:sticky lg:top-28 lg:self-start">
                <div class="relative aspect-[4/5] overflow-hidden rounded-3xl bg-stone-100">
                    @foreach ($photos as $photo)
                        <img src="{{ $photo }}" alt="{{ $product->title }}{{ count($photos) > 1 ? ', photo '.$loop->iteration : '' }}" x-show="active === {{ $loop->index }}" @if (! $loop->first) x-cloak loading="lazy" @endif class="size-full object-cover">
                    @endforeach
                    @if (count($photos) > 1)
                        <button type="button" @click="show(active - 1)" class="absolute top-1/2 left-3 grid size-10 -translate-y-1/2 place-items-center rounded-full bg-white/90 shadow-sm hover:bg-white" aria-label="Previous photo"><x-icon name="chevron-left" class="size-4" /></button>
                        <button type="button" @click="show(active + 1)" class="absolute top-1/2 right-3 grid size-10 -translate-y-1/2 place-items-center rounded-full bg-white/90 shadow-sm hover:bg-white" aria-label="Next photo"><x-icon name="chevron-right" class="size-4" /></button>
                    @endif
                </div>
                @if (count($photos) > 1)
                    <div class="mt-4 grid grid-cols-5 gap-3">
                        @foreach ($photos as $photo)
                            <button type="button" @click="show({{ $loop->index }})" class="aspect-square overflow-hidden rounded-xl bg-stone-100 ring-offset-2 transition" :class="active === {{ $loop->index }} ? 'ring-2 ring-stone-900' : 'opacity-70 hover:opacity-100'" aria-label="Show photo {{ $loop->iteration }}">
                                <img src="{{ $photo }}" alt="" loading="lazy" class="size-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Details --}}
            <div>
                @if ($product->brand)
                    <a href="{{ route('product-brand', $product->brand->slug) }}" class="eyebrow hover:text-stone-900">{{ $product->brand->title }}</a>
                @endif
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-stone-900 sm:text-4xl">{{ $product->title }}</h1>

                <div class="mt-4 flex flex-wrap items-center gap-4">
                    <x-shop.price :product="$product" size="lg" />
                    @if ((int) $product->discount > 0)
                        <span class="rounded-full bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700">Save {{ (int) $product->discount }}%</span>
                    @endif
                </div>

                <a href="#reviews" class="mt-3 inline-flex items-center gap-2 text-sm text-stone-600 hover:text-stone-900">
                    <span class="flex" aria-hidden="true">
                        @for ($i = 1; $i <= 5; $i++)
                            <x-icon name="star" class="size-4 {{ $i <= round($rating) ? 'fill-amber-400 text-amber-400' : 'text-stone-300' }}" />
                        @endfor
                    </span>
                    <span>{{ $reviews->count() ? $rating.' out of 5 · '.$reviews->count().' '.\Illuminate\Support\Str::plural('review', $reviews->count()) : 'No reviews yet' }}</span>
                </a>

                @if ($product->summary)
                    <div class="prose-shop mt-6">{!! $product->summary !!}</div>
                @endif

                @if ($listen)
                    <div x-data="listenButton(@js(route('product.audio', $product->slug)))" class="mt-6 rounded-2xl border border-stone-200 p-4">
                        <div class="flex flex-wrap items-center gap-3">
                            <button type="button" id="listen-btn" data-url="{{ route('product.audio', $product->slug) }}" @click="play()" :disabled="state === 'loading'" class="btn-secondary">
                                <x-icon name="speaker" class="size-4" />
                                <span x-text="state === 'loading' ? 'Preparing audio…' : 'Listen to this product'">Listen to this product</span>
                            </button>
                            <small class="text-xs text-stone-500">Audio by <a href="https://nepvox.com/text-to-speech" target="_blank" rel="sponsored nofollow noopener">Nepvox AI</a></small>
                        </div>
                        <audio x-ref="audio" x-show="audioUrl" x-cloak :src="audioUrl" controls preload="none" class="mt-3 w-full"></audio>
                        <p x-show="state === 'error'" x-cloak x-text="message" class="mt-2 text-sm text-red-600" role="alert"></p>
                    </div>
                @endif

                <form action="{{ route('single-add-to-cart') }}" method="POST" class="mt-8 space-y-6 border-t border-stone-200 pt-8">
                    @csrf
                    <input type="hidden" name="slug" value="{{ $product->slug }}">

                    @if (count($sizes) > 0)
                        <fieldset>
                            <legend class="text-sm font-semibold text-stone-900">Size</legend>
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach ($sizes as $size)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="size" value="{{ $size }}" required class="peer sr-only" @checked(old('size') === $size || count($sizes) === 1)>
                                        <span class="grid h-11 min-w-11 place-items-center rounded-full border border-stone-300 px-4 text-sm font-medium text-stone-700 transition peer-checked:border-stone-900 peer-checked:bg-ink peer-checked:text-white peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-500 hover:border-stone-900">{{ $size }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('size')<p class="input-error">{{ $message }}</p>@enderror
                        </fieldset>
                    @endif

                    <div class="flex flex-wrap items-end gap-3">
                        <div>
                            <label for="quantity" class="label">Quantity</label>
                            <div x-data="quantity(1, 1, {{ max(1, min(1000, (int) $product->stock)) }})" class="flex h-12 items-center rounded-full border border-stone-300">
                                <button type="button" @click="dec()" :disabled="value <= min" class="grid size-12 place-items-center rounded-full text-lg text-stone-600 hover:text-stone-900 disabled:opacity-30" aria-label="Decrease quantity">&minus;</button>
                                <input id="quantity" type="number" name="quant[1]" x-model.number="value" min="1" max="{{ max(1, min(1000, (int) $product->stock)) }}" inputmode="numeric" class="w-12 border-0 p-0 text-center text-sm font-semibold [appearance:textfield] focus:ring-0 [&::-webkit-inner-spin-button]:appearance-none" value="1">
                                <button type="button" @click="inc()" :disabled="value >= max" class="grid size-12 place-items-center rounded-full text-lg text-stone-600 hover:text-stone-900 disabled:opacity-30" aria-label="Increase quantity">+</button>
                            </div>
                            @error('quant.1')<p class="input-error">{{ $message }}</p>@enderror
                        </div>
                        <button type="submit" class="btn-primary btn-lg h-12 flex-1" @disabled(! $inStock)>{{ $inStock ? 'Add to cart' : 'Sold out' }}</button>
                        <a href="{{ route('add-to-wishlist', $product->slug) }}" class="btn-secondary grid size-12 place-items-center p-0" aria-label="Add to wishlist"><x-icon name="heart" /></a>
                    </div>
                </form>

                <dl class="mt-8 grid grid-cols-2 gap-4 rounded-2xl bg-stone-50 p-5 text-sm">
                    <div>
                        <dt class="text-stone-500">Availability</dt>
                        <dd class="mt-0.5 font-medium {{ $inStock ? 'text-emerald-700' : 'text-red-700' }}">{{ $inStock ? ($product->stock <= 5 ? 'Only '.$product->stock.' left' : 'In stock') : 'Out of stock' }}</dd>
                    </div>
                    @if ($product->cat_info)
                        <div>
                            <dt class="text-stone-500">Category</dt>
                            <dd class="mt-0.5 font-medium">
                                <a href="{{ route('product-cat', $product->cat_info->slug) }}" class="hover:underline">{{ $product->cat_info->title }}</a>
                                @if ($product->sub_cat_info)
                                    / <a href="{{ route('product-sub-cat', [$product->cat_info->slug, $product->sub_cat_info->slug]) }}" class="hover:underline">{{ $product->sub_cat_info->title }}</a>
                                @endif
                            </dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-stone-500">Payment</dt>
                        <dd class="mt-0.5 font-medium">Cash on delivery{{ Helper::paypalConfigured() ? ' or PayPal' : '' }}</dd>
                    </div>
                    <div>
                        <dt class="text-stone-500">Delivery</dt>
                        <dd class="mt-0.5 font-medium">Choose at checkout</dd>
                    </div>
                </dl>
            </div>
        </div>

        {{-- Description --}}
        @if ($product->description)
            <section class="mt-16 border-t border-stone-200 pt-12 lg:mt-24">
                <div class="grid gap-6 lg:grid-cols-[15rem_1fr] lg:gap-16">
                    <h2 class="text-xl font-semibold text-stone-900">Description</h2>
                    <div class="prose-shop max-w-3xl">{!! $product->description !!}</div>
                </div>
            </section>
        @endif

        {{-- Reviews --}}
        <section id="reviews" class="mt-16 scroll-mt-28 border-t border-stone-200 pt-12">
            <div class="grid gap-10 lg:grid-cols-[15rem_1fr] lg:gap-16">
                <div>
                    <h2 class="text-xl font-semibold text-stone-900">Reviews</h2>
                    @if ($reviews->count())
                        <p class="mt-3 text-4xl font-semibold">{{ $rating }}<span class="text-base font-normal text-stone-500"> / 5</span></p>
                        <p class="text-sm text-stone-500">Based on {{ $reviews->count() }} {{ \Illuminate\Support\Str::plural('review', $reviews->count()) }}</p>
                    @endif
                </div>

                <div class="max-w-3xl space-y-10">
                    @auth
                        <form action="{{ route('review.store', $product->slug) }}" method="POST" class="card p-6">
                            @csrf
                            <h3 class="font-semibold text-stone-900">Write a review</h3>
                            <fieldset class="mt-4">
                                <legend class="label">Your rating</legend>
                                <div class="flex flex-row-reverse justify-end gap-1">
                                    @for ($i = 5; $i >= 1; $i--)
                                        <input type="radio" id="rate-{{ $i }}" name="rate" value="{{ $i }}" class="peer sr-only" @checked((int) old('rate') === $i) required>
                                        <label for="rate-{{ $i }}" class="cursor-pointer text-stone-300 transition peer-checked:text-amber-400 hover:text-amber-400" title="{{ $i }} {{ \Illuminate\Support\Str::plural('star', $i) }}">
                                            <x-icon name="star" class="size-7 fill-current" /><span class="sr-only">{{ $i }} {{ \Illuminate\Support\Str::plural('star', $i) }}</span>
                                        </label>
                                    @endfor
                                </div>
                                @error('rate')<p class="input-error">{{ $message }}</p>@enderror
                            </fieldset>
                            <div class="mt-4">
                                <label for="review" class="label">Your review</label>
                                <textarea id="review" name="review" rows="4" class="input" maxlength="2000">{{ old('review') }}</textarea>
                                @error('review')<p class="input-error">{{ $message }}</p>@enderror
                            </div>
                            <button type="submit" class="btn-primary mt-4">Submit review</button>
                        </form>
                    @else
                        <div class="rounded-2xl bg-stone-50 p-6 text-sm text-stone-600">
                            <a href="{{ route('login.form') }}" class="link">Sign in</a> or <a href="{{ route('register.form') }}" class="link">create an account</a> to write a review.
                        </div>
                    @endauth

                    @forelse ($reviews as $review)
                        <article class="border-b border-stone-100 pb-8 last:border-0">
                            <div class="flex items-center gap-3">
                                <span class="grid size-10 place-items-center rounded-full bg-stone-100 text-sm font-semibold text-stone-600">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($review->user_info?->name ?? '?', 0, 1)) }}</span>
                                <div>
                                    <p class="text-sm font-medium text-stone-900">{{ $review->user_info?->name ?? 'Customer' }}</p>
                                    <p class="text-xs text-stone-500"><time datetime="{{ $review->created_at?->toDateString() }}">{{ $review->created_at?->format('M j, Y') }}</time></p>
                                </div>
                                <span class="ml-auto flex" aria-label="{{ $review->rate }} out of 5 stars">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <x-icon name="star" class="size-4 {{ $i <= $review->rate ? 'fill-amber-400 text-amber-400' : 'text-stone-300' }}" />
                                    @endfor
                                </span>
                            </div>
                            @if ($review->review)
                                <p class="mt-3 text-sm leading-6 text-stone-600">{{ $review->review }}</p>
                            @endif
                        </article>
                    @empty
                        <p class="text-sm text-stone-500">No reviews yet. Be the first to share what you think.</p>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- Related --}}
        @if ($related->isNotEmpty())
            <section class="mt-16 border-t border-stone-200 pt-12">
                <h2 class="section-title">You may also like</h2>
                <div class="mt-8 grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 lg:grid-cols-4">
                    @foreach ($related as $item)
                        <x-shop.product-card :product="$item" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
