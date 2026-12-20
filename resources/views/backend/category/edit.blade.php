@extends('backend.layouts.master')

@section('title', 'Edit category')

@section('main-content')
    <x-admin.page-header :title="$category->title" subtitle="Edit category" :back="route('category.index')" />

    <form method="POST" action="{{ route('category.update', $category->id) }}" class="grid gap-6">
        @csrf
        @method('PATCH')
        @include('backend.category.form')
        <x-admin.form-actions :cancel="route('category.index')" submit="Save changes" />
    </form>
@endsection
