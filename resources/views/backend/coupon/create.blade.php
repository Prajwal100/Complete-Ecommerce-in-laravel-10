@extends('backend.layouts.master')

@section('title', 'Add coupon')

@section('main-content')
    <x-admin.page-header title="Add coupon" :back="route('coupon.index')" />

    <form method="POST" action="{{ route('coupon.store') }}" class="grid gap-6">
        @csrf
        @include('backend.coupon.form', ['coupon' => null])
        <x-admin.form-actions :cancel="route('coupon.index')" submit="Add coupon" />
    </form>
@endsection
