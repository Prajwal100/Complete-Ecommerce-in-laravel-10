@extends('backend.layouts.master')

@section('title', 'Edit shipping option')

@section('main-content')
    <x-admin.page-header :title="$shipping->type" subtitle="Edit shipping option" :back="route('shipping.index')" />

    <form method="POST" action="{{ route('shipping.update', $shipping->id) }}" class="grid gap-6">
        @csrf
        @method('PATCH')
        @include('backend.shipping.form')
        <x-admin.form-actions :cancel="route('shipping.index')" submit="Save changes" />
    </form>
@endsection
