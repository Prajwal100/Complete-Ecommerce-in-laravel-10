@php
    $logo = \App\Models\Settings::current()?->logo;
    $sections = [
        null => [
            ['Dashboard', 'admin', 'admin', 'home'],
        ],
        'Shop' => [
            ['Orders', 'order.index', 'order.*', 'bag'],
            ['Products', 'product.index', 'product.*', 'cube'],
            ['Categories', 'category.index', 'category.*', 'squares'],
            ['Brands', 'brand.index', 'brand.*', 'tag'],
            ['Banners', 'banner.index', 'banner.*', 'photo'],
            ['Shipping', 'shipping.index', 'shipping.*', 'truck'],
            ['Coupons', 'coupon.index', 'coupon.*', 'ticket'],
            ['Reviews', 'review.index', 'review.*', 'star'],
        ],
        'Blog' => [
            ['Posts', 'post.index', 'post.*', 'newspaper'],
            ['Post categories', 'post-category.index', 'post-category.*', 'folder'],
            ['Tags', 'post-tag.index', 'post-tag.*', 'tag'],
            ['Comments', 'comment.index', 'comment.*', 'chat'],
        ],
        'People' => [
            ['Users', 'users.index', 'users.*', 'users'],
            ['Messages', 'message.index', 'message.*', 'mail'],
        ],
        'System' => [
            ['Media library', 'file-manager', 'file-manager', 'folder'],
            ['Settings', 'settings', 'settings', 'cog'],
        ],
    ];
@endphp

{{-- Mobile backdrop --}}
<div x-show="nav" x-cloak x-transition.opacity @click="nav = false" class="fixed inset-0 z-40 bg-stone-900/40 lg:hidden"></div>

<aside id="admin-nav" :class="nav ? 'translate-x-0' : '-translate-x-full'"
    class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-stone-200 bg-white transition-transform lg:translate-x-0">
    <div class="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-stone-200 px-5">
        <a href="{{ route('admin') }}" class="flex items-center gap-2">
            @if ($logo)
                <img src="{{ $logo }}" alt="{{ config('app.name') }}" class="h-7 w-auto">
            @else
                <span class="text-lg font-bold">{{ config('app.name') }}</span>
            @endif
            <span class="badge bg-stone-100 text-stone-600">Admin</span>
        </a>
        <button type="button" @click="nav = false" class="icon-btn lg:hidden" aria-label="Close menu">
            <x-icon name="x" class="size-5" />
        </button>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-4" aria-label="Admin">
        @foreach ($sections as $heading => $items)
            <div @class(['mt-6' => ! $loop->first])>
                @if ($heading)
                    <p class="mb-2 px-3 text-[11px] font-semibold tracking-wider text-stone-400 uppercase">{{ $heading }}</p>
                @endif
                <ul class="space-y-0.5">
                    @foreach ($items as [$label, $route, $pattern, $icon])
                        @php $active = request()->routeIs($pattern); @endphp
                        <li>
                            <a href="{{ route($route) }}" @class(['nav-link', 'nav-link-active' => $active]) @if ($active) aria-current="page" @endif>
                                <x-icon :name="$icon" class="size-[18px] shrink-0" />
                                {{ $label }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    <div class="border-t border-stone-200 p-3">
        <a href="{{ route('home') }}" target="_blank" rel="noopener" class="nav-link">
            <x-icon name="external" class="size-[18px]" /> View shop
        </a>
    </div>
</aside>
