@extends('user.layouts.master')

@php
    $comments->getCollection()->loadMissing('post');
@endphp

@section('title', 'My comments | '.config('app.name'))
@section('account-title', 'Comments')

@section('main-content')
    <h2 class="section-title">Comments</h2>
    <p class="mt-1 text-sm text-stone-500">Comments you have left on blog posts.</p>

    @if ($comments->isEmpty())
        <div class="card mt-6">
            <x-shop.empty-state icon="chat" title="No comments yet" action="Read the blog" :action-url="route('blog')">
                Comments you leave on blog posts will show up here.
            </x-shop.empty-state>
        </div>
    @else
        <ul class="mt-6 space-y-4">
            @foreach ($comments as $comment)
                @php $post = $comment->post; @endphp
                <li class="card p-5">
                    <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                        <div class="min-w-0">
                            <p class="text-sm text-stone-500">
                                On
                                @if ($post)
                                    <a href="{{ route('blog.detail', $post->slug) }}" class="font-semibold text-stone-900 hover:underline">{{ $post->title }}</a>
                                @else
                                    <span class="font-semibold text-stone-500">a post that is no longer available</span>
                                @endif
                            </p>
                            <time datetime="{{ $comment->created_at->toDateString() }}" class="mt-0.5 block text-sm text-stone-500">{{ $comment->created_at->format('M j, Y') }}</time>
                        </div>
                        @include('user.partials.publish-status', ['status' => $comment->status])
                    </div>

                    <p class="mt-3 text-sm leading-6 whitespace-pre-line text-stone-600">{{ $comment->comment }}</p>

                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <a href="{{ route('user.post-comment.edit', $comment->id) }}" class="btn-secondary"><x-icon name="pencil" class="size-4" />Edit<span class="sr-only"> comment on {{ $post?->title ?? 'this post' }}</span></a>
                        <form method="POST" action="{{ route('user.post-comment.delete', $comment->id) }}" x-data @submit="if (! confirm('Delete this comment? This cannot be undone.')) $event.preventDefault()">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn text-stone-600 hover:bg-red-50 hover:text-red-700"><x-icon name="trash" class="size-4" />Delete<span class="sr-only"> comment on {{ $post?->title ?? 'this post' }}</span></button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="mt-6">
            {{ $comments->links('frontend.partials.pagination') }}
        </div>
    @endif
@endsection
