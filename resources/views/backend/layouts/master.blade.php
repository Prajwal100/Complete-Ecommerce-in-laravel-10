<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-stone-50">
@include('backend.layouts.head')

<body class="h-full text-stone-800" x-data="{ nav: false }" @keydown.escape.window="nav = false">
    <a href="#admin-main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow">Skip to content</a>

    @include('backend.layouts.sidebar')

    <div class="lg:pl-64">
        @include('backend.layouts.header')

        <main id="admin-main" class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            @include('backend.layouts.notification')
            @yield('main-content')
        </main>

        @include('backend.layouts.footer')
    </div>

    @stack('scripts')
</body>
</html>
