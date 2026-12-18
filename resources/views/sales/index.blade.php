@extends('layouts.app')

@section('title', 'Riwayat Penjualan')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Riwayat Penjualan</h1>
        <p class="page-subtitle">
            @if (auth()->user()->isAdmin()) Seluruh transaksi penjualan toko. @else Transaksi yang Anda layani. @endif
        </p>
    </div>
    <a href="{{ route('sales.create') }}" class="btn btn-primary"><i class="bi bi-cart-plus me-1"></i> Transaksi Baru</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <x-stat-card icon="bi-receipt" color="primary" label="Jumlah Transaksi" :value="number_format($summary['count'], 0, ',', '.')" :sub="$summary['completed'].' selesai'" />
    </div>
    <div class="col-md-4">
        <x-stat-card icon="bi-cash-stack" color="success" label="Omzet (transaksi selesai)" :value="'Rp '.number_format($summary['revenue'], 0, ',', '.')" />
    </div>
</div>

<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" action="{{ route('sales.index') }}" class="row g-2">
            <div class="col-md-3">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="No. invoice / pelanggan">
                </div>
            </div>
            <div class="col-md-2">
                <input type="date" name="start_date" value="{{ request('start_date') }}" class="form-control" title="Dari tanggal">
            </div>
            <div class="col-md-2">
                <input type="date" name="end_date" value="{{ request('end_date') }}" class="form-control" title="Sampai tanggal">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\Sale::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="payment_method" class="form-select">
                    <option value="">Semua metode</option>
                    @foreach (\App\Models\Sale::PAYMENT_METHODS as $value => $label)
                        <option value="{{ $value }}" @selected(request('payment_method') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @if (auth()->user()->isAdmin())
                <div class="col-md-3">
                    <select name="user_id" class="form-select">
                        <option value="">Semua kasir</option>
                        @foreach ($cashiers as $id => $name)
                            <option value="{{ $id }}" @selected((string) request('user_id') === (string) $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="col-auto">
                <button class="btn btn-primary" type="submit">Terapkan</button>
                @if (request()->hasAny(['q', 'start_date', 'end_date', 'status', 'payment_method', 'user_id']))
                    <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    @if (auth()->user()->isAdmin())<th>Kasir</th>@endif
                    <th>Metode</th>
                    <th class="text-center">Item</th>
                    <th class="text-end">Total</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sales as $sale)
                    <tr>
                        <td><a href="{{ route('sales.show', $sale) }}" class="fw-semibold text-decoration-none">{{ $sale->invoice_no }}</a></td>
                        <td class="text-muted small text-nowrap">{{ $sale->sale_date->format('d/m/Y H:i') }}</td>
                        <td>{{ $sale->customer?->name ?? 'Umum' }}</td>
                        @if (auth()->user()->isAdmin())<td>{{ $sale->cashier->name }}</td>@endif
                        <td><span class="badge text-bg-light border">{{ $sale->payment_label }}</span></td>
                        <td class="text-center">{{ $sale->items_count }}</td>
                        <td class="text-end fw-semibold">@rupiah($sale->total)</td>
                        <td><span class="badge {{ $sale->is_cancelled ? 'text-bg-danger' : 'text-bg-success' }}">{{ $sale->status_label }}</span></td>
                        <td class="table-actions">
                            <a href="{{ route('sales.show', $sale) }}" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('sales.invoice', $sale) }}" target="_blank" class="btn btn-sm btn-outline-primary" title="Cetak invoice"><i class="bi bi-printer"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty-state"><i class="bi bi-receipt"></i>Belum ada transaksi yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer bg-white">
        @if ($sales->hasPages())
            {{ $sales->links() }}
        @else
            <span class="small text-muted">Total {{ $sales->total() }} data</span>
        @endif
    </div>
</div>
@endsection
