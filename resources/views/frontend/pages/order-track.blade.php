@extends('frontend.layouts.master')

@section('title', 'Track your order | '.config('app.name'))

@section('meta')
    <meta name="robots" content="noindex">
@endsection

@section('main-content')
    <x-shop.page-header title="Track your order" :crumbs="['Track order' => null]" />

    <div class="container-shop py-12 sm:py-16">
        <div class="mx-auto max-w-lg">
            <div class="card p-6 sm:p-8">
                <span class="grid size-12 place-items-center rounded-full bg-stone-100 text-stone-600"><x-icon name="truck" class="size-6" /></span>
                <h2 class="mt-5 text-lg font-semibold text-stone-900">Where is my order?</h2>
                <p class="mt-2 text-sm leading-6 text-stone-600">Enter the order number from your receipt or confirmation email to see its status.</p>

                <form action="{{ route('product.track.order') }}" method="POST" class="mt-6">
                    @csrf
                    <label for="order_number" class="label">Order number</label>
                    <input id="order_number" name="order_number" type="text" value="{{ old('order_number') }}" required maxlength="255" autocomplete="off"
                        placeholder="e.g. ORD-XXXXXXXXXX" class="input" @error('order_number') aria-invalid="true" aria-describedby="order_number-error" @enderror>
                    @error('order_number')<p id="order_number-error" class="input-error">{{ $message }}</p>@enderror

                    <button type="submit" class="btn-primary btn-lg mt-6 w-full">Track order</button>
                </form>
            </div>

            @if (Route::has('user.order.index'))
                <p class="mt-6 text-center text-sm text-stone-600">
                    Looking for something else? <a href="{{ route('user.order.index') }}" class="link">See all your orders</a>
                </p>
            @endif
        </div>
    </div>
@endsection
