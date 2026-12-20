@extends('backend.layouts.master')

@section('title', 'Add user')

@section('main-content')
    <x-admin.page-header title="Add user" :back="route('users.index')" />

    <form method="POST" action="{{ route('users.store') }}" class="grid gap-6">
        @csrf
        @include('backend.users.form', ['user' => null])
        <x-admin.form-actions :cancel="route('users.index')" submit="Add user" />
    </form>
@endsection
