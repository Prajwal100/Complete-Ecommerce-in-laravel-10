@extends('backend.layouts.master')

@section('title', 'Add product')

@section('main-content')
    <x-admin.page-header title="Add product" :back="route('product.index')" />

    <form method="POST" action="{{ route('product.store') }}" class="grid gap-6">
        @csrf
        @include('backend.product.form', ['product' => null])
        <x-admin.form-actions :cancel="route('product.index')" submit="Add product" />
    </form>
@endsection
