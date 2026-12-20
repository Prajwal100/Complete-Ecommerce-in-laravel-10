@extends('backend.layouts.master')

@section('title', 'Edit product')

@section('main-content')
    <x-admin.page-header :title="$product->title" subtitle="Edit product" :back="route('product.index')">
        <x-slot:actions>
            @if ($product->status === 'active')
                <a href="{{ route('product-detail', $product->slug) }}" target="_blank" rel="noopener" class="btn-secondary rounded-lg"><x-icon name="external" class="size-4" /> View in shop</a>
            @endif
        </x-slot:actions>
    </x-admin.page-header>

    <form method="POST" action="{{ route('product.update', $product->id) }}" class="grid gap-6">
        @csrf
        @method('PATCH')
        @include('backend.product.form')
        <x-admin.form-actions :cancel="route('product.index')" submit="Save changes" />
    </form>
@endsection
