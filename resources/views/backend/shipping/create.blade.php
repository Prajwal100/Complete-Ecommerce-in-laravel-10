@extends('backend.layouts.master')

@section('title', 'Add shipping option')

@section('main-content')
    <x-admin.page-header title="Add shipping option" :back="route('shipping.index')" />

    <form method="POST" action="{{ route('shipping.store') }}" class="grid gap-6">
        @csrf
        @include('backend.shipping.form', ['shipping' => null])
        <x-admin.form-actions :cancel="route('shipping.index')" submit="Add shipping option" />
    </form>
@endsection
