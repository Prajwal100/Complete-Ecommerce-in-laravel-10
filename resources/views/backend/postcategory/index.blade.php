@extends('backend.layouts.master')

@section('title', 'Post categories')

@section('main-content')
    <x-admin.page-header title="Post categories" :subtitle="number_format($postCategories->total()).' '.\Illuminate\Support\Str::plural('category', $postCategories->total())">
        <x-slot:actions>
            <a href="{{ route('post-category.create') }}" class="btn-primary rounded-lg"><x-icon name="plus" class="size-4" /> Add category</a>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.table :paginator="$postCategories">
        <x-slot:toolbar>
            <x-admin.search placeholder="Search categories">
                <x-admin.filter name="status" label="Any status" :options="['active' => 'Active', 'inactive' => 'Inactive']" />
            </x-admin.search>
        </x-slot:toolbar>

        <thead>
            <tr>
                <th>Category</th>
                <th>Slug</th>
                <th class="text-right">Published posts</th>
                <th>Status</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($postCategories as $category)
                <tr>
                    <td><a href="{{ route('post-category.edit', $category->id) }}" class="font-medium text-stone-900 hover:underline">{{ $category->title }}</a></td>
                    <td class="text-stone-500">{{ $category->slug }}</td>
                    <td class="text-right">{{ $category->posts_count }}</td>
                    <td><x-admin.status :value="$category->status" /></td>
                    <td>
                        <x-admin.actions :label="$category->title"
                            :show="$category->status === 'active' ? route('blog.category', $category->slug) : null"
                            :edit="route('post-category.edit', $category->id)"
                            :delete="route('post-category.destroy', $category->id)"
                            confirm="Delete this category? This cannot be undone." />
                    </td>
                </tr>
            @empty
                <x-admin.empty title="No categories yet" action="Add category" :action-url="route('post-category.create')" :colspan="5">
                    Groups posts on the blog, for example News or Guides.
                </x-admin.empty>
            @endforelse
        </tbody>
    </x-admin.table>
@endsection
