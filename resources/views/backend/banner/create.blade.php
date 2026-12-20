@extends('backend.layouts.master')

@section('title', 'Add banner')

@section('main-content')
    <x-admin.page-header title="Add banner" :back="route('banner.index')" />

    <form method="POST" action="{{ route('banner.store') }}" class="grid gap-6">
        @csrf
        @include('backend.banner.form', ['banner' => null])
        <x-admin.form-actions :cancel="route('banner.index')" submit="Add banner" />
    </form>
@endsection
