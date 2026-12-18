<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') &mdash; {{ config('app.name', 'ElektroStok') }}</title>

    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">

    @if (request()->routeIs('sales.*'))
        <link rel="stylesheet" href="{{ asset('assets/css/sales.css') }}">
    @endif
    @if (request()->routeIs('dashboard') || request()->routeIs('reports.*'))
        <link rel="stylesheet" href="{{ asset('assets/css/reports.css') }}">
    @endif

    @stack('styles')
</head>
<body>
    <div class="sidebar-backdrop"></div>

    @include('partials.sidebar')

    <div class="app-main">
        @include('partials.topbar')

        <main class="app-content">
            @include('partials.alerts')
            @yield('content')
        </main>

        <footer class="app-footer">
            &copy; {{ date('Y') }} {{ config('app.name', 'ElektroStok') }} &mdash; Sistem Informasi Penjualan, Manajemen Stok &amp; Pelaporan Barang Elektronik
        </footer>
    </div>

    <script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
