@extends('frontend.layouts.master')

@section('title', 'Forgot your password? | '.config('app.name'))

@section('meta')
    <meta name="robots" content="noindex">
@endsection

@section('main-content')
    <div class="bg-stone-50 py-14 sm:py-20">
        <div class="mx-auto w-full max-w-md px-4">
            <div class="card p-6 shadow-sm sm:p-10">
                <span class="mx-auto grid size-12 place-items-center rounded-full bg-stone-100 text-stone-600"><x-icon name="key" class="size-6" /></span>
                <h1 class="mt-5 text-center text-2xl font-semibold tracking-tight text-stone-900">Forgot your password?</h1>
                <p class="mt-2 text-center text-sm text-stone-600">Enter your email address and we'll send you a link to choose a new one.</p>

                @if (session('status'))
                    <div class="mt-6 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">
                        <x-icon name="check" class="mt-0.5 size-4 shrink-0" />
                        <p>{{ session('status') }}</p>
                    </div>
                @endif

                <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-6">
                    @csrf
                    <div>
                        <label for="email" class="label">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus
                            class="input" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                        @error('email')<p id="email-error" class="input-error">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="btn-primary btn-lg w-full">Send reset link</button>
                </form>
            </div>

            <p class="mt-6 text-center text-sm text-stone-600">
                Remembered it? <a href="{{ route('login.form') }}" class="link">Back to sign in</a>
            </p>
        </div>
    </div>
@endsection
