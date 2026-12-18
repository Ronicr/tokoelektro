@extends('layouts.app')

@section('title', $purchase->reference_no)

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ $purchase->reference_no }}</h1>
        <p class="page-subtitle">Pembelian tanggal {{ $purchase->purchase_date->translatedFormat('d F Y') }}</p>
    </div>
    <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">Rincian Barang</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr><th>Produk</th><th class="text-center">Jumlah</th><th class="text-end">Harga Beli</th><th class="text-end">Subtotal</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($purchase->items as $item)
                            <tr>
                                <td>
                                    <a href="{{ route('products.show', $item->product) }}" class="fw-semibold text-decoration-none">{{ $item->product->name }}</a>
                                    <div class="small text-muted">{{ $item->product->sku }}</div>
                                </td>
                                <td class="text-center">{{ $item->quantity }}</td>
                                <td class="text-end">Rp {{ number_format((float) ($item->purchase_price), 0, ',', '.') }}</td>
                                <td class="text-end">Rp {{ number_format((float) ($item->subtotal), 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="text-end fw-bold">TOTAL</td>
                            <td class="text-end fw-bold fs-5">Rp {{ number_format((float) ($purchase->total), 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">Informasi</div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-5">Supplier</dt><dd class="col-7">{{ $purchase->supplier->name }}</dd>
                    <dt class="col-5">Kontak</dt><dd class="col-7">{{ $purchase->supplier->contact_person ?: '-' }} {{ $purchase->supplier->phone ? '('.$purchase->supplier->phone.')' : '' }}</dd>
                    <dt class="col-5">Dicatat oleh</dt><dd class="col-7">{{ $purchase->user->name }}</dd>
                    <dt class="col-5">Dicatat pada</dt><dd class="col-7">{{ $purchase->created_at->format('d/m/Y H:i') }}</dd>
                    <dt class="col-5">Catatan</dt><dd class="col-7">{{ $purchase->notes ?: '-' }}</dd>
                </dl>
            </div>
        </div>
    </div>
</div>
@endsection
