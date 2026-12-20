@extends('backend.layouts.master')

@section('title', 'Brands')

@section('main-content')
    <x-admin.page-header title="Brands" :subtitle="number_format($brands->total()).' '.\Illuminate\Support\Str::plural('brand', $brands->total())">
        <x-slot:actions>
            <a href="{{ route('brand.create') }}" class="btn-primary rounded-lg"><x-icon name="plus" class="size-4" /> Add brand</a>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.table :paginator="$brands">
        <x-slot:toolbar>
            <x-admin.search placeholder="Search brands">
                <x-admin.filter name="status" label="Any status" :options="['active' => 'Active', 'inactive' => 'Inactive']" />
            </x-admin.search>
        </x-slot:toolbar>

        <thead>
            <tr>
                <th>Brand</th>
                <th class="text-right">Active products</th>
                <th>Status</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($brands as $brand)
                <tr>
                    <td>
                        <a href="{{ route('brand.edit', $brand->id) }}" class="font-medium text-stone-900 hover:underline">{{ $brand->title }}</a>
                        <span class="block text-xs text-stone-500">/{{ $brand->slug }}</span>
                    </td>
                    <td class="text-right">{{ number_format($brand->products_count) }}</td>
                    <td><x-admin.status :value="$brand->status" /></td>
                    <td>
                        <x-admin.actions :label="$brand->title"
                            :show="$brand->status === 'active' ? route('product-brand', $brand->slug) : null"
                            :edit="route('brand.edit', $brand->id)"
                            :delete="route('brand.destroy', $brand->id)"
                            confirm="Delete this brand? Its products stay in the shop without a brand." />
                    </td>
                </tr>
            @empty
                <x-admin.empty title="No brands yet" action="Add brand" :action-url="route('brand.create')" :colspan="4">
                    Brands let customers filter products in the shop.
                </x-admin.empty>
            @endforelse
        </tbody>
    </x-admin.table>
@endsection
