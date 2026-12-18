@extends('layouts.app')

@section('title', 'Pembelian')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Pembelian / Barang Masuk</h1>
        <p class="page-subtitle">Riwayat pembelian barang dari supplier.</p>
    </div>
    <a href="{{ route('purchases.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Pembelian Baru</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <x-stat-card icon="bi-box-arrow-in-down" color="primary" label="Jumlah Pembelian" :value="number_format($summary['count'], 0, ',', '.')" />
    </div>
    <div class="col-md-4">
        <x-stat-card icon="bi-cash-coin" color="info" label="Total Nilai Pembelian" :value="'Rp '.number_format($summary['total'], 0, ',', '.')" />
    </div>
</div>

<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" action="{{ route('purchases.index') }}" class="row g-2">
            <div class="col-md-3">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="No. referensi / supplier">
                </div>
            </div>
            <div class="col-md-3">
                <select name="supplier_id" class="form-select">
                    <option value="">Semua supplier</option>
                    @foreach ($suppliers as $id => $name)
                        <option value="{{ $id }}" @selected((string) request('supplier_id') === (string) $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><input type="date" name="start_date" value="{{ request('start_date') }}" class="form-control" title="Dari tanggal"></div>
            <div class="col-md-2"><input type="date" name="end_date" value="{{ request('end_date') }}" class="form-control" title="Sampai tanggal"></div>
            <div class="col-auto">
                <button class="btn btn-primary" type="submit">Terapkan</button>
                @if (request()->hasAny(['q', 'supplier_id', 'start_date', 'end_date']))
                    <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Referensi</th>
                    <th>Tanggal</th>
                    <th>Supplier</th>
                    <th>Petugas</th>
                    <th class="text-center">Item</th>
                    <th class="text-end">Total</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($purchases as $purchase)
                    <tr>
                        <td><a href="{{ route('purchases.show', $purchase) }}" class="fw-semibold text-decoration-none">{{ $purchase->reference_no }}</a></td>
                        <td class="text-nowrap">{{ $purchase->purchase_date->format('d/m/Y') }}</td>
                        <td>{{ $purchase->supplier->name }}</td>
                        <td>{{ $purchase->user->name }}</td>
                        <td class="text-center">{{ $purchase->items_count }}</td>
                        <td class="text-end fw-semibold">Rp {{ number_format((float) ($purchase->total), 0, ',', '.') }}</td>
                        <td class="table-actions">
                            <a href="{{ route('purchases.show', $purchase) }}" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-state"><i class="bi bi-inbox"></i>Belum ada data pembelian.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer bg-white">
        @if ($purchases->hasPages())
            {{ $purchases->links() }}
        @else
            <span class="small text-muted">Total {{ $purchases->total() }} data</span>
        @endif
    </div>
</div>
@endsection
