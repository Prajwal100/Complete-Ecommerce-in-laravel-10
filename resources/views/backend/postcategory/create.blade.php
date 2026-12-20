@extends('backend.layouts.master')

@section('title', 'Add post category')

@section('main-content')
    <x-admin.page-header title="Add post category" :back="route('post-category.index')" />

    <form method="POST" action="{{ route('post-category.store') }}" class="grid max-w-2xl gap-6">
        @csrf
        <x-admin.form-section description="Groups posts on the blog, for example News or Guides.">
            <x-admin.input name="title" label="Title" :value="null" required maxlength="255" />
            <x-admin.select name="status" label="Status" :options="['active' => 'Active', 'inactive' => 'Inactive']" :value="'active'" required />
        </x-admin.form-section>
        <x-admin.form-actions :cancel="route('post-category.index')" submit="Add category" />
    </form>
@endsection
