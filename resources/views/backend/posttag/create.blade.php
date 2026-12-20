@extends('backend.layouts.master')

@section('title', 'Add post tag')

@section('main-content')
    <x-admin.page-header title="Add post tag" :back="route('post-tag.index')" />

    <form method="POST" action="{{ route('post-tag.store') }}" class="grid max-w-2xl gap-6">
        @csrf
        <x-admin.form-section description="Tags are chosen on each post and listed on the blog.">
            <x-admin.input name="title" label="Title" :value="null" required maxlength="255" />
            <x-admin.select name="status" label="Status" :options="['active' => 'Active', 'inactive' => 'Inactive']" :value="'active'" required />
        </x-admin.form-section>
        <x-admin.form-actions :cancel="route('post-tag.index')" submit="Add tag" />
    </form>
@endsection
