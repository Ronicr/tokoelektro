@extends('layouts.app')

@section('title', 'Laporan Pembelian')

@section('content')
<div class="page-header no-print">
    <div>
        <h1 class="page-title">Laporan Pembelian</h1>
        <p class="page-subtitle">Rekap barang masuk dan pengeluaran pembelian per supplier.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('reports.purchases.export', request()->query()) }}" class="btn btn-outline-success"><i class="bi bi-filetype-csv me-1"></i> Ekspor CSV</a>
        <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i> Cetak / Simpan PDF</button>
    </div>
</div>

<div class="d-none d-print-block mb-3">
    <div class="fs-4 fw-bold">{{ config('app.name') }} &mdash; Laporan Pembelian</div>
    <div>Periode {{ $from->format('d/m/Y') }} s.d. {{ $to->format('d/m/Y') }} &middot; dicetak {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name }}</div>
</div>

<div class="card mb-3 no-print">
    <div class="card-body">
        <form method="GET" action="{{ route('reports.purchases') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1" for="start_date">Dari tanggal</label>
                <input type="date" id="start_date" name="start_date" value="{{ $from->toDateString() }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1" for="end_date">Sampai tanggal</label>
                <input type="date" id="end_date" name="end_date" value="{{ $to->toDateString() }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-1" for="supplier_id">Supplier</label>
                <select id="supplier_id" name="supplier_id" class="form-select">
                    <option value="">Semua supplier</option>
                    @foreach ($suppliers as $id => $name)
                        <option value="{{ $id }}" @selected((string) $filters['supplier_id'] === (string) $id)>{{ $name }}</option>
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
    <div class="col-sm-4">
        <x-stat-card icon="bi-bag-check" color="primary" label="Jumlah Pembelian" :value="number_format($summary['trx'], 0, ',', '.')" />
    </div>
    <div class="col-sm-4">
        <x-stat-card icon="bi-cash-coin" color="warning" label="Total Pengeluaran" :value="'Rp '.number_format($summary['spending'], 0, ',', '.')" />
    </div>
    <div class="col-sm-4">
        <x-stat-card icon="bi-box-arrow-in-down" color="success" label="Unit Barang Masuk" :value="number_format($summary['units'], 0, ',', '.')" />
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-truck text-primary me-1"></i> Per Supplier</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr><th>Supplier</th><th class="text-end">Pembelian</th><th class="text-end">Total</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($summary['by_supplier'] as $row)
                            <tr>
                                <td>{{ $row['name'] }}</td>
                                <td class="text-end">{{ $row['trx'] }}</td>
                                <td class="text-end">@rupiah($row['spending'])</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="empty-state">Tidak ada pembelian pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><i class="bi bi-list-ul text-primary me-1"></i> Rincian Pembelian</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>No. Referensi</th>
                            <th>Tanggal</th>
                            <th>Supplier</th>
                            <th>Petugas</th>
                            <th>Sumber / Status</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($purchases as $purchase)
                            <tr>
                                <td>
                                    @if($purchase->source === 'RESTOCK')
                                        @if(auth()->user()->hasRole('admin', 'keuangan') || (auth()->user()->hasRole('gudang') && $purchase->requested_by === auth()->id()))
                                            <a href="{{ route('restocks.show', $purchase->id) }}" class="text-decoration-none">{{ $purchase->reference_no }}</a>
                                        @else
                                            {{ $purchase->reference_no }}
                                        @endif
                                    @elseif(auth()->user()->hasRole('gudang'))
                                        <a href="{{ route('purchases.show', $purchase->id) }}" class="text-decoration-none">{{ $purchase->reference_no }}</a>
                                    @else
                                        {{ $purchase->reference_no }}
                                    @endif
                                </td>
                                <td>{{ $purchase->purchase_date?->format('d/m/Y') ?? '-' }}</td>
                                <td>{{ $purchase->supplier?->name ?? '-' }}</td>
                                <td>{{ $purchase->user?->name ?? '-' }}</td>
                                <td><span class="badge text-bg-light">{{ $purchase->source }}</span><div class="small text-muted">{{ $purchase->status }}</div></td>
                                <td class="text-end">@rupiah($purchase->total)</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty-state">Tidak ada pembelian pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold">
                            <td colspan="5" class="text-end">Total Pengeluaran</td>
                            <td class="text-end">@rupiah($summary['spending'])</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
