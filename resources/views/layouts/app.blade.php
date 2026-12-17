<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'ElektroStok') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('dashboard') }}"><i class="bi bi-lightning-charge-fill me-2"></i>{{ config('app.name', 'ElektroStok') }}</a>
        @auth
        <div class="d-flex align-items-center gap-3 text-white">
            <span class="small">{{ auth()->user()->name }} · {{ auth()->user()->role_label }}</span>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-light btn-sm" type="submit">Keluar</button></form>
        </div>
        @endauth
    </div>
</nav>
<main class="container py-4">
    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @yield('content')
</main>
<script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/js/app.js') }}"></script>
</body>
</html>
