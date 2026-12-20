@php
    $accountNav = [
        ['label' => 'Overview', 'icon' => 'squares', 'url' => route('user'), 'active' => request()->routeIs('user')],
        ['label' => 'Orders', 'icon' => 'bag', 'url' => route('user.order.index'), 'active' => request()->routeIs('user.order.*')],
        ['label' => 'Reviews', 'icon' => 'star', 'url' => route('user.productreview.index'), 'active' => request()->routeIs('user.productreview.*')],
        ['label' => 'Comments', 'icon' => 'chat', 'url' => route('user.post-comment.index'), 'active' => request()->routeIs('user.post-comment.*')],
        ['label' => 'Profile', 'icon' => 'user', 'url' => route('user-profile'), 'active' => request()->routeIs('user-profile')],
        ['label' => 'Change password', 'icon' => 'key', 'url' => route('user.change.password.form'), 'active' => request()->routeIs('user.change.password.form')],
    ];
@endphp
{{-- A scrollable row of pills on small screens, a vertical list from lg up. --}}
<nav aria-label="My account"
     x-data x-init="$nextTick(() => { const current = $el.querySelector('[aria-current]'); if (current && $el.scrollWidth > $el.clientWidth) $el.scrollLeft = current.getBoundingClientRect().left - $el.getBoundingClientRect().left - 16 })"
     class="-mx-4 overflow-x-auto px-4 pb-1 sm:-mx-6 sm:px-6 lg:mx-0 lg:overflow-visible lg:px-0 lg:pb-0">
    <ul class="flex gap-2 lg:sticky lg:top-28 lg:flex-col lg:gap-1">
        @foreach ($accountNav as $item)
            <li class="shrink-0">
                <a href="{{ $item['url'] }}"
                   @if ($item['active']) aria-current="page" @endif
                   @class([
                       'flex items-center gap-2.5 rounded-full border px-4 py-2 text-sm font-medium whitespace-nowrap transition lg:rounded-xl lg:border-0 lg:px-3 lg:py-2.5',
                       'border-ink bg-ink text-white lg:bg-stone-100 lg:text-stone-900' => $item['active'],
                       'border-stone-200 text-stone-600 hover:border-stone-400 hover:text-stone-900 lg:hover:bg-stone-50' => ! $item['active'],
                   ])>
                    <x-icon :name="$item['icon']" @class(['size-5 shrink-0', 'lg:text-stone-900' => $item['active'], 'text-stone-400' => ! $item['active']]) />
                    {{ $item['label'] }}
                </a>
            </li>
        @endforeach
        <li class="shrink-0 lg:mt-2 lg:border-t lg:border-stone-200 lg:pt-2">
            <a href="{{ route('user.logout') }}" data-method="post"
               class="flex items-center gap-2.5 rounded-full border border-stone-200 px-4 py-2 text-sm font-medium whitespace-nowrap text-stone-600 transition hover:border-stone-400 hover:text-stone-900 lg:rounded-xl lg:border-0 lg:px-3 lg:py-2.5 lg:hover:bg-stone-50">
                <x-icon name="logout" class="size-5 shrink-0 text-stone-400" />
                Sign out
            </a>
        </li>
    </ul>
</nav>
