@extends('backend.layouts.master')

@section('title', 'Edit post category')

@section('main-content')
    <x-admin.page-header :title="$postCategory->title" subtitle="Edit post category" :back="route('post-category.index')" />

    <form method="POST" action="{{ route('post-category.update', $postCategory->id) }}" class="grid max-w-2xl gap-6">
        @csrf
        @method('PATCH')
        <x-admin.form-section>
            <x-admin.input name="title" label="Title" :value="$postCategory->title" required maxlength="255" />
            <x-admin.select name="status" label="Status" :options="['active' => 'Active', 'inactive' => 'Inactive']" :value="$postCategory->status" required />
        </x-admin.form-section>
        <x-admin.form-actions :cancel="route('post-category.index')" submit="Save changes" />
    </form>
@endsection
