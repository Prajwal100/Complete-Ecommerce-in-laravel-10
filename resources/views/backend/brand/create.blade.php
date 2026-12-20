@extends('backend.layouts.master')

@section('title', 'Add brand')

@section('main-content')
    <x-admin.page-header title="Add brand" :back="route('brand.index')" />

    <form method="POST" action="{{ route('brand.store') }}" class="grid gap-6">
        @csrf
        @include('backend.brand.form', ['brand' => null])
        <x-admin.form-actions :cancel="route('brand.index')" submit="Add brand" />
    </form>
@endsection
