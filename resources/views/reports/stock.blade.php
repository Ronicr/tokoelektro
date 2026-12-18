@extends('layouts.app')

@section('title', 'Laporan Stok')

@section('content')
<div class="page-header no-print">
    <div>
        <h1 class="page-title">Laporan Stok</h1>
        <p class="page-subtitle">Posisi stok dan nilai persediaan saat ini (dicetak {{ now()->format('d/m/Y H:i') }}).</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('reports.stock.export', request()->query()) }}" class="btn btn-outline-success"><i class="bi bi-filetype-csv me-1"></i> Ekspor CSV</a>
        <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i> Cetak / Simpan PDF</button>
    </div>
</div>

<div class="d-none d-print-block mb-3">
    <div class="fs-4 fw-bold">{{ config('app.name') }} &mdash; Laporan Stok</div>
    <div>Per {{ now()->format('d/m/Y H:i') }} &middot; dicetak oleh {{ auth()->user()->name }}</div>
</div>

<div class="card mb-3 no-print">
    <div class="card-body">
        <form method="GET" action="{{ route('reports.stock') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small mb-1" for="q">Cari produk</label>
                <input type="text" id="q" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Nama, SKU, atau merek">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1" for="category_id">Kategori</label>
                <select id="category_id" name="category_id" class="form-select">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $id => $name)
                        <option value="{{ $id }}" @selected((string) $filters['category_id'] === (string) $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1" for="stock_status">Status stok</label>
                <select id="stock_status" name="stock_status" class="form-select">
                    <option value="">Semua</option>
                    <option value="aman" @selected($filters['stock_status'] === 'aman')>Aman</option>
                    <option value="menipis" @selected($filters['stock_status'] === 'menipis')>Menipis</option>
                    <option value="habis" @selected($filters['stock_status'] === 'habis')>Habis</option>
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button class="btn btn-primary" type="submit">Tampilkan</button>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">
        <x-stat-card icon="bi-box-seam" color="primary" label="Jumlah Produk" :value="number_format($totals['products'], 0, ',', '.')" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card icon="bi-stack" color="info" label="Total Unit Stok" :value="number_format($totals['units'], 0, ',', '.')" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card icon="bi-cash-coin" color="success" label="Nilai Persediaan (HPP)" :value="'Rp '.number_format($totals['cost_value'], 0, ',', '.')" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card icon="bi-tag" color="warning" label="Nilai Jual Potensial" :value="'Rp '.number_format($totals['retail_value'], 0, ',', '.')" />
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><i class="bi bi-diagram-3 text-primary me-1"></i> Per Kategori (seluruh produk)</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th class="text-end">Produk</th>
                    <th class="text-end">Unit</th>
                    <th class="text-end">Nilai Persediaan (HPP)</th>
                    <th class="text-end">Nilai Jual Potensial</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($byCategory as $row)
                    <tr>
                        <td>{{ $row['name'] }}</td>
                        <td class="text-end">{{ $row['product_count'] }}</td>
                        <td class="text-end">{{ $row['units'] }}</td>
                        <td class="text-end">@rupiah($row['stock_value'])</td>
                        <td class="text-end">@rupiah($row['retail_value'])</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-state">Belum ada produk.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-list-ul text-primary me-1"></i> Daftar Produk</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead>
                <tr>
                    <th style="width:50px">No</th>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th class="text-center">Stok</th>
                    <th class="text-center">Min.</th>
                    <th>Status</th>
                    <th class="text-end">Harga Beli</th>
                    <th class="text-end">Nilai Persediaan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $product->name }} <span class="small text-muted">{{ $product->sku }}</span></td>
                        <td>{{ $product->category->name }}</td>
                        <td class="text-center fw-semibold">{{ $product->stock }}</td>
                        <td class="text-center text-muted">{{ $product->min_stock }}</td>
                        <td><span class="badge {{ $product->stock_badge_class }}">{{ ucfirst($product->stock_status) }}</span></td>
                        <td class="text-end">@rupiah($product->purchase_price)</td>
                        <td class="text-end">@rupiah($product->stock * $product->purchase_price)</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty-state"><i class="bi bi-inbox"></i>Tidak ada produk yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="fw-bold">
                    <td colspan="3" class="text-end">Total</td>
                    <td class="text-center">{{ $totals['units'] }}</td>
                    <td colspan="3"></td>
                    <td class="text-end">@rupiah($totals['cost_value'])</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection
