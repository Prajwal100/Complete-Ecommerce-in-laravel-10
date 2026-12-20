@extends('frontend.layouts.master')

@section('title', 'Choose a new password | '.config('app.name'))

@section('meta')
    <meta name="robots" content="noindex">
@endsection

@section('main-content')
    <div class="bg-stone-50 py-14 sm:py-20">
        <div class="mx-auto w-full max-w-md px-4">
            <div class="card p-6 shadow-sm sm:p-10">
                <span class="mx-auto grid size-12 place-items-center rounded-full bg-stone-100 text-stone-600"><x-icon name="lock" class="size-6" /></span>
                <h1 class="mt-5 text-center text-2xl font-semibold tracking-tight text-stone-900">Choose a new password</h1>
                <p class="mt-2 text-center text-sm text-stone-600">Enter your email and the new password you'd like to use.</p>

                <form method="POST" action="{{ route('password.update') }}" class="mt-8 space-y-5">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    <div>
                        <label for="email" class="label">Email</label>
                        <input id="email" type="email" name="email" value="{{ $email ?? old('email') }}" required autocomplete="email" autofocus
                            class="input" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                        @error('email')<p id="email-error" class="input-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="password" class="label">New password</label>
                        <input id="password" type="password" name="password" required autocomplete="new-password"
                            class="input" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                        @error('password')<p id="password-error" class="input-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="password-confirm" class="label">Confirm new password</label>
                        <input id="password-confirm" type="password" name="password_confirmation" required autocomplete="new-password" class="input">
                    </div>

                    <button type="submit" class="btn-primary btn-lg w-full">Reset password</button>
                </form>
            </div>

            <p class="mt-6 text-center text-sm text-stone-600">
                <a href="{{ route('login.form') }}" class="link">Back to sign in</a>
            </p>
        </div>
    </div>
@endsection
