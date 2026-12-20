@extends('backend.layouts.master')

@section('title', 'Add post')

@section('main-content')
    <x-admin.page-header title="Add post" :back="route('post.index')" />

    <form method="POST" action="{{ route('post.store') }}" class="grid gap-6">
        @csrf
        @include('backend.post.form', ['post' => null])
        <x-admin.form-actions :cancel="route('post.index')" submit="Add post" />
    </form>
@endsection
