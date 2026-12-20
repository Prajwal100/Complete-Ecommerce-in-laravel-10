<article class="group">
    <a href="{{ route('blog.detail', $post->slug) }}" class="block overflow-hidden rounded-2xl bg-stone-100">
        <img src="{{ $post->photo }}" alt="" loading="lazy" class="aspect-[16/10] w-full object-cover transition duration-500 group-hover:scale-105">
    </a>
    <p class="mt-4 text-xs text-stone-500">
        <time datetime="{{ $post->created_at?->toDateString() }}">{{ $post->created_at?->format('M j, Y') }}</time>
        @if ($post->cat_info)
            &middot; {{ $post->cat_info->title }}
        @endif
    </p>
    <h3 class="mt-1.5 text-lg font-semibold leading-snug text-stone-900">
        <a href="{{ route('blog.detail', $post->slug) }}" class="hover:underline">{{ $post->title }}</a>
    </h3>
    @if ($post->summary)
        <p class="mt-2 line-clamp-2 text-sm text-stone-600">{{ strip_tags(html_entity_decode($post->summary)) }}</p>
    @endif
</article>
