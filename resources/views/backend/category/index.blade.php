@extends('backend.layouts.master')

@section('title', 'Categories')

@section('main-content')
    <x-admin.page-header title="Categories" :subtitle="number_format($categories->total()).' '.\Illuminate\Support\Str::plural('category', $categories->total())">
        <x-slot:actions>
            <a href="{{ route('category.create') }}" class="btn-primary rounded-lg"><x-icon name="plus" class="size-4" /> Add category</a>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.table :paginator="$categories">
        <x-slot:toolbar>
            <x-admin.search placeholder="Search categories">
                <x-admin.filter name="type" label="All levels" :options="['parent' => 'Top-level categories', 'child' => 'Sub-categories']" />
                <x-admin.filter name="parent" label="Any parent" :options="$parents" />
                <x-admin.filter name="status" label="Any status" :options="['active' => 'Active', 'inactive' => 'Inactive']" />
            </x-admin.search>
        </x-slot:toolbar>

        <thead>
            <tr>
                <th>Category</th>
                <th>Parent</th>
                <th>Status</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($categories as $category)
                @php
                    $shopUrl = null;
                    if ($category->status === 'active') {
                        $shopUrl = $category->is_parent
                            ? route('product-cat', $category->slug)
                            : ($category->parent_info ? route('product-sub-cat', [$category->parent_info->slug, $category->slug]) : null);
                    }
                @endphp
                <tr>
                    <td>
                        <div class="flex items-center gap-3">
                            <x-admin.thumb :src="$category->photo" :alt="$category->title" />
                            <div class="min-w-0">
                                <a href="{{ route('category.edit', $category->id) }}" class="block max-w-xs truncate font-medium text-stone-900 hover:underline">{{ $category->title }}</a>
                                <span class="text-xs text-stone-500">/{{ $category->slug }}</span>
                            </div>
                        </div>
                    </td>
                    <td class="whitespace-nowrap">
                        @if ($category->is_parent)
                            <span class="text-stone-500">Top level</span>
                        @else
                            {{ $category->parent_info?->title ?? '—' }}
                        @endif
                    </td>
                    <td><x-admin.status :value="$category->status" /></td>
                    <td>
                        <x-admin.actions :label="$category->title"
                            :show="$shopUrl"
                            :edit="route('category.edit', $category->id)"
                            :delete="route('category.destroy', $category->id)"
                            :confirm="$category->is_parent
                                ? 'Delete this category? Its products lose their category and its sub-categories become top-level categories.'
                                : 'Delete this sub-category? Its products lose their sub-category.'" />
                    </td>
                </tr>
            @empty
                <x-admin.empty title="No categories yet" action="Add category" :action-url="route('category.create')" :colspan="4">
                    Categories group your products in the shop menu and filters.
                </x-admin.empty>
            @endforelse
        </tbody>
    </x-admin.table>
@endsection
