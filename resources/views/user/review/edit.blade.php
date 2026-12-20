@extends('user.layouts.master')

@php
    $product = $review->product;
    $rate = (int) old('rate', $review->rate);
@endphp

@section('title', 'Edit review | '.config('app.name'))
@section('account-title', 'Edit review')

@section('main-content')
    <a href="{{ route('user.productreview.index') }}" class="inline-flex items-center gap-1 text-sm text-stone-500 hover:text-stone-900">
        <x-icon name="chevron-left" class="size-4" />All reviews
    </a>

    <h2 class="section-title mt-4">Edit review</h2>
    <p class="mt-1 text-sm text-stone-500">
        @if ($product)
            For <a href="{{ route('product-detail', $product->slug) }}" class="link">{{ $product->title }}</a>
        @else
            For a product that is no longer available
        @endif
    </p>

    <form action="{{ route('user.productreview.update', $review->id) }}" method="POST" class="card mt-6 max-w-2xl space-y-6 p-6">
        @csrf
        @method('PATCH')

        <fieldset>
            <legend class="label">Your rating</legend>
            {{-- Reversed so a checked star also colours the stars before it (CSS only). --}}
            <div class="flex flex-row-reverse justify-end gap-1">
                @for ($i = 5; $i >= 1; $i--)
                    <input type="radio" id="rate-{{ $i }}" name="rate" value="{{ $i }}" class="peer sr-only" @checked($rate === $i)>
                    <label for="rate-{{ $i }}" class="cursor-pointer rounded text-stone-300 transition peer-checked:text-amber-400 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-500 hover:text-amber-400" title="{{ $i }} {{ \Illuminate\Support\Str::plural('star', $i) }}">
                        <x-icon name="star" class="size-7 fill-current" /><span class="sr-only">{{ $i }} {{ \Illuminate\Support\Str::plural('star', $i) }}</span>
                    </label>
                @endfor
            </div>
            @error('rate')<p class="input-error">{{ $message }}</p>@enderror
        </fieldset>

        <div>
            <label for="review" class="label">Your review</label>
            <textarea id="review" name="review" rows="6" maxlength="2000" class="input" @error('review') aria-invalid="true" aria-describedby="review-error" @enderror>{{ old('review', $review->review) }}</textarea>
            @error('review')<p id="review-error" class="input-error">{{ $message }}</p>@enderror
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="btn-primary">Save review</button>
            <a href="{{ route('user.productreview.index') }}" class="btn-ghost">Cancel</a>
        </div>
    </form>
@endsection
