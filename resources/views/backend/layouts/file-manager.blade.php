@extends('backend.layouts.master')

@section('title', 'Media library')

@section('main-content')
    <x-admin.page-header title="Media library" subtitle="Upload and organise the images used for products, banners, posts and your logo." />

    <div class="card overflow-hidden">
        <iframe src="{{ url('/laravel-filemanager?type=image') }}" title="Media library" class="block h-[70vh] min-h-[500px] w-full border-0"></iframe>
    </div>
@endsection
