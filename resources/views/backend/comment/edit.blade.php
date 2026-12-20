@extends('backend.layouts.master')

@section('title', 'Edit comment')

@section('main-content')
    <x-admin.page-header title="Edit comment" :subtitle="$comment->post?->title" :back="route('comment.index')" />

    <form method="POST" action="{{ route('comment.update', $comment->id) }}" class="grid max-w-3xl gap-6">
        @csrf
        @method('PATCH')
        <x-admin.form-section>
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-stone-500">Author</dt>
                    <dd class="mt-0.5 font-medium text-stone-900">{{ $comment->user_info?->name ?? 'Deleted account' }}</dd>
                </div>
                <div>
                    <dt class="text-stone-500">Post</dt>
                    <dd class="mt-0.5 font-medium text-stone-900">
                        @if ($comment->post && $comment->post->status === 'active')
                            <a href="{{ route('blog.detail', $comment->post->slug) }}" target="_blank" rel="noopener" class="hover:underline">{{ $comment->post->title }}</a>
                        @else
                            {{ $comment->post?->title ?? 'Deleted post' }}
                        @endif
                    </dd>
                </div>
            </dl>
            <x-admin.textarea name="comment" label="Comment" :value="$comment->comment" rows="6" required maxlength="2000" />
            <x-admin.select name="status" label="Status" :options="['active' => 'Active — shown under the post', 'inactive' => 'Inactive — hidden']" :value="$comment->status" required />
        </x-admin.form-section>
        <x-admin.form-actions :cancel="route('comment.index')" submit="Save changes" />
    </form>
@endsection
