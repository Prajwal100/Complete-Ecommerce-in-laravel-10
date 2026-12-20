{{-- Shared by product-grids and product-lists: the shop, search, category and brand pages. --}}
@php
    $brands = \App\Models\Brand::where('status', 'active')->orderBy('title')->get();
    $baseUrl = url()->current();
    $viewUrl = fn ($view) => $baseUrl.'?'.http_build_query(array_merge(request()->except('page', 'view'), ['view' => $view]));
    $activeFilters = count($filters['brand']) + (int) filled($filters['min_price']) + (int) filled($filters['max_price']);
    $crumbs = ['Shop' => $currentCategory || $filters['search'] !== '' || $heading !== 'Shop' ? route('product-grids') : null];
    if ($currentCategory && $currentCategory->title !== $heading) {
        $crumbs[$currentCategory->title] = route('product-cat', $currentCategory->slug);
    }
    if ($heading !== 'Shop') {
        $crumbs[$heading] = null;
    }
@endphp

<x-shop.page-header :title="$heading" :crumbs="$crumbs" :subtitle="$products->total().' '.\Illuminate\Support\Str::plural('product', $products->total())" />

<div class="container-shop py-10" x-data="{ filters: false }">
    <div class="lg:grid lg:grid-cols-[15rem_1fr] lg:gap-10">
        {{-- Filters --}}
        <aside>
            <div x-cloak x-show="filters" x-transition.opacity class="fixed inset-0 z-40 bg-stone-900/40 lg:hidden" @click="filters = false"></div>
            <div :class="filters ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-50 w-80 max-w-[85vw] overflow-y-auto bg-white p-6 transition lg:static lg:z-auto lg:w-auto lg:max-w-none lg:translate-x-0 lg:overflow-visible lg:bg-transparent lg:p-0">
                <div class="mb-6 flex items-center justify-between lg:hidden">
                    <h2 class="text-lg font-semibold">Filters</h2>
                    <button type="button" class="rounded-full p-2 hover:bg-stone-100" @click="filters = false" aria-label="Close filters"><x-icon name="x" /></button>
                </div>

                @if ($menuCategories->isNotEmpty())
                    <section class="border-b border-stone-200 pb-6">
                        <h3 class="text-sm font-semibold text-stone-900">Categories</h3>
                        <ul class="mt-3 space-y-1 text-sm">
                            <li><a href="{{ route('product-grids') }}" @class(['block rounded-lg px-2 py-1.5', 'bg-stone-100 font-medium text-stone-900' => request()->routeIs('product-grids', 'product-lists') && ! $filters['category'], 'text-stone-600 hover:text-stone-900' => ! (request()->routeIs('product-grids', 'product-lists') && ! $filters['category'])])>All products</a></li>
                            @foreach ($menuCategories as $category)
                                @php $isCurrent = $currentCategory?->id === $category->id; @endphp
                                <li>
                                    <a href="{{ route('product-cat', $category->slug) }}" @class(['block rounded-lg px-2 py-1.5', 'bg-stone-100 font-medium text-stone-900' => $isCurrent, 'text-stone-600 hover:text-stone-900' => ! $isCurrent])>{{ $category->title }}</a>
                                    @if ($isCurrent && $category->child_cat->isNotEmpty())
                                        <ul class="mt-1 ml-3 space-y-1 border-l border-stone-200 pl-2">
                                            @foreach ($category->child_cat as $child)
                                                <li><a href="{{ route('product-sub-cat', [$category->slug, $child->slug]) }}" @class(['block rounded-lg px-2 py-1', 'font-medium text-stone-900' => request()->route('sub_slug') === $child->slug, 'text-stone-600 hover:text-stone-900' => request()->route('sub_slug') !== $child->slug])>{{ $child->title }}</a></li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <form method="GET" action="{{ $baseUrl }}" class="space-y-6 pt-6">
                    @if ($filters['search'] !== '')
                        <input type="hidden" name="search" value="{{ $filters['search'] }}">
                    @endif
                    @if (request('view'))
                        <input type="hidden" name="view" value="{{ request('view') }}">
                    @endif
                    <input type="hidden" name="sortBy" value="{{ $filters['sortBy'] }}">

                    @if ($brands->isNotEmpty())
                        <fieldset>
                            <legend class="text-sm font-semibold text-stone-900">Brands</legend>
                            <div class="mt-3 space-y-2.5">
                                @foreach ($brands as $brand)
                                    <label class="flex items-center gap-2.5 text-sm text-stone-700">
                                        <input type="checkbox" name="brand[]" value="{{ $brand->slug }}" @checked(in_array($brand->slug, $filters['brand'], true)) class="size-4 rounded border-stone-300 text-stone-900 focus:ring-stone-900">
                                        {{ $brand->title }}
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif

                    <fieldset>
                        <legend class="text-sm font-semibold text-stone-900">Price</legend>
                        <div class="mt-3 flex items-center gap-2">
                            <label class="sr-only" for="min_price">Minimum price</label>
                            <input id="min_price" type="number" name="min_price" min="0" step="1" inputmode="numeric" value="{{ $filters['min_price'] }}" placeholder="Min" class="input">
                            <span class="text-stone-400">&ndash;</span>
                            <label class="sr-only" for="max_price">Maximum price</label>
                            <input id="max_price" type="number" name="max_price" min="0" step="1" inputmode="numeric" value="{{ $filters['max_price'] }}" placeholder="Max" class="input">
                        </div>
                    </fieldset>

                    <div class="flex gap-2">
                        <button type="submit" class="btn-primary flex-1">Apply</button>
                        @if ($activeFilters)
                            <a href="{{ $baseUrl.($filters['search'] !== '' ? '?search='.urlencode($filters['search']) : '') }}" class="btn-ghost">Clear</a>
                        @endif
                    </div>
                </form>

                @if ($recent_products->isNotEmpty())
                    <section class="mt-8 hidden border-t border-stone-200 pt-6 lg:block">
                        <h3 class="text-sm font-semibold text-stone-900">Recently added</h3>
                        <ul class="mt-4 space-y-4">
                            @foreach ($recent_products as $recent)
                                <li class="flex gap-3">
                                    <a href="{{ route('product-detail', $recent->slug) }}" class="shrink-0"><img src="{{ \Illuminate\Support\Str::before($recent->photo, ',') }}" alt="" loading="lazy" class="size-14 rounded-lg bg-stone-100 object-cover"></a>
                                    <div class="min-w-0 text-sm">
                                        <a href="{{ route('product-detail', $recent->slug) }}" class="line-clamp-1 font-medium text-stone-900 hover:underline">{{ $recent->title }}</a>
                                        <x-shop.price :product="$recent" size="sm" />
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>
        </aside>

        {{-- Results --}}
        <div class="min-w-0">
            <div class="mb-6 flex flex-wrap items-center gap-3">
                <button type="button" class="btn-secondary lg:hidden" @click="filters = true">
                    <x-icon name="filter" class="size-4" /> Filters @if ($activeFilters)<span class="grid size-5 place-items-center rounded-full bg-ink text-[11px] text-white">{{ $activeFilters }}</span>@endif
                </button>

                <form method="GET" action="{{ $baseUrl }}" class="ml-auto flex items-center gap-2">
                    @foreach (request()->except('sortBy', 'page') as $key => $value)
                        @foreach ((array) $value as $item)
                            <input type="hidden" name="{{ is_array($value) ? $key.'[]' : $key }}" value="{{ $item }}">
                        @endforeach
                    @endforeach
                    <label for="sortBy" class="text-sm text-stone-500">Sort by</label>
                    <select id="sortBy" name="sortBy" onchange="this.form.submit()" class="rounded-full border-stone-300 py-2 pr-9 pl-4 text-sm focus:border-stone-900 focus:ring-stone-900">
                        @foreach (['newest' => 'Newest', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'title' => 'Name'] as $value => $label)
                            <option value="{{ $value }}" @selected($filters['sortBy'] === $value || ($value === 'price_asc' && $filters['sortBy'] === 'price'))>{{ $label }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit" class="btn-secondary">Sort</button></noscript>
                </form>

                <div class="flex rounded-full border border-stone-300 p-0.5" role="group" aria-label="Layout">
                    <a href="{{ $viewUrl('grid') }}" @class(['rounded-full p-2', 'bg-ink text-white' => $layout === 'grid', 'text-stone-500 hover:text-stone-900' => $layout !== 'grid']) aria-label="Grid view" @if($layout === 'grid') aria-current="true" @endif><x-icon name="squares" class="size-4" /></a>
                    <a href="{{ $viewUrl('list') }}" @class(['rounded-full p-2', 'bg-ink text-white' => $layout === 'list', 'text-stone-500 hover:text-stone-900' => $layout !== 'list']) aria-label="List view" @if($layout === 'list') aria-current="true" @endif><x-icon name="list" class="size-4" /></a>
                </div>
            </div>

            @if ($products->isEmpty())
                <x-shop.empty-state icon="search" title="No products found" action="Clear filters" :action-url="route('product-grids')">
                    Try another search or remove some filters.
                </x-shop.empty-state>
            @else
                <div @class(['grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 xl:grid-cols-3' => $layout === 'grid', 'space-y-8' => $layout === 'list'])>
                    @foreach ($products as $product)
                        <x-shop.product-card :product="$product" :layout="$layout" />
                    @endforeach
                </div>
                <div class="mt-12">
                    {{ $products->links('frontend.partials.pagination') }}
                </div>
            @endif
        </div>
    </div>
</div>
