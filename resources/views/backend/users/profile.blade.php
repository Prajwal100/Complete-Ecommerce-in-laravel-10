@extends('backend.layouts.master')

@section('title', 'Your profile')

@section('main-content')
    <x-admin.page-header title="Your profile" subtitle="How you appear in the admin panel." />

    <div class="grid gap-6 lg:grid-cols-3">
        <aside class="card flex flex-col items-center p-6 text-center lg:self-start">
            <x-admin.thumb :src="$profile->photo" :alt="$profile->name" size="size-20" round />
            <p class="mt-4 font-semibold text-stone-900">{{ $profile->name }}</p>
            <p class="mt-0.5 text-sm break-all text-stone-500">{{ $profile->email }}</p>
            <p class="mt-3 inline-flex items-center gap-1.5 text-sm text-stone-600">
                <x-icon name="key" class="size-4 text-stone-400" /> {{ $profile->role === 'admin' ? 'Admin' : 'Customer' }}
            </p>
            <a href="{{ route('change.password.form') }}" class="btn-secondary btn-sm mt-5 rounded-lg"><x-icon name="lock" class="size-4" /> Change password</a>
        </aside>

        <form method="POST" action="{{ route('profile-update') }}" class="grid content-start gap-6 min-w-0 lg:col-span-2">
            @csrf
            <x-admin.form-section title="Details">
                <x-admin.input name="name" label="Name" :value="$profile->name" required maxlength="255" autocomplete="name" />
                <x-admin.input name="email" label="Email" type="email" :value="$profile->email" required readonly
                    class="bg-stone-100 text-stone-500" hint="Your sign-in email can't be changed here." />
                <x-admin.image name="photo" label="Photo" :value="$profile->photo" />
            </x-admin.form-section>
            <x-admin.form-actions submit="Save profile" />
        </form>
    </div>
@endsection
