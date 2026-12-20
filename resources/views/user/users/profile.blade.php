@extends('user.layouts.master')

@php
    $initials = collect(preg_split('/\s+/', trim($profile->name)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
@endphp

@section('title', 'Profile | '.config('app.name'))
@section('account-title', 'Profile')

@section('main-content')
    <h2 class="section-title">Profile</h2>
    <p class="mt-1 text-sm text-stone-500">Your name and photo as they appear on reviews and comments.</p>

    <form method="POST" action="{{ route('user-profile-update') }}" enctype="multipart/form-data" class="card mt-6 max-w-2xl p-6"
          x-data="{ preview: null }">
        @csrf

        <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
            <div class="relative size-20 shrink-0 overflow-hidden rounded-full bg-stone-100">
                <img x-show="preview" x-cloak :src="preview" alt="New profile photo preview" class="size-full object-cover">
                @if ($profile->photo)
                    <img x-show="! preview" src="{{ $profile->photo }}" alt="Your profile photo" class="size-full object-cover">
                @else
                    <span x-show="! preview" class="grid size-full place-items-center text-xl font-semibold text-stone-500" aria-hidden="true">{{ $initials ?: '?' }}</span>
                @endif
            </div>
            <div>
                <label for="photo" class="label">Photo</label>
                <input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp"
                       @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                       aria-describedby="photo-help{{ $errors->has('photo') ? ' photo-error' : '' }}"
                       class="block w-full text-sm text-stone-600 file:mr-4 file:rounded-full file:border file:border-stone-300 file:bg-white file:px-4 file:py-2 file:text-sm file:font-semibold file:text-stone-900 hover:file:border-stone-900">
                <p id="photo-help" class="mt-1.5 text-xs text-stone-500">JPG, PNG or WebP, up to 2 MB.</p>
                @error('photo')<p id="photo-error" class="input-error">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="mt-6 grid gap-5 sm:grid-cols-2">
            <div>
                <label for="name" class="label">Name</label>
                <input id="name" type="text" name="name" value="{{ old('name', $profile->name) }}" required minlength="2" maxlength="255" autocomplete="name" class="input" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                @error('name')<p id="name-error" class="input-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" type="email" value="{{ $profile->email }}" disabled aria-describedby="email-help" class="input disabled:bg-stone-50 disabled:text-stone-500">
                <p id="email-help" class="mt-1.5 text-xs text-stone-500">Your email address can't be changed here.</p>
            </div>
        </div>

        <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-stone-200 pt-6">
            <button type="submit" class="btn-primary">Save changes</button>
            <a href="{{ route('user.change.password.form') }}" class="link text-sm">Change password</a>
        </div>
    </form>
@endsection
