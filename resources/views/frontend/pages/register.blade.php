@extends('frontend.layouts.master')
@section('title', 'Create an account | '.config('app.name'))

@section('main-content')
    <div class="container-shop py-12 sm:py-20">
        <div class="mx-auto max-w-md">
            <div class="text-center">
                <h1 class="text-3xl font-semibold tracking-tight text-stone-900">Create an account</h1>
                <p class="mt-2 text-stone-600">Save your details, check out faster and follow your orders.</p>
            </div>

            <form method="POST" action="{{ route('register.submit') }}" class="card mt-8 space-y-5 p-6 sm:p-8">
                @csrf
                <div>
                    <label for="name" class="label">Full name</label>
                    <input id="name" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" @class(['input', 'border-red-400' => $errors->has('name')])>
                    @error('name')<p class="input-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" @class(['input', 'border-red-400' => $errors->has('email')])>
                    @error('email')<p class="input-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="label">Password</label>
                    <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" aria-describedby="password-help" @class(['input', 'border-red-400' => $errors->has('password')])>
                    <p id="password-help" class="mt-1.5 text-xs text-stone-500">At least 8 characters.</p>
                    @error('password')<p class="input-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password_confirmation" class="label">Confirm password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="input">
                </div>
                <button type="submit" class="btn-primary btn-lg w-full">Create account</button>

                @include('frontend.partials.social-login')
            </form>

            <p class="mt-6 text-center text-sm text-stone-600">Already have an account? <a href="{{ route('login.form') }}" class="link">Sign in</a></p>
        </div>
    </div>
@endsection
