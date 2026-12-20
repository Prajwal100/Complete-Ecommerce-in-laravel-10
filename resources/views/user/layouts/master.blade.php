{{--
    Customer account layout: the storefront header and footer around a
    two-column "My account" area (account nav on the left, page on the right).
    Pages set @section('title') and @section('account-title') (the breadcrumb).
--}}
@php
    $accountTitle = trim($__env->yieldContent('account-title'));
    $crumbs = $accountTitle !== ''
        ? ['My account' => route('user'), $accountTitle => null]
        : ['My account' => null];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    @include('frontend.layouts.head')
    <meta name="robots" content="noindex">
</head>
<body class="flex min-h-full flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-full focus:bg-ink focus:px-4 focus:py-2 focus:text-white">Skip to content</a>

    @include('frontend.layouts.header')

    <main id="main" class="flex-1">
        <x-shop.page-header title="My account" :crumbs="$crumbs" :subtitle="'Signed in as '.auth()->user()->email" />

        @include('frontend.layouts.notification')

        <div class="container-shop py-8 sm:py-12">
            <div class="grid gap-8 lg:grid-cols-[14rem_minmax(0,1fr)] lg:gap-12">
                @include('user.layouts.nav')

                <div class="min-w-0">
                    @yield('main-content')
                </div>
            </div>
        </div>
    </main>

    @include('frontend.layouts.footer')

    @stack('scripts')
</body>
</html>
