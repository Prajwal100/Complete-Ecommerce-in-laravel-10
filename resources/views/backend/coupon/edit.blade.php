@extends('backend.layouts.master')

@section('title', 'Edit coupon')

@section('main-content')
    <x-admin.page-header :title="$coupon->code" subtitle="Edit coupon" :back="route('coupon.index')" />

    <form method="POST" action="{{ route('coupon.update', $coupon->id) }}" class="grid gap-6">
        @csrf
        @method('PATCH')
        @include('backend.coupon.form')
        <x-admin.form-actions :cancel="route('coupon.index')" submit="Save changes" />
    </form>
@endsection
