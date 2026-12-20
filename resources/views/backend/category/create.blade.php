@extends('backend.layouts.master')

@section('title', 'Add category')

@section('main-content')
    <x-admin.page-header title="Add category" :back="route('category.index')" />

    <form method="POST" action="{{ route('category.store') }}" class="grid gap-6">
        @csrf
        @include('backend.category.form', ['category' => null])
        <x-admin.form-actions :cancel="route('category.index')" submit="Add category" />
    </form>
@endsection
