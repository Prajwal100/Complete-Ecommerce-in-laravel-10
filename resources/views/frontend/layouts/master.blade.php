<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    @include('frontend.layouts.head')
</head>
<body class="flex min-h-full flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-full focus:bg-ink focus:px-4 focus:py-2 focus:text-white">Skip to content</a>

    @include('frontend.layouts.header')
    @include('frontend.layouts.notification')

    <main id="main" class="flex-1">
        @yield('main-content')
    </main>

    @include('frontend.layouts.footer')

    @stack('scripts')
</body>
</html>
