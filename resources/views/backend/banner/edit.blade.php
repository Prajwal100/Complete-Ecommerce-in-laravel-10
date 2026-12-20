@extends('backend.layouts.master')

@section('title', 'Edit banner')

@section('main-content')
    <x-admin.page-header :title="$banner->title" subtitle="Edit banner" :back="route('banner.index')" />

    <form method="POST" action="{{ route('banner.update', $banner->id) }}" class="grid gap-6">
        @csrf
        @method('PATCH')
        @include('backend.banner.form')
        <x-admin.form-actions :cancel="route('banner.index')" submit="Save changes" />
    </form>
@endsection
