@extends('layouts.app')

@section('title', 'Laporan Penjualan')

@section('content')
<div class="page-header no-print">
    <div>
        <h1 class="page-title">Laporan Penjualan</h1>
        <p class="page-subtitle">Rekap omzet, diskon, dan laba kotor berdasarkan tanggal pembayaran diverifikasi Keuangan. Penjualan yang belum dibayar atau dibatalkan tidak dihitung.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('reports.sales.export', array_merge(request()->query(), ['type' => 'harian'])) }}" class="btn btn-outline-success"><i class="bi bi-filetype-csv me-1"></i> CSV Rekap Harian</a>
        <a href="{{ route('reports.sales.export', array_merge(request()->query(), ['type' => 'transaksi'])) }}" class="btn btn-outline-success"><i class="bi bi-filetype-csv me-1"></i> CSV Detail Transaksi</a>
        <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i> Cetak / Simpan PDF</button>
    </div>
</div>

{{-- Kop yang hanya muncul saat dicetak --}}
<div class="d-none d-print-block mb-3">
    <div class="fs-4 fw-bold">{{ config('app.name') }} &mdash; Laporan Penjualan</div>
    <div>Periode {{ $from->format('d/m/Y') }} s.d. {{ $to->format('d/m/Y') }} &middot; dicetak {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name }}</div>
</div>

<div class="card mb-3 no-print">
    <div class="card-body">
        <form method="GET" action="{{ route('reports.sales') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1" for="start_date">Dari tanggal</label>
                <input type="date" id="start_date" name="start_date" value="{{ $from->toDateString() }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1" for="end_date">Sampai tanggal</label>
                <input type="date" id="end_date" name="end_date" value="{{ $to->toDateString() }}" class="form-control">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1" for="user_id">Kasir</label>
                <select id="user_id" name="user_id" class="form-select">
                    <option value="">Semua kasir</option>
                    @foreach ($cashierOptions as $id => $name)
                        <option value="{{ $id }}" @selected((string) $filters['user_id'] === (string) $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1" for="payment_method">Metode bayar</label>
                <select id="payment_method" name="payment_method" class="form-select">
                    <option value="">Semua metode</option>
                    @foreach ($paymentMethods as $code => $label)
                        <option value="{{ $code }}" @selected($filters['payment_method'] === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button class="btn btn-primary" type="submit">Tampilkan</button>
            </div>
        </form>
    </div>
</div>

@if ($notice)
    <div class="alert alert-warning no-print">{{ $notice }}</div>
@endif

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-4">
        <x-stat-card icon="bi-receipt" color="primary" label="Jumlah Transaksi" :value="number_format($summary['trx'], 0, ',', '.')" :sub="$cancelled.' transaksi dibatalkan (tidak dihitung)'" />
    </div>
    <div class="col-sm-6 col-xl-4">
        <x-stat-card icon="bi-cash-stack" color="success" label="Omzet (setelah diskon)" :value="'Rp '.number_format($summary['revenue'], 0, ',', '.')" :sub="'Rata-rata Rp '.number_format($summary['average'], 0, ',', '.').' per transaksi'" />
    </div>
    <div class="col-sm-6 col-xl-4">
        <x-stat-card icon="bi-graph-up-arrow" color="info" label="Laba Kotor" :value="'Rp '.number_format($summary['profit'], 0, ',', '.')" :sub="'Margin '.number_format($summary['margin'], 1, ',', '.').'% dari omzet'" />
    </div>
    <div class="col-sm-6 col-xl-4">
        <x-stat-card icon="bi-tags" color="warning" label="Diskon Diberikan" :value="'Rp '.number_format($summary['discount'], 0, ',', '.')" />
    </div>
    <div class="col-sm-6 col-xl-4">
        <x-stat-card icon="bi-bag" color="secondary" label="Penjualan Kotor (sebelum diskon)" :value="'Rp '.number_format($summary['gross'], 0, ',', '.')" />
    </div>
    <div class="col-sm-6 col-xl-4">
        <x-stat-card icon="bi-box-seam" color="danger" label="Harga Pokok Barang Terjual" :value="'Rp '.number_format($summary['cogs'], 0, ',', '.')" />
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><i class="bi bi-bar-chart-line text-primary me-1"></i> Omzet per Hari</div>
    <div class="card-body">
        <div class="chart" data-chart="vbar" data-source="chart-sales"></div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-calendar-range text-primary me-1"></i> Rekap per Hari</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th class="text-end">Transaksi</th>
                            <th class="text-end">Diskon</th>
                            <th class="text-end">Omzet</th>
                            <th class="text-end">Laba Kotor</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($daily->where('trx', '>', 0) as $row)
                            <tr>
                                <td>{{ \Illuminate\Support\Carbon::parse($row['date'])->format('d/m/Y') }}</td>
                                <td class="text-end">{{ $row['trx'] }}</td>
                                <td class="text-end">@rupiah($row['discount'])</td>
                                <td class="text-end">@rupiah($row['revenue'])</td>
                                <td class="text-end">@rupiah($row['profit'])</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty-state"><i class="bi bi-inbox"></i>Tidak ada penjualan pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold">
                            <td>Total</td>
                            <td class="text-end">{{ $summary['trx'] }}</td>
                            <td class="text-end">@rupiah($summary['discount'])</td>
                            <td class="text-end">@rupiah($summary['revenue'])</td>
                            <td class="text-end">@rupiah($summary['profit'])</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-wallet2 text-primary me-1"></i> Per Metode Pembayaran</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr><th>Metode</th><th class="text-end">Transaksi</th><th class="text-end">Omzet</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($payments as $row)
                            <tr>
                                <td>{{ $row['label'] }}</td>
                                <td class="text-end">{{ $row['trx'] }}</td>
                                <td class="text-end">@rupiah($row['revenue'])</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="empty-state">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="bi bi-people text-primary me-1"></i> Per Kasir</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr><th>Kasir</th><th class="text-end">Transaksi</th><th class="text-end">Omzet</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($cashiers as $row)
                            <tr>
                                <td>{{ $row['name'] }}</td>
                                <td class="text-end">{{ $row['trx'] }}</td>
                                <td class="text-end">@rupiah($row['revenue'])</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="empty-state">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-trophy text-primary me-1"></i> 10 Produk Terlaris (berdasarkan jumlah terjual)</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead>
                <tr>
                    <th style="width:50px">No</th>
                    <th>Produk</th>
                    <th class="text-end">Terjual</th>
                    <th class="text-end">Penjualan Kotor</th>
                    <th class="text-end">Laba Kotor (sebelum diskon)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($topProducts as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $row['name'] }} <span class="small text-muted">{{ $row['sku'] }}</span></td>
                        <td class="text-end">{{ $row['qty'] }}</td>
                        <td class="text-end">@rupiah($row['revenue'])</td>
                        <td class="text-end">@rupiah($row['profit'])</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-state">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script type="application/json" id="chart-sales">@json($chart)</script>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/charts.js') }}"></script>
@endpush
