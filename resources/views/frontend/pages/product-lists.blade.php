@extends('frontend.layouts.master')
@section('title', ($heading ?? 'Shop').' | '.config('app.name'))

@section('main-content')
    @include('frontend.partials.shop')
@endsection
