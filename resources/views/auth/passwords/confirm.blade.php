@extends('frontend.layouts.master')

@section('title', 'Confirm your password | '.config('app.name'))

@section('meta')
    <meta name="robots" content="noindex">
@endsection

@section('main-content')
    <div class="bg-stone-50 py-14 sm:py-20">
        <div class="mx-auto w-full max-w-md px-4">
            <div class="card p-6 shadow-sm sm:p-10">
                <span class="mx-auto grid size-12 place-items-center rounded-full bg-stone-100 text-stone-600"><x-icon name="lock" class="size-6" /></span>
                <h1 class="mt-5 text-center text-2xl font-semibold tracking-tight text-stone-900">Confirm your password</h1>
                <p class="mt-2 text-center text-sm text-stone-600">Please confirm your password before continuing.</p>

                <form method="POST" action="{{ route('password.confirm') }}" class="mt-8 space-y-6">
                    @csrf
                    <div>
                        <label for="password" class="label">Password</label>
                        <input id="password" type="password" name="password" required autocomplete="current-password" autofocus
                            class="input" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                        @error('password')<p id="password-error" class="input-error">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="btn-primary btn-lg w-full">Confirm password</button>
                </form>
            </div>

            @if (Route::has('password.request'))
                <p class="mt-6 text-center text-sm text-stone-600">
                    <a href="{{ route('password.request') }}" class="link">Forgot your password?</a>
                </p>
            @endif
        </div>
    </div>
@endsection
