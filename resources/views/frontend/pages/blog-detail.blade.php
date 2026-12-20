@extends('frontend.layouts.master')

@php
    $summaryText = \Illuminate\Support\Str::limit(trim(strip_tags(html_entity_decode((string) ($post->summary ?: $post->description)))), 160);
    $postTags = array_values(array_filter(array_map('trim', explode(',', (string) $post->tags))));
    $commentCount = $post->allComments->count();
    $more = $recent_posts->where('id', '!=', $post->id)->take(3);
    $author = $post->author_info?->name;
@endphp

@section('title', $post->title.' | '.config('app.name'))

@section('meta')
    <meta name="description" content="{{ $summaryText }}">
    <link rel="canonical" href="{{ route('blog.detail', $post->slug) }}">
    <meta property="og:type" content="article">
    <meta property="og:url" content="{{ route('blog.detail', $post->slug) }}">
    <meta property="og:title" content="{{ $post->title }}">
    <meta property="og:description" content="{{ $summaryText }}">
    @if ($post->photo)
        <meta property="og:image" content="{{ url($post->photo) }}">
    @endif
    @if ($post->created_at)
        <meta property="article:published_time" content="{{ $post->created_at->toIso8601String() }}">
    @endif
    <meta name="twitter:card" content="summary_large_image">
@endsection

