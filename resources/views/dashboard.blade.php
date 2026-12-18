@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="mb-4">
    <p class="text-uppercase text-muted small fw-semibold mb-1">ElektroStok</p>
    <h1 class="h3 fw-bold mb-1">Selamat datang, {{ auth()->user()->name }}.</h1>
    <p class="text-secondary mb-0">Anda masuk sebagai {{ auth()->user()->role_label }}.</p>
</div>

<div class="row g-3">
    @if (auth()->user()->hasRole('admin', 'gudang'))
        <div class="col-md-6 col-xl-4">
            <a href="{{ route('products.index') }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <div class="text-primary fs-3 mb-2"><i class="bi bi-box-seam"></i></div>
                    <h2 class="h5 text-dark">Data Produk</h2><p class="text-secondary small mb-0">Kelola SKU, harga, kategori, dan stok barang.</p>
                </div></div>
            </a>
        </div>
        <div class="col-md-6 col-xl-4">
            <a href="{{ route('categories.index') }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <div class="text-primary fs-3 mb-2"><i class="bi bi-tags"></i></div>
                    <h2 class="h5 text-dark">Kategori</h2><p class="text-secondary small mb-0">Kelompokkan produk berdasarkan kategori.</p>
                </div></div>
            </a>
        </div>
        <div class="col-md-6 col-xl-4">
            <a href="{{ route('suppliers.index') }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <div class="text-primary fs-3 mb-2"><i class="bi bi-truck"></i></div>
                    <h2 class="h5 text-dark">Supplier</h2><p class="text-secondary small mb-0">Kelola data pemasok barang elektronik.</p>
                </div></div>
            </a>
        </div>
        <div class="col-md-6 col-xl-4">
            <a href="{{ route('purchases.index') }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <div class="text-primary fs-3 mb-2"><i class="bi bi-box-arrow-in-down"></i></div>
                    <h2 class="h5 text-dark">Pembelian / Barang Masuk</h2><p class="text-secondary small mb-0">Catat pembelian dari supplier dan tambah stok.</p>
                </div></div>
            </a>
        </div>
        <div class="col-md-6 col-xl-4">
            <a href="{{ route('stock.index') }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <div class="text-primary fs-3 mb-2"><i class="bi bi-boxes"></i></div>
                    <h2 class="h5 text-dark">Manajemen Stok</h2><p class="text-secondary small mb-0">Lihat posisi stok, penyesuaian, dan kartu stok.</p>
                </div></div>
            </a>
        </div>
    @endif

    @if (auth()->user()->hasRole('admin', 'kasir'))
        <div class="col-md-6 col-xl-4">
            <a href="{{ route('sales.index') }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <div class="text-primary fs-3 mb-2"><i class="bi bi-receipt"></i></div>
                    <h2 class="h5 text-dark">Penjualan / POS</h2><p class="text-secondary small mb-0">Buat transaksi penjualan dan cetak invoice.</p>
                </div></div>
            </a>
        </div>
        <div class="col-md-6 col-xl-4">
            <a href="{{ route('customers.index') }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <div class="text-primary fs-3 mb-2"><i class="bi bi-people"></i></div>
                    <h2 class="h5 text-dark">Pelanggan</h2><p class="text-secondary small mb-0">Kelola data pelanggan toko.</p>
                </div></div>
            </a>
        </div>
    @endif
</div>

<div class="alert alert-info mt-4 mb-0">
    <strong>Increment 2A:</strong> Modul transaksi penjualan/POS dan invoice. Increment 2B menambahkan pembelian, barang masuk, penyesuaian, dan kartu stok.
</div>
@endsection
