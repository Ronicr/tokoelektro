@extends('layouts.app')

@section('title', 'Stok Barang')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Stok Barang</h1>
        <p class="page-subtitle">Posisi stok dan nilai persediaan seluruh produk.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('stock.movements') }}" class="btn btn-outline-secondary"><i class="bi bi-clock-history me-1"></i> Kartu Stok</a>
        @role('gudang')<a href="{{ route('stock.adjust') }}" class="btn btn-primary"><i class="bi bi-sliders me-1"></i> Penyesuaian Stok (Opname)</a>@endrole
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <x-stat-card icon="bi-stack" color="info" label="Total Unit (sesuai filter)" :value="number_format($summary['units'], 0, ',', '.')" />
    </div>
    <div class="col-md-4">
        <x-stat-card icon="bi-cash-coin" color="success" label="Nilai Persediaan (HPP)" :value="'Rp '.number_format($summary['value'], 0, ',', '.')" />
    </div>
</div>

<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" action="{{ route('stock.index') }}" class="row g-2">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama, SKU, atau merek...">
                </div>
            </div>
            <div class="col-md-3">
                <select name="category_id" class="form-select">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $id => $name)
                        <option value="{{ $id }}" @selected((string) request('category_id') === (string) $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="stock_status" class="form-select">
                    <option value="">Semua kondisi stok</option>
                    <option value="aman" @selected(request('stock_status') === 'aman')>Aman</option>
                    <option value="menipis" @selected(request('stock_status') === 'menipis')>Menipis</option>
                    <option value="habis" @selected(request('stock_status') === 'habis')>Habis</option>
                </select>
            </div>
            <div class="col-auto">
                <button class="btn btn-primary" type="submit">Terapkan</button>
                @if (request()->hasAny(['q', 'category_id', 'stock_status']))
                    <a href="{{ route('stock.index') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th class="text-center">Stok</th>
                    <th class="text-center">Min</th>
                    <th class="text-end">Harga Beli</th>
                    <th class="text-end">Nilai Stok</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td>
                            <a href="{{ route('products.show', $product) }}" class="fw-semibold text-decoration-none">{{ $product->name }}</a>
                            <div class="small text-muted">{{ $product->sku }}</div>
                        </td>
                        <td>{{ $product->category->name }}</td>
                        <td class="text-center fw-semibold">{{ $product->stock }}</td>
                        <td class="text-center text-muted">{{ $product->min_stock }}</td>
                        <td class="text-end text-muted">Rp {{ number_format((float) ($product->purchase_price), 0, ',', '.') }}</td>
                        <td class="text-end">Rp {{ number_format((float) ($product->stock * $product->purchase_price), 0, ',', '.') }}</td>
                        <td><span class="badge {{ $product->stock_badge_class }}">{{ ucfirst($product->stock_status) }}</span></td>
                        <td class="table-actions">
                            <a href="{{ route('stock.movements', ['product_id' => $product->id]) }}" class="btn btn-sm btn-outline-secondary" title="Kartu stok"><i class="bi bi-clock-history"></i></a>
                            @role('gudang')<a href="{{ route('stock.adjust', ['product_id' => $product->id]) }}" class="btn btn-sm btn-outline-primary" title="Koreksi hasil stok opname; bukan untuk menambah stok"><i class="bi bi-sliders"></i></a>@endrole
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty-state"><i class="bi bi-inbox"></i>Tidak ada produk yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer bg-white">
        @if ($products->hasPages())
            {{ $products->links() }}
        @else
            <span class="small text-muted">Total {{ $products->total() }} data</span>
        @endif
    </div>
</div>
@endsection
