@extends('user.layouts.master')

@php
    $post = $comment->post;
@endphp

@section('title', 'Edit comment | '.config('app.name'))
@section('account-title', 'Edit comment')

@section('main-content')
    <a href="{{ route('user.post-comment.index') }}" class="inline-flex items-center gap-1 text-sm text-stone-500 hover:text-stone-900">
        <x-icon name="chevron-left" class="size-4" />All comments
    </a>

    <h2 class="section-title mt-4">Edit comment</h2>
    <p class="mt-1 text-sm text-stone-500">
        @if ($post)
            On <a href="{{ route('blog.detail', $post->slug) }}" class="link">{{ $post->title }}</a>
        @else
            On a post that is no longer available
        @endif
    </p>

    <form action="{{ route('user.post-comment.update', $comment->id) }}" method="POST" class="card mt-6 max-w-2xl space-y-6 p-6">
        @csrf
        @method('PATCH')

        <div>
            <label for="comment" class="label">Your comment</label>
            <textarea id="comment" name="comment" rows="6" maxlength="2000" required class="input" @error('comment') aria-invalid="true" aria-describedby="comment-error" @enderror>{{ old('comment', $comment->comment) }}</textarea>
            @error('comment')<p id="comment-error" class="input-error">{{ $message }}</p>@enderror
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="btn-primary">Save comment</button>
            <a href="{{ route('user.post-comment.index') }}" class="btn-ghost">Cancel</a>
        </div>
    </form>
@endsection
