@extends('backend.layouts.master')

@section('title', 'Edit post')

@section('main-content')
    <x-admin.page-header :title="$post->title" subtitle="Edit post" :back="route('post.index')">
        <x-slot:actions>
            @if ($post->status === 'active')
                <a href="{{ route('blog.detail', $post->slug) }}" target="_blank" rel="noopener" class="btn-secondary rounded-lg"><x-icon name="external" class="size-4" /> View on blog</a>
            @endif
        </x-slot:actions>
    </x-admin.page-header>

    <form method="POST" action="{{ route('post.update', $post->id) }}" class="grid gap-6">
        @csrf
        @method('PATCH')
        @include('backend.post.form')
        <x-admin.form-actions :cancel="route('post.index')" submit="Save changes" />
    </form>
@endsection
