@extends('layouts.app')

@section('title', 'Laporan Keuangan')

@section('content')
<div class="page-header no-print">
    <div>
        <h1 class="page-title">Laporan Keuangan</h1>
        <p class="page-subtitle">Rekonsiliasi berdasarkan tanggal verifikasi pembayaran pelanggan, HPP, biaya operasional, serta pembayaran pembelian/restock.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('finance.report.export', request()->query()) }}" class="btn btn-success"><i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor CSV</a>
        <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i> Cetak / Simpan PDF</button>
    </div>
</div>

<div class="d-none d-print-block mb-3">
    <div class="fs-4 fw-bold">{{ config('app.name') }} &mdash; Laporan Keuangan</div>
    <div>Periode {{ \Illuminate\Support\Carbon::parse($from)->format('d/m/Y') }} s.d. {{ \Illuminate\Support\Carbon::parse($to)->format('d/m/Y') }} &middot; dicetak {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name }}</div>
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
    <div class="col-sm-6 col-xl-4"><x-stat-card icon="bi-cash-stack" color="success" label="Omzet Penjualan" :value="'Rp '.number_format($summary['revenue'], 0, ',', '.')" :sub="$summary['transactions'].' transaksi terverifikasi'" /></div>
    <div class="col-sm-6 col-xl-4"><x-stat-card icon="bi-box-seam" color="warning" label="HPP Barang Terjual" :value="'Rp '.number_format($summary['cogs'], 0, ',', '.')" /></div>
    <div class="col-sm-6 col-xl-4"><x-stat-card icon="bi-graph-up-arrow" color="info" label="Laba Kotor" :value="'Rp '.number_format($summary['gross_profit'], 0, ',', '.')" /></div>
    <div class="col-sm-6 col-xl-4"><x-stat-card icon="bi-receipt" color="danger" label="Biaya Operasional" :value="'Rp '.number_format($summary['expenses'], 0, ',', '.')" /></div>
    <div class="col-sm-6 col-xl-4"><x-stat-card icon="bi-wallet2" color="primary" label="Estimasi Laba Operasional" :value="'Rp '.number_format($summary['operating_profit'], 0, ',', '.')" sub="Laba kotor dikurangi biaya operasional" /></div>
    <div class="col-sm-6 col-xl-4"><x-stat-card icon="bi-truck" color="secondary" label="Nilai Pembelian Supplier" :value="'Rp '.number_format($summary['purchases'], 0, ',', '.')" sub="Pembelian lama + restock yang sudah dibayar" /></div>
</div>

<div class="alert alert-info">
    <strong>Catatan perhitungan:</strong> Omzet diakui sejak Keuangan mengubah pesanan menjadi PAID. Laba operasional = omzet terverifikasi - HPP unit terjual - biaya operasional. Pembayaran restock dihitung sebagai kas keluar supplier dan ditampilkan terpisah dari laba agar HPP tidak dikurangkan dua kali. Arus kas bersih penuh masih memerlukan rekonsiliasi saldo kas/bank awal dan kewajiban supplier.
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
</div>
@endsection
