<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
@hasSection('meta')
    @yield('meta')
@else
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($shopSettings?->short_des ?? ''), 155) }}">
@endif
<title>@yield('title', config('app.name'))</title>
<link rel="icon" type="image/png" href="{{ asset('images/hello-icon-128.png') }}">
<link rel="manifest" href="{{ asset('manifest.json') }}">
<meta name="theme-color" content="#1c1917">
@vite(['resources/css/shop.css', 'resources/js/shop.js'])
@stack('styles')
