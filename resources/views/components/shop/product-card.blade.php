@props(['product', 'layout' => 'grid'])
@php
    $photos = array_values(array_filter(array_map('trim', explode(',', (string) $product->photo))));
    $discount = (int) $product->discount;
    $badge = match (true) {
        $product->stock < 1 => ['Sold out', 'bg-stone-900 text-white'],
        $discount > 0 => ['-'.$discount.'%', 'bg-brand-600 text-white'],
        $product->condition === 'new' => ['New', 'bg-white text-stone-900'],
        $product->condition === 'hot' => ['Popular', 'bg-white text-stone-900'],
        default => null,
    };
    $needsOptions = count($product->sizeOptions()) > 1;
    $url = route('product-detail', $product->slug);
@endphp

<article {{ $attributes->class(['group relative', 'flex gap-5 sm:gap-8' => $layout === 'list']) }}>
    <div @class(['relative overflow-hidden rounded-2xl bg-stone-100', 'aspect-[4/5]' => $layout === 'grid', 'aspect-[4/5] w-36 shrink-0 sm:w-56' => $layout === 'list'])>
        <a href="{{ $url }}" tabindex="-1" aria-hidden="true">
            @if (isset($photos[0]))
                <img src="{{ $photos[0] }}" alt="" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-[1.03] {{ isset($photos[1]) ? 'group-hover:opacity-0' : '' }}">
            @endif
            @if (isset($photos[1]))
                <img src="{{ $photos[1] }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover opacity-0 transition duration-500 group-hover:opacity-100">
            @endif
        </a>
        @if ($badge)
            <span class="absolute top-3 left-3 rounded-full px-2.5 py-1 text-xs font-semibold shadow-sm {{ $badge[1] }}">{{ $badge[0] }}</span>
        @endif
        <a href="{{ route('add-to-wishlist', $product->slug) }}" class="absolute top-3 right-3 grid size-9 place-items-center rounded-full bg-white/90 text-stone-700 shadow-sm transition hover:text-brand-600 sm:opacity-0 sm:group-hover:opacity-100 sm:focus:opacity-100" aria-label="Add {{ $product->title }} to wishlist">
            <x-icon name="heart" class="size-[18px]" />
        </a>
        @if ($layout === 'grid' && $product->stock > 0)
            <div class="absolute inset-x-3 bottom-3 hidden translate-y-2 opacity-0 transition group-hover:translate-y-0 group-hover:opacity-100 sm:block">
                <a href="{{ $needsOptions ? $url : route('add-to-cart', $product->slug) }}" class="btn w-full bg-white/95 text-stone-900 shadow-sm backdrop-blur hover:bg-white">
                    {{ $needsOptions ? 'Choose size' : 'Add to cart' }}
                </a>
            </div>
        @endif
    </div>

    <div @class(['mt-3' => $layout === 'grid', 'flex flex-1 flex-col justify-center' => $layout === 'list'])>
        @if ($product->cat_info)
            <p class="text-xs text-stone-500">{{ $product->cat_info->title }}</p>
        @endif
        <h3 @class(['font-medium text-stone-900', 'mt-0.5 line-clamp-1 text-sm' => $layout === 'grid', 'mt-1 text-lg' => $layout === 'list'])>
            <a href="{{ $url }}" class="hover:underline">{{ $product->title }}</a>
        </h3>
        <x-shop.price :product="$product" :size="$layout === 'grid' ? 'sm' : 'base'" class="mt-1" />
        @if ($layout === 'list')
            @if ($product->summary)
                <p class="mt-3 line-clamp-3 text-sm leading-6 text-stone-600">{{ strip_tags(html_entity_decode($product->summary)) }}</p>
            @endif
            <div class="mt-5 flex flex-wrap gap-2">
                @if ($product->stock > 0)
                    <a href="{{ $needsOptions ? $url : route('add-to-cart', $product->slug) }}" class="btn-primary">{{ $needsOptions ? 'Choose size' : 'Add to cart' }}</a>
                @else
                    <span class="btn-secondary pointer-events-none opacity-60">Sold out</span>
                @endif
                <a href="{{ $url }}" class="btn-ghost">View details</a>
            </div>
        @endif
    </div>
</article>