@section('main-content')
    <article>
        {{-- Header --}}
        <header class="mx-auto w-full max-w-4xl px-4 sm:px-6 lg:px-8 pt-8 pb-10 text-center sm:pt-12">
            <nav aria-label="Breadcrumb" class="mb-6">
                <ol class="flex flex-wrap items-center justify-center gap-1.5 text-xs text-stone-500">
                    <li><a href="{{ route('home') }}" class="hover:text-stone-900">Home</a></li>
                    <li class="flex items-center gap-1.5"><x-icon name="chevron-right" class="size-3" /><a href="{{ route('blog') }}" class="hover:text-stone-900">Blog</a></li>
                    @if ($post->cat_info)
                        <li class="flex items-center gap-1.5"><x-icon name="chevron-right" class="size-3" /><a href="{{ route('blog.category', $post->cat_info->slug) }}" class="hover:text-stone-900">{{ $post->cat_info->title }}</a></li>
                    @endif
                </ol>
            </nav>
            <h1 class="text-3xl font-semibold tracking-tight text-balance text-stone-900 sm:text-5xl">{{ $post->title }}</h1>
            <p class="mt-5 flex flex-wrap items-center justify-center gap-x-3 gap-y-1 text-sm text-stone-500">
                @if ($author)
                    <span>By <span class="font-medium text-stone-700">{{ $author }}</span></span>
                    <span aria-hidden="true">&middot;</span>
                @endif
                <time datetime="{{ $post->created_at?->toDateString() }}">{{ $post->created_at?->format('F j, Y') }}</time>
                <span aria-hidden="true">&middot;</span>
                <a href="#comments" class="hover:text-stone-900">{{ $commentCount }} {{ \Illuminate\Support\Str::plural('comment', $commentCount) }}</a>
            </p>
        </header>

        @if ($post->photo)
            <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8">
                <img src="{{ $post->photo }}" alt="{{ $post->title }}" class="aspect-[16/9] w-full rounded-3xl bg-stone-100 object-cover">
            </div>
        @endif

        {{-- Body --}}
        <div class="mx-auto w-full max-w-3xl px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
            @if ($post->quote)
                <blockquote class="mb-10 border-l-2 border-brand-500 pl-6 text-xl leading-relaxed font-medium text-stone-900 sm:text-2xl">
                    <div class="[&_*]:[font-family:inherit]! [&_*]:[font-size:inherit]! [&_*]:[line-height:inherit]! [&_p]:m-0">{!! $post->quote !!}</div>
                </blockquote>
            @endif

            <div class="prose-shop text-base leading-8">{!! $post->description !!}</div>

            @if ($postTags)
                <div class="mt-12 flex flex-wrap items-center gap-2 border-t border-stone-200 pt-8">
                    <x-icon name="tag" class="size-4 text-stone-400" />
                    <span class="sr-only">Tags:</span>
                    @foreach ($postTags as $tag)
                        <a href="{{ route('blog.tag', $tag) }}" class="rounded-full border border-stone-200 px-3 py-1 text-xs font-medium text-stone-600 transition hover:border-stone-900 hover:text-stone-900">{{ $tag }}</a>
                    @endforeach
                </div>
            @endif
        </div>
    </article>

    {{-- Comments --}}
    <section id="comments" aria-labelledby="comments-title" class="scroll-mt-28 border-t border-stone-200 bg-stone-50"
        x-data="{ replyTo: {{ (int) old('parent_id') ?: 'null' }}, replyName: '' }">
        <div class="mx-auto w-full max-w-3xl px-4 sm:px-6 lg:px-8 py-14 sm:py-16">
            <h2 id="comments-title" class="section-title">Comments <span class="text-stone-400">({{ $commentCount }})</span></h2>

            <div class="mt-8">
                @auth
                    <form id="comment-form" action="{{ route('post-comment.store', $post->slug) }}" method="POST" class="card scroll-mt-28 p-6">
                        @csrf
                        <input type="hidden" name="post_id" value="{{ $post->id }}">
                        <input type="hidden" name="parent_id" :value="replyTo ?? ''" value="{{ old('parent_id') }}">

                        <div class="flex items-center justify-between gap-4">
                            <label for="comment" class="label mb-0">
                                <span x-show="!replyTo">Leave a comment</span>
                                <span x-show="replyTo" x-cloak>Reply<template x-if="replyName"><span> to <span x-text="replyName"></span></span></template></span>
                            </label>
                            <button type="button" x-show="replyTo" x-cloak @click="replyTo = null; replyName = ''" class="text-sm text-stone-500 hover:text-stone-900">Cancel reply</button>
                        </div>
                        <textarea id="comment" name="comment" rows="4" maxlength="2000" required x-ref="comment" class="input mt-2" aria-describedby="@error('comment') comment-error @enderror">{{ old('comment') }}</textarea>
                        @error('comment')<p id="comment-error" class="input-error">{{ $message }}</p>@enderror
                        @error('parent_id')<p class="input-error">{{ $message }}</p>@enderror

                        <div class="mt-4 flex justify-end">
                            <button type="submit" class="btn-primary">
                                <span x-text="replyTo ? 'Post reply' : 'Post comment'">Post comment</span>
                            </button>
                        </div>
                    </form>
                @else
                    <div class="card p-6 text-sm text-stone-600">
                        <a href="{{ route('login.form') }}" class="link">Sign in</a> or <a href="{{ route('register.form') }}" class="link">create an account</a> to join the conversation.
                    </div>
                @endauth
            </div>

            @if ($post->comments->isNotEmpty())
                <ul class="mt-10 divide-y divide-stone-200" role="list">
                    @include('frontend.pages.comment', ['comments' => $post->comments, 'post_id' => $post->id, 'depth' => 3])
                </ul>
            @else
                <p class="mt-10 text-sm text-stone-500">No comments yet.</p>
            @endif
        </div>
    </section>

    {{-- More posts --}}
    @if ($more->isNotEmpty())
        <section class="container-shop py-16 sm:py-20" aria-labelledby="more-posts-title">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <p class="eyebrow">Keep reading</p>
                    <h2 id="more-posts-title" class="section-title mt-2">Recent posts</h2>
                </div>
                <a href="{{ route('blog') }}" class="btn-ghost hidden sm:inline-flex">All posts<x-icon name="arrow-right" class="size-4" /></a>
            </div>
            <div class="mt-10 grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($more as $recent)
                    @include('frontend.partials.post-card', ['post' => $recent])
                @endforeach
            </div>
        </section>
    @endif
@endsection
