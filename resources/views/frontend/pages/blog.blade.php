@extends('frontend.layouts.master')

{{-- Used by the blog index, search, category and tag pages. $posts is a paginator, or a plain collection on category pages. --}}
@php
    $search = trim((string) request('search'));
    $categories = Helper::postCategoryList('posts');
    $tags = Helper::postTagList('posts');
    $activeCategory = request()->routeIs('blog.category') ? $categories->firstWhere('slug', request()->route('slug')) : null;
    $activeTag = request()->routeIs('blog.tag') ? (string) request()->route('slug') : null;
    $isPaginator = $posts instanceof \Illuminate\Contracts\Pagination\Paginator;

    if (request()->routeIs('blog.search')) {
        $heading = 'Search the blog';
        $subtitle = $search !== '' ? 'Posts matching “'.$search.'”' : null;
    } elseif ($activeCategory) {
        $heading = $activeCategory->title;
        $subtitle = 'Posts in this category';
    } elseif ($activeTag) {
        $heading = $activeTag;
        $subtitle = 'Posts tagged “'.$activeTag.'”';
    } else {
        $heading = 'Blog';
        $subtitle = 'News, guides and stories from the shop.';
    }

    $crumbs = $heading === 'Blog' ? ['Blog' => null] : ['Blog' => route('blog'), $heading => null];
@endphp

@section('title', $heading.' | '.config('app.name'))

@section('meta')
    <meta name="description" content="{{ $subtitle ?? 'Blog' }}">
    @if (request()->routeIs('blog.search'))
        <meta name="robots" content="noindex">
    @endif
@endsection

@section('main-content')
    <x-shop.page-header :title="$heading" :crumbs="$crumbs" :subtitle="$subtitle">
        <form action="{{ route('blog.search') }}" method="GET" role="search" class="mt-6 flex max-w-lg items-center gap-2 rounded-full border border-stone-300 bg-white py-1.5 pr-1.5 pl-4 shadow-xs focus-within:border-stone-900">
            <x-icon name="search" class="size-4 shrink-0 text-stone-400" />
            <label for="blog-search" class="sr-only">Search the blog</label>
            <input id="blog-search" type="search" name="search" value="{{ $search }}" placeholder="Search posts…" class="min-w-0 flex-1 border-0 bg-transparent p-0 text-sm focus:ring-0">
            <button type="submit" class="btn-primary px-4 py-2">Search</button>
        </form>
    </x-shop.page-header>

    <div class="container-shop py-12 sm:py-16">
        <div class="grid gap-12 lg:grid-cols-[1fr_18rem] lg:gap-16">
            {{-- Posts --}}
            <div>
                @if ($posts->count())
                    <div class="grid gap-x-8 gap-y-12 sm:grid-cols-2">
                        @foreach ($posts as $post)
                            @include('frontend.partials.post-card', ['post' => $post])
                        @endforeach
                    </div>

                    @if ($isPaginator)
                        <div class="mt-12">
                            {{ $posts->appends(request()->query())->links('frontend.partials.pagination') }}
                        </div>
                    @endif
                @else
                    <x-shop.empty-state icon="document" title="No posts found" action="See all posts" :action-url="route('blog')">
                        {{ $search !== '' ? 'Nothing matches your search. Try a different word.' : 'There are no posts here yet.' }}
                    </x-shop.empty-state>
                @endif
            </div>

            {{-- Sidebar --}}
            <aside class="space-y-10" aria-label="Blog navigation">
                @if ($categories->isNotEmpty())
                    <section>
                        <h2 class="eyebrow">Categories</h2>
                        <ul class="mt-4 space-y-1 text-sm">
                            <li>
                                <a href="{{ route('blog') }}" @class(['block rounded-lg px-3 py-2', 'bg-stone-100 font-medium text-stone-900' => request()->routeIs('blog'), 'text-stone-600 hover:bg-stone-50 hover:text-stone-900' => ! request()->routeIs('blog')]) @if (request()->routeIs('blog')) aria-current="page" @endif>All posts</a>
                            </li>
                            @foreach ($categories as $cat)
                                @php $isCurrent = $activeCategory?->id === $cat->id; @endphp
                                <li>
                                    <a href="{{ route('blog.category', $cat->slug) }}" @class(['block rounded-lg px-3 py-2', 'bg-stone-100 font-medium text-stone-900' => $isCurrent, 'text-stone-600 hover:bg-stone-50 hover:text-stone-900' => ! $isCurrent]) @if ($isCurrent) aria-current="page" @endif>{{ $cat->title }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($tags->isNotEmpty())
                    <section>
                        <h2 class="eyebrow">Tags</h2>
                        <ul class="mt-4 flex flex-wrap gap-2">
                            @foreach ($tags as $tag)
                                @php $isCurrent = $activeTag === $tag->title; @endphp
                                <li>
                                    <a href="{{ route('blog.tag', $tag->title) }}" @class(['inline-block rounded-full border px-3 py-1 text-xs font-medium transition', 'border-stone-900 bg-ink text-white' => $isCurrent, 'border-stone-200 text-stone-600 hover:border-stone-900 hover:text-stone-900' => ! $isCurrent]) @if ($isCurrent) aria-current="page" @endif>{{ $tag->title }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($recent_posts->isNotEmpty())
                    <section>
                        <h2 class="eyebrow">Recent posts</h2>
                        <ul class="mt-4 space-y-5">
                            @foreach ($recent_posts as $recent)
                                <li class="group flex gap-4">
                                    <a href="{{ route('blog.detail', $recent->slug) }}" class="block size-16 shrink-0 overflow-hidden rounded-xl bg-stone-100" tabindex="-1" aria-hidden="true">
                                        <img src="{{ $recent->photo }}" alt="" loading="lazy" class="size-full object-cover">
                                    </a>
                                    <div class="min-w-0">
                                        <a href="{{ route('blog.detail', $recent->slug) }}" class="line-clamp-2 text-sm font-medium leading-snug text-stone-900 group-hover:underline">{{ $recent->title }}</a>
                                        <p class="mt-1 text-xs text-stone-500"><time datetime="{{ $recent->created_at?->toDateString() }}">{{ $recent->created_at?->format('M j, Y') }}</time></p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </aside>
        </div>
    </div>

    @include('frontend.layouts.newsletter')
@endsection
