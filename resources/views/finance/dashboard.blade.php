@extends('layouts.app')

@section('title', 'Dashboard Keuangan')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard Keuangan</h1>
        <p class="page-subtitle">Halo, <strong>{{ auth()->user()->name }}</strong> &mdash; Pantau ringkasan keuangan toko bulan berjalan.</p>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-cash-stack" color="success" label="Omzet Hari Ini" :value="'Rp '.number_format($todayRevenue, 0, ',', '.')" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-cash-stack" color="primary" label="Omzet Bulan Ini" :value="'Rp '.number_format($revenue, 0, ',', '.')" :sub="$transactionCount.' transaksi terverifikasi'" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-box-seam" color="warning" label="HPP Terjual" :value="'Rp '.number_format($cogs, 0, ',', '.')" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-graph-up-arrow" color="info" label="Laba Kotor" :value="'Rp '.number_format($grossProfit, 0, ',', '.')" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-receipt" color="danger" label="Biaya Operasional" :value="'Rp '.number_format($expenses, 0, ',', '.')" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-wallet2" color="success" label="Estimasi Laba Operasional" :value="'Rp '.number_format($operatingProfit, 0, ',', '.')" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-truck" color="secondary" label="Nilai Pembelian Supplier" :value="'Rp '.number_format($purchases, 0, ',', '.')" /></div>
</div>

<div class="alert alert-info">
    Omzet dihitung setelah pembayaran diverifikasi Keuangan (PAID sampai COMPLETED). Pembayaran restock dihitung sebagai pengeluaran supplier dan ditampilkan terpisah dari laba karena HPP barang terjual sudah dihitung.
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-lightning-charge text-primary me-1"></i> Pekerjaan Keuangan</div>
            <div class="card-body d-grid gap-2 align-content-start">
                <a href="{{ route('finance.payments') }}" class="btn btn-primary text-start"><i class="bi bi-shield-check me-2"></i>Verifikasi Pembayaran Pelanggan</a>
                <a href="{{ route('restocks.index') }}" class="btn btn-outline-primary text-start"><i class="bi bi-cash-stack me-2"></i>Persetujuan Dana Restock</a>
                <a href="{{ route('expenses.create') }}" class="btn btn-primary text-start"><i class="bi bi-plus-circle me-2"></i>Catat Biaya Operasional</a>
                <a href="{{ route('expenses.index') }}" class="btn btn-outline-primary text-start"><i class="bi bi-journal-text me-2"></i>Kelola Biaya Operasional</a>
                <a href="{{ route('finance.report') }}" class="btn btn-outline-primary text-start"><i class="bi bi-file-earmark-bar-graph me-2"></i>Laporan Keuangan</a>
                <a href="{{ route('reports.sales') }}" class="btn btn-outline-primary text-start"><i class="bi bi-graph-up me-2"></i>Laporan Penjualan</a>
                <a href="{{ route('reports.purchases') }}" class="btn btn-outline-primary text-start"><i class="bi bi-bag-check me-2"></i>Laporan Pembelian</a>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-shield-check text-primary me-1"></i> Batas Kewenangan</div>
            <div class="card-body">
                <p class="mb-2">Akun Keuangan dapat melihat laporan penjualan dan pembelian serta mengelola catatan biaya operasional.</p>
                <p class="mb-0 text-muted">Akun ini tidak dapat memproses POS, menerima pembelian barang, mengubah stok, mengelola produk, atau mengelola akun pengguna.</p>
            </div>
        </div>
    </div>
</div>
@endsection
