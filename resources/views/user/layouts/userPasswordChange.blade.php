@extends('user.layouts.master')

@section('title', 'Change password | '.config('app.name'))
@section('account-title', 'Change password')

@section('main-content')
    <h2 class="section-title">Change password</h2>
    <p class="mt-1 text-sm text-stone-500">Use at least 8 characters.</p>

    <form method="POST" action="{{ route('user.change.password') }}" class="card mt-6 max-w-lg space-y-5 p-6">
        @csrf

        @foreach ([
            'current_password' => ['label' => 'Current password', 'autocomplete' => 'current-password'],
            'new_password' => ['label' => 'New password', 'autocomplete' => 'new-password'],
            'new_confirm_password' => ['label' => 'Confirm new password', 'autocomplete' => 'new-password'],
        ] as $field => $meta)
            <div>
                <label for="{{ $field }}" class="label">{{ $meta['label'] }}</label>
                <input id="{{ $field }}" type="password" name="{{ $field }}" autocomplete="{{ $meta['autocomplete'] }}" required
                       @if ($field === 'new_password') minlength="8" @endif
                       class="input" @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                @error($field)<p id="{{ $field }}-error" class="input-error">{{ $message }}</p>@enderror
            </div>
        @endforeach

        <div class="flex flex-wrap items-center gap-3 pt-1">
            <button type="submit" class="btn-primary"><x-icon name="lock" class="size-4" />Update password</button>
            <a href="{{ route('user') }}" class="btn-ghost">Cancel</a>
        </div>
    </form>
@endsection
