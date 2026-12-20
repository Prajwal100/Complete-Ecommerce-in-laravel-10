@extends('frontend.layouts.master')
@section('title', 'Sign in | '.config('app.name'))

@section('main-content')
    <div class="container-shop py-12 sm:py-20">
        <div class="mx-auto max-w-md">
            <div class="text-center">
                <h1 class="text-3xl font-semibold tracking-tight text-stone-900">Welcome back</h1>
                <p class="mt-2 text-stone-600">Sign in to your account to check out and track orders.</p>
            </div>

            <form method="POST" action="{{ route('login.submit') }}" class="card mt-8 space-y-5 p-6 sm:p-8">
                @csrf
                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" @class(['input', 'border-red-400' => $errors->has('email')])>
                    @error('email')<p class="input-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <div class="mb-1.5 flex items-center justify-between">
                        <label for="password" class="text-sm font-medium text-stone-700">Password</label>
                        <a href="{{ route('password.request') }}" class="text-sm text-stone-500 hover:text-stone-900">Forgot password?</a>
                    </div>
                    <input id="password" type="password" name="password" required autocomplete="current-password" @class(['input', 'border-red-400' => $errors->has('password')])>
                    @error('password')<p class="input-error">{{ $message }}</p>@enderror
                </div>
                <label class="flex items-center gap-2.5 text-sm text-stone-700">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="size-4 rounded border-stone-300 text-stone-900 focus:ring-stone-900">
                    Keep me signed in
                </label>
                <button type="submit" class="btn-primary btn-lg w-full">Sign in</button>

                @include('frontend.partials.social-login')
            </form>

            <p class="mt-6 text-center text-sm text-stone-600">New here? <a href="{{ route('register.form') }}" class="link">Create an account</a></p>
        </div>
    </div>
@endsection
