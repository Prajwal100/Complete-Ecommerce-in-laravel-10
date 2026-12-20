@extends('backend.layouts.master')

@section('title', 'Posts')

@section('main-content')
    <x-admin.page-header title="Posts" :subtitle="number_format($posts->total()).' '.\Illuminate\Support\Str::plural('post', $posts->total())">
        <x-slot:actions>
            <a href="{{ route('post.create') }}" class="btn-primary rounded-lg"><x-icon name="plus" class="size-4" /> Add post</a>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.table :paginator="$posts">
        <x-slot:toolbar>
            <x-admin.search placeholder="Search posts">
                <x-admin.filter name="category" label="All categories" :options="$categories" />
                <x-admin.filter name="status" label="Any status" :options="['active' => 'Active', 'inactive' => 'Inactive']" />
            </x-admin.search>
        </x-slot:toolbar>

        <thead>
            <tr>
                <th>Post</th>
                <th>Category</th>
                <th>Author</th>
                <th>Status</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($posts as $post)
                <tr>
                    <td>
                        <div class="flex items-center gap-3">
                            <x-admin.thumb :src="$post->photo" :alt="$post->title" />
                            <div class="min-w-0">
                                <a href="{{ route('post.edit', $post->id) }}" class="block max-w-sm truncate font-medium text-stone-900 hover:underline">{{ $post->title }}</a>
                                <span class="block max-w-sm truncate text-xs text-stone-500">
                                    {{ $post->created_at?->format('M j, Y') }}
                                    @if (filled($post->tags)) · {{ str_replace(',', ', ', $post->tags) }} @endif
                                </span>
                            </div>
                        </div>
                    </td>
                    <td class="whitespace-nowrap">{{ $post->cat_info?->title ?? '—' }}</td>
                    <td class="whitespace-nowrap">{{ $post->author_info?->name ?? '—' }}</td>
                    <td><x-admin.status :value="$post->status" /></td>
                    <td>
                        <x-admin.actions :label="$post->title"
                            :show="$post->status === 'active' ? route('blog.detail', $post->slug) : null"
                            :edit="route('post.edit', $post->id)"
                            :delete="route('post.destroy', $post->id)"
                            confirm="Delete this post? It will disappear from the blog." />
                    </td>
                </tr>
            @empty
                <x-admin.empty title="No posts yet" action="Add post" :action-url="route('post.create')" :colspan="5">
                    Write your first blog post.
                </x-admin.empty>
            @endforelse
        </tbody>
    </x-admin.table>
@endsection
