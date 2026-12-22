@extends('layouts.app')

@section('title', 'Laporan Keuangan')

@section('content')
<div class="page-header no-print">
    <div>
        <h1 class="page-title">Laporan Keuangan</h1>
        <p class="page-subtitle">Ringkasan dana online yang diterima bagian Keuangan, biaya operasional, dan pembayaran supplier.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('finance.report.export', request()->query()) }}" class="btn btn-success"><i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor CSV</a>
        <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i> Cetak / Simpan PDF</button>
    </div>
</div>

<div class="d-none d-print-block mb-3">
    <div class="fs-4 fw-bold">{{ config('app.name') }} &mdash; Laporan Keuangan</div>
    <div>Periode {{ \\Illuminate\\Support\\Carbon::parse($from)->format('d/m/Y') }} s.d. {{ \\Illuminate\\Support\\Carbon::parse($to)->format('d/m/Y') }} &middot; dicetak {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name }}</div>
</div>

<div class="card mb-3 no-print">
    <div class="card-body">
        <form method="GET" action="{{ route('finance.report') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small mb-1" for="start_date">Dari tanggal</label>
                <input type="date" id="start_date" name="start_date" value="{{ $from }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-1" for="end_date">Sampai tanggal</label>
                <input type="date" id="end_date" name="end_date" value="{{ $to }}" class="form-control">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button class="btn btn-primary" type="submit">Tampilkan</button>
                <a href="{{ route('finance.report') }}" class="btn btn-outline-secondary">Bulan ini</a>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-bank" color="success" label="Dana Online Masuk" :value="'Rp '.number_format($summary['online_receipts'], 0, ',', '.')" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-receipt" color="danger" label="Biaya Operasional" :value="'Rp '.number_format($summary['expenses'], 0, ',', '.')" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-truck" color="secondary" label="Pembayaran Supplier" :value="'Rp '.number_format($summary['purchases'], 0, ',', '.')" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-wallet2" color="primary" label="Arus Dana Online Bersih" :value="'Rp '.number_format($summary['net_online_flow'], 0, ',', '.')" sub="Indikatif" /></div>
</div>

<div class="alert alert-info">
    Laporan ini bukan laporan penjualan. Penerimaan online ditampilkan sebagai jumlah agregat dana yang masuk langsung ke bagian Keuangan setelah dikonfirmasi Kasir. Setoran tunai POS dari Kasir belum termasuk karena belum ada modul pencatatan setoran tunai.
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-pie-chart text-primary me-1"></i> Biaya per Kategori</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Kategori</th><th class="text-end">Catatan</th><th class="text-end">Jumlah</th></tr></thead>
                    <tbody>
                        @forelse ($expenseByCategory as $row)
                            <tr><td>{{ $row->category }}</td><td class="text-end">{{ $row->item_count }}</td><td class="text-end">@rupiah($row->total)</td></tr>
                        @empty
                            <tr><td colspan="3" class="empty-state">Belum ada biaya pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot><tr class="fw-bold"><td colspan="2">Total Biaya</td><td class="text-end">@rupiah($summary['expenses'])</td></tr></tfoot>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-journal-text text-primary me-1"></i> Rincian Biaya Operasional</span>
                <a href="{{ route('expenses.index') }}" class="btn btn-sm btn-outline-primary no-print">Kelola biaya</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Tanggal</th><th>Uraian</th><th>Kategori</th><th class="text-end">Jumlah</th></tr></thead>
                    <tbody>
                        @forelse ($expenses as $expense)
                            <tr>
                                <td>{{ $expense->expense_date->format('d/m/Y') }}</td>
                                <td>{{ $expense->description }}</td>
                                <td>{{ $expense->category }}</td>
                                <td class="text-end">@rupiah($expense->amount)</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty-state">Belum ada biaya operasional pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-12">
        <div class="card">
            <div class="card-header"><i class="bi bi-truck text-primary me-1"></i> Pembayaran Restock kepada Supplier</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Referensi</th><th>Supplier</th><th>Status</th><th class="text-end">Jumlah</th></tr></thead>
                    <tbody>
                        @forelse ($restocks as $restock)
                            <tr>
                                <td>{{ $restock->reference_no }}</td>
                                <td>{{ $restock->supplier?->name ?? '-' }}</td>
                                <td>{{ $restock->status }}</td>
                                <td class="text-end">@rupiah($restock->total)</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty-state">Belum ada pembayaran restock pada periode ini.</td></tr>
                        @endforelse
                        @if ($legacyPurchaseTotal > 0)
                            <tr><td colspan="3">Riwayat pembelian lama</td><td class="text-end">@rupiah($legacyPurchaseTotal)</td></tr>
                        @endif
                    </tbody>
                    <tfoot><tr class="fw-bold"><td colspan="3">Total Pembayaran Supplier</td><td class="text-end">@rupiah($summary['purchases'])</td></tr></tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
