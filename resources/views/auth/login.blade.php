@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<div class="auth-wrap">
    <div class="auth-brand-panel">
        <div class="d-flex align-items-center gap-3 mb-4">
            <span class="brand-icon" style="width:52px;height:52px;font-size:1.5rem"><i class="bi bi-lightning-charge-fill"></i></span>
            <span class="fs-4 fw-bold">{{ config('app.name') }}</span>
        </div>
        <h1>Penjualan, Stok &amp; Laporan Barang Elektronik</h1>
        <p class="lead mt-2" style="color:#cbd5e1">Satu sistem untuk mencatat transaksi, memantau persediaan, dan menyusun laporan toko elektronik Anda.</p>
        <div class="feature"><i class="bi bi-cart-check"></i><div>Transaksi penjualan cepat dengan pengecekan stok otomatis</div></div>
        <div class="feature"><i class="bi bi-box-seam"></i><div>Manajemen stok &amp; pembelian dari supplier yang tercatat rapi</div></div>
        <div class="feature"><i class="bi bi-graph-up-arrow"></i><div>Laporan penjualan, stok, dan laba yang siap dicetak</div></div>
        <div class="feature"><i class="bi bi-shield-lock"></i><div>Hak akses berbeda untuk Admin, Kasir, dan Petugas Gudang</div></div>
    </div>

    <div class="auth-form-panel">
        <div class="auth-card">
            <h2 class="fw-bold mb-1">Selamat datang</h2>
            <p class="text-muted mb-4">Silakan masuk untuk melanjutkan.</p>

            @if (session('success'))
                <div class="alert alert-success py-2"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}"
                           class="form-control form-control-lg @error('email') is-invalid @enderror"
                           placeholder="nama@email.com" autofocus autocomplete="username">
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" name="password" id="password"
                           class="form-control form-control-lg @error('password') is-invalid @enderror"
                           placeholder="Masukkan password" autocomplete="current-password">
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                    <label class="form-check-label" for="remember">Ingat saya</label>
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-100">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                </button>
            </form>

            @if (app()->environment('local'))
                <div class="demo-box mt-4">
                    <div class="fw-semibold mb-1"><i class="bi bi-info-circle me-1"></i>Akun demo (hanya tampil di mode local)</div>
                    <div>Admin &nbsp;: admin@elektrostok.test</div>
                    <div>Kasir &nbsp;&nbsp;: kasir@elektrostok.test</div>
                    <div>Gudang : gudang@elektrostok.test</div>
                    <div class="text-muted mt-1">Password semua akun: <code>password</code></div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
