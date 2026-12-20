@extends('backend.layouts.master')

@section('title', 'Comments')

@section('main-content')
    <x-admin.page-header title="Comments" :subtitle="number_format($comments->total()).' '.\Illuminate\Support\Str::plural('comment', $comments->total())" />

    <x-admin.table :paginator="$comments">
        <x-slot:toolbar>
            <x-admin.search placeholder="Comment, post or author">
                <x-admin.filter name="status" label="Any status" :options="['active' => 'Active', 'inactive' => 'Inactive']" />
            </x-admin.search>
        </x-slot:toolbar>

        <thead>
            <tr>
                <th>Comment</th>
                <th>Post</th>
                <th>Status</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($comments as $comment)
                <tr>
                    <td class="max-w-md">
                        <p class="line-clamp-2 text-stone-700">{{ $comment->comment }}</p>
                        <span class="text-xs text-stone-500">
                            {{ $comment->user_info?->name ?? 'Deleted account' }} · {{ $comment->created_at?->format('M j, Y') }}
                            @if ($comment->parent_id) · Reply @endif
                        </span>
                    </td>
                    <td><span class="block max-w-56 truncate">{{ $comment->post?->title ?? 'Deleted post' }}</span></td>
                    <td><x-admin.status :value="$comment->status" /></td>
                    <td>
                        <x-admin.actions label="comment"
                            :show="$comment->post && $comment->post->status === 'active' ? route('blog.detail', $comment->post->slug) : null"
                            :edit="route('comment.edit', $comment->id)"
                            :delete="route('comment.destroy', $comment->id)"
                            confirm="Delete this comment? This cannot be undone." />
                    </td>
                </tr>
            @empty
                <x-admin.empty title="No comments yet" :colspan="4">Comments appear here when readers reply to a blog post.</x-admin.empty>
            @endforelse
        </tbody>
    </x-admin.table>
@endsection
