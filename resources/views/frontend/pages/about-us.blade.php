@extends('frontend.layouts.master')

@php
    // The about text comes from Settings (admin). Show it as plain paragraphs.
    $toParagraphs = function (?string $html): array {
        $text = preg_replace('#<br\s*/?>|</(p|div|li|h[1-6])>#i', "\n", html_entity_decode((string) $html));
        $lines = array_map('trim', preg_split('/\n+/', strip_tags($text)));

        return array_values(array_filter($lines, 'strlen'));
    };
    $intro = $toParagraphs($shopSettings?->short_des);
    $about = $toParagraphs($shopSettings?->description);
@endphp

@section('title', 'About us | '.config('app.name'))

@section('meta')
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(implode(' ', $intro ?: $about), 155) }}">
    <meta property="og:title" content="About {{ config('app.name') }}">
    @if ($shopSettings?->photo)
        <meta property="og:image" content="{{ url($shopSettings->photo) }}">
    @endif
@endsection

@section('main-content')
    <x-shop.page-header title="About us" :crumbs="['About us' => null]" />

    <section class="container-shop py-14 sm:py-20">
        <div class="grid items-center gap-12 lg:grid-cols-2 lg:gap-20">
            <div>
                <p class="eyebrow">Our story</p>
                <h2 class="section-title mt-2">Welcome to {{ config('app.name') }}</h2>

                @if ($intro)
                    <div class="mt-6 space-y-4 text-lg leading-8 text-stone-700">
                        @foreach ($intro as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach
                    </div>
                @endif

                @if ($about)
                    <div class="prose-shop mt-6">
                        @foreach ($about as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach
                    </div>
                @endif

                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('product-grids') }}" class="btn-primary btn-lg">Browse the shop<x-icon name="arrow-right" class="size-4" /></a>
                    <a href="{{ route('contact') }}" class="btn-secondary btn-lg">Contact us</a>
                </div>
            </div>

            @if ($shopSettings?->photo)
                <div class="overflow-hidden rounded-3xl bg-stone-100">
                    <img src="{{ $shopSettings->photo }}" alt="" class="aspect-[4/3] w-full object-cover lg:aspect-[4/5]">
                </div>
            @endif
        </div>
    </section>

    <section class="border-t border-stone-200">
        <div class="container-shop grid gap-6 py-14 sm:grid-cols-3">
            <a href="{{ route('product-grids') }}" class="card group p-6 transition hover:border-stone-900">
                <x-icon name="bag" class="size-6 text-stone-400" />
                <h3 class="mt-4 font-semibold text-stone-900">Shop</h3>
                <p class="mt-1 text-sm text-stone-600">See everything we have in store.</p>
            </a>
            <a href="{{ route('blog') }}" class="card group p-6 transition hover:border-stone-900">
                <x-icon name="document" class="size-6 text-stone-400" />
                <h3 class="mt-4 font-semibold text-stone-900">Blog</h3>
                <p class="mt-1 text-sm text-stone-600">Read our latest news and stories.</p>
            </a>
            <a href="{{ route('contact') }}" class="card group p-6 transition hover:border-stone-900">
                <x-icon name="chat" class="size-6 text-stone-400" />
                <h3 class="mt-4 font-semibold text-stone-900">Contact</h3>
                <p class="mt-1 text-sm text-stone-600">Questions? Send us a message.</p>
            </a>
        </div>
    </section>

    @include('frontend.layouts.newsletter')
@endsection
