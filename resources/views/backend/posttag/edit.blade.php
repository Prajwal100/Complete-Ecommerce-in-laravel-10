@extends('backend.layouts.master')

@section('title', 'Edit post tag')

@section('main-content')
    <x-admin.page-header :title="$postTag->title" subtitle="Edit post tag" :back="route('post-tag.index')" />

    <form method="POST" action="{{ route('post-tag.update', $postTag->id) }}" class="grid max-w-2xl gap-6">
        @csrf
        @method('PATCH')
        <x-admin.form-section>
            <x-admin.input name="title" label="Title" :value="$postTag->title" required maxlength="255" />
            <x-admin.select name="status" label="Status" :options="['active' => 'Active', 'inactive' => 'Inactive']" :value="$postTag->status" required />
        </x-admin.form-section>
        <x-admin.form-actions :cancel="route('post-tag.index')" submit="Save changes" />
    </form>
@endsection
