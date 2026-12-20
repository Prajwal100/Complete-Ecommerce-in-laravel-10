@extends('backend.layouts.master')

@section('title', 'Change password')

@section('main-content')
    <x-admin.page-header title="Change password" subtitle="Use at least 12 characters that you don't use on other sites." />

    <form method="POST" action="{{ route('change.password') }}" class="max-w-xl">
        @csrf
        <x-admin.form-section>
            <x-admin.input name="current_password" label="Current password" type="password" required autocomplete="current-password" />
            <x-admin.input name="new_password" label="New password" type="password" required minlength="12" autocomplete="new-password" />
            <x-admin.input name="new_confirm_password" label="Repeat new password" type="password" required autocomplete="new-password" />
        </x-admin.form-section>
        <x-admin.form-actions class="mt-6" :cancel="route('admin')" submit="Change password" />
    </form>
@endsection
