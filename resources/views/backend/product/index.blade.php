@extends('backend.layouts.master')

@section('title', 'Products')

@section('main-content')
    <x-admin.page-header title="Products" :subtitle="number_format($products->total()).' '.\Illuminate\Support\Str::plural('product', $products->total())">
        <x-slot:actions>
            <a href="{{ route('product.create') }}" class="btn-primary rounded-lg"><x-icon name="plus" class="size-4" /> Add product</a>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.table :paginator="$products">
        <x-slot:toolbar>
            <x-admin.search placeholder="Search products">
                <x-admin.filter name="category" label="All categories" :options="$categories" />
                <x-admin.filter name="status" label="Any status" :options="['active' => 'Active', 'inactive' => 'Inactive']" />
                <x-admin.filter name="stock" label="Any stock" :options="['low' => 'Low stock (5 or less)']" />
            </x-admin.search>
        </x-slot:toolbar>

        <thead>
            <tr>
                <th>Product</th>
                <th>Category</th>
                <th class="text-right">Price</th>
                <th class="text-right">Stock</th>
                <th>Status</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($products as $product)
                <tr>
                    <td>
                        <div class="flex items-center gap-3">
                            <x-admin.thumb :src="$product->photo" :alt="$product->title" />
                            <div class="min-w-0">
                                <a href="{{ route('product.edit', $product->id) }}" class="block max-w-xs truncate font-medium text-stone-900 hover:underline">{{ $product->title }}</a>
                                <span class="text-xs text-stone-500">
                                    {{ $product->brand?->title ?? 'No brand' }}
                                    @if ($product->size) · {{ str_replace(',', ', ', $product->size) }} @endif
                                    @if ($product->is_featured) · <span class="text-brand-700">Featured</span> @endif
                                </span>
                            </div>
                        </div>
                    </td>
                    <td class="whitespace-nowrap">
                        {{ $product->cat_info?->title ?? '—' }}
                        @if ($product->sub_cat_info)
                            <span class="block text-xs text-stone-500">{{ $product->sub_cat_info->title }}</span>
                        @endif
                    </td>
                    <td class="text-right whitespace-nowrap">
                        ${{ number_format($product->price, 2) }}
                        @if ($product->discount > 0)
                            <span class="block text-xs text-brand-700">−{{ rtrim(rtrim(number_format($product->discount, 2), '0'), '.') }}%</span>
                        @endif
                    </td>
                    <td class="text-right">
                        <span @class(['font-medium', 'text-red-600' => $product->stock <= 0, 'text-amber-700' => $product->stock > 0 && $product->stock <= 5])>{{ $product->stock }}</span>
                    </td>
                    <td><x-admin.status :value="$product->status" /></td>
                    <td>
                        <x-admin.actions :label="$product->title"
                            :show="$product->status === 'active' ? route('product-detail', $product->slug) : null"
                            :edit="route('product.edit', $product->id)"
                            :delete="route('product.destroy', $product->id)"
                            confirm="Delete this product? It will disappear from the shop." />
                    </td>
                </tr>
            @empty
                <x-admin.empty title="No products yet" action="Add product" :action-url="route('product.create')" :colspan="6">
                    Add your first product to start selling.
                </x-admin.empty>
            @endforelse
        </tbody>
    </x-admin.table>
@endsection
