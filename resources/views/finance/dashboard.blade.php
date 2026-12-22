@extends('layouts.app')

@section('title', 'Dashboard Keuangan')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard Keuangan</h1>
        <p class="page-subtitle">Halo, <strong>{{ auth()->user()->name }}</strong> &mdash; Kelola penerimaan dana online, persetujuan pembelian supplier, dan biaya operasional.</p>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-4">
        <x-stat-card icon="bi-bank" color="success" label="Dana Online Masuk Hari Ini" :value="'Rp '.number_format($onlineReceivedToday, 0, ',', '.')" />
    </div>
    <div class="col-sm-6 col-xl-4">
        <x-stat-card icon="bi-cash-stack" color="primary" label="Dana Online Masuk Bulan Ini" :value="'Rp '.number_format($onlineReceivedMonth, 0, ',', '.')" />
    </div>
    <div class="col-sm-6 col-xl-4">
        <x-stat-card icon="bi-hourglass-split" color="warning" label="Restok Menunggu Persetujuan" :value="$pendingRestockCount" :sub="'Total Rp '.number_format($pendingRestockTotal, 0, ',', '.')" />
    </div>
    <div class="col-sm-6 col-xl-4">
        <x-stat-card icon="bi-truck" color="secondary" label="Pembayaran Supplier Bulan Ini" :value="'Rp '.number_format($purchases, 0, ',', '.')" />
    </div>
    <div class="col-sm-6 col-xl-4">
        <x-stat-card icon="bi-receipt" color="danger" label="Biaya Operasional Bulan Ini" :value="'Rp '.number_format($expenses, 0, ',', '.')" />
    </div>
</div>

<div class="alert alert-info">
    Pembayaran online masuk langsung ke bagian Keuangan. Kasir yang mengonfirmasi status pembayaran pelanggan setelah memastikan dana diterima. Keuangan tidak memverifikasi transaksi penjualan satu per satu. Setoran tunai POS dari Kasir diserahkan langsung dan belum dicatat melalui modul setoran khusus.
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-lightning-charge text-primary me-1"></i> Pekerjaan Keuangan</div>
            <div class="card-body d-grid gap-2 align-content-start">
                <a href="{{ route('restocks.index') }}" class="btn btn-primary text-start"><i class="bi bi-cash-stack me-2"></i>Persetujuan Dana Restock</a>
                <a href="{{ route('expenses.create') }}" class="btn btn-outline-primary text-start"><i class="bi bi-plus-circle me-2"></i>Catat Biaya Operasional</a>
                <a href="{{ route('expenses.index') }}" class="btn btn-outline-primary text-start"><i class="bi bi-journal-text me-2"></i>Kelola Biaya Operasional</a>
                <a href="{{ route('finance.report') }}" class="btn btn-outline-primary text-start"><i class="bi bi-file-earmark-bar-graph me-2"></i>Laporan Keuangan</a>
                <a href="{{ route('reports.purchases') }}" class="btn btn-outline-primary text-start"><i class="bi bi-bag-check me-2"></i>Laporan Pembelian</a>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-shield-check text-primary me-1"></i> Batas Kewenangan</div>
            <div class="card-body">
                <p class="mb-2">Keuangan menyetujui pembayaran pembelian stok dari supplier, mengelola biaya operasional, dan memantau penerimaan dana online secara ringkas.</p>
                <p class="mb-0 text-muted">Konfirmasi pembayaran pelanggan dilakukan Kasir. Pemantauan transaksi dan laporan penjualan menjadi kewenangan Admin. Keuangan tidak mengoperasikan POS, stok, produk, atau akun pengguna.</p>
            </div>
        </div>
    </div>
</div>
@endsection
