@extends('backend.layouts.master')

@section('title', 'Edit user')

@section('main-content')
    <x-admin.page-header :title="$user->name" :subtitle="$user->email" :back="route('users.index')" />

    <form method="POST" action="{{ route('users.update', $user->id) }}" class="grid gap-6">
        @csrf
        @method('PATCH')
        @include('backend.users.form')
        <x-admin.form-actions :cancel="route('users.index')" submit="Save changes" />
    </form>
@endsection
