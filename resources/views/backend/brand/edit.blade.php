@extends('backend.layouts.master')

@section('title', 'Edit brand')

@section('main-content')
    <x-admin.page-header :title="$brand->title" subtitle="Edit brand" :back="route('brand.index')" />

    <form method="POST" action="{{ route('brand.update', $brand->id) }}" class="grid gap-6">
        @csrf
        @method('PATCH')
        @include('backend.brand.form')
        <x-admin.form-actions :cancel="route('brand.index')" submit="Save changes" />
    </form>
@endsection
