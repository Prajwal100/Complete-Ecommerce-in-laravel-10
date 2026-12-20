@extends('backend.layouts.master')

@section('title', 'Post tags')

@section('main-content')
    <x-admin.page-header title="Post tags" :subtitle="number_format($postTags->total()).' '.\Illuminate\Support\Str::plural('tag', $postTags->total())">
        <x-slot:actions>
            <a href="{{ route('post-tag.create') }}" class="btn-primary rounded-lg"><x-icon name="plus" class="size-4" /> Add tag</a>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.table :paginator="$postTags">
        <x-slot:toolbar>
            <x-admin.search placeholder="Search tag">
                <x-admin.filter name="status" label="Any status" :options="['active' => 'Active', 'inactive' => 'Inactive']" />
            </x-admin.search>
        </x-slot:toolbar>

        <thead>
            <tr>
                <th>Tag</th>
                <th>Slug</th>
                <th>Status</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($postTags as $tag)
                <tr>
                    <td><a href="{{ route('post-tag.edit', $tag->id) }}" class="font-medium text-stone-900 hover:underline">{{ $tag->title }}</a></td>
                    <td class="text-stone-500">{{ $tag->slug }}</td>
                    <td><x-admin.status :value="$tag->status" /></td>
                    <td>
                        <x-admin.actions :label="$tag->title"
                            :show="$tag->status === 'active' ? route('blog.tag', $tag->slug) : null"
                            :edit="route('post-tag.edit', $tag->id)"
                            :delete="route('post-tag.destroy', $tag->id)"
                            confirm="Delete this tag? This cannot be undone." />
                    </td>
                </tr>
            @empty
                <x-admin.empty title="No tag yet" action="Add tag" :action-url="route('post-tag.create')" :colspan="4">
                    Tags are chosen on each post and listed on the blog.
                </x-admin.empty>
            @endforelse
        </tbody>
    </x-admin.table>
@endsection
