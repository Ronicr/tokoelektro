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
    @if (request()->routeIs('sales.*'))
        <link rel="stylesheet" href="{{ asset('assets/css/sales.css') }}">
    @endif
    @if (request()->routeIs('dashboard') || request()->routeIs('reports.*'))
        <link rel="stylesheet" href="{{ asset('assets/css/reports.css') }}">
    @endif
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('dashboard') }}">
            <i class="bi bi-lightning-charge-fill me-2"></i>{{ config('app.name', 'ElektroStok') }}
        </a>
        @auth
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link" href="{{ route('dashboard') }}">Dashboard</a></li>
                    @if (auth()->user()->hasRole('admin', 'gudang'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('products.index') }}">Produk</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('categories.index') }}">Kategori</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('suppliers.index') }}">Supplier</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('purchases.index') }}">Pembelian</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('stock.index') }}">Stok</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('stock.movements') }}">Kartu Stok</a></li>
                    @endif
                    @if (auth()->user()->hasRole('admin', 'kasir'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('sales.index') }}">Penjualan</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('customers.index') }}">Pelanggan</a></li>
                    @endif
                    @if (auth()->user()->hasRole('admin'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('reports.sales') }}">Laporan Penjualan</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('users.index') }}">Pengguna</a></li>
                    @endif
                    @if (auth()->user()->hasRole('admin', 'gudang'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('reports.purchases') }}">Laporan Pembelian</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('reports.stock') }}">Laporan Stok</a></li>
                    @endif
                </ul>
                <div class="d-flex align-items-center gap-3 text-white">
                    <a class="btn btn-outline-light btn-sm" href="{{ route('profile.edit') }}">Profil</a>
                    <span class="small text-end">{{ auth()->user()->name }}<br><span class="text-white-50">{{ auth()->user()->role_label }}</span></span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-outline-light btn-sm" type="submit">Keluar</button>
                    </form>
                </div>
            </div>
        @endauth
    </div>
</nav>

<main class="container py-4">
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
    @if (session('warning'))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <div class="fw-semibold mb-1">Periksa kembali input berikut:</div>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>

<script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
