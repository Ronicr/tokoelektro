@extends('layouts.app')

@section('title', 'Kartu Stok')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Kartu Stok</h1>
        <p class="page-subtitle">
            @if ($product)
                Riwayat pergerakan stok: <strong>{{ $product->name }}</strong> ({{ $product->sku }}) &mdash; stok saat ini <strong>{{ $product->stock }}</strong>
            @else
                Riwayat seluruh pergerakan stok (masuk, keluar, penyesuaian).
            @endif
        </p>
    </div>
    @role('gudang')<a href="{{ route('stock.adjust', $product ? ['product_id' => $product->id] : []) }}" class="btn btn-primary"><i class="bi bi-sliders me-1"></i> Penyesuaian Stok</a>@endrole
</div>

<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" action="{{ route('stock.movements') }}" class="row g-2">
            <div class="col-md-4">
                <select name="product_id" class="form-select">
                    <option value="">Semua produk</option>
                    @foreach ($productOptions as $id => $label)
                        <option value="{{ $id }}" @selected((string) request('product_id') === (string) $id)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="type" class="form-select">
                    <option value="">Semua jenis</option>
                    @foreach (\App\Models\StockMovement::TYPES as $value => $label)
                        <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><input type="date" name="start_date" value="{{ request('start_date') }}" class="form-control" title="Dari tanggal"></div>
            <div class="col-md-2"><input type="date" name="end_date" value="{{ request('end_date') }}" class="form-control" title="Sampai tanggal"></div>
            <div class="col-auto">
                <button class="btn btn-primary" type="submit">Terapkan</button>
                @if (request()->hasAny(['product_id', 'type', 'start_date', 'end_date']))
                    <a href="{{ route('stock.movements') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Produk</th>
                    <th>Jenis</th>
                    <th class="text-end">Jumlah</th>
                    <th class="text-end">Sebelum</th>
                    <th class="text-end">Sesudah</th>
                    <th>Referensi</th>
                    <th>Oleh</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($movements as $m)
                    <tr>
                        <td class="text-muted small text-nowrap">{{ $m->created_at->format('d/m/Y H:i') }}</td>
                        <td>
                            <a href="{{ route('stock.movements', ['product_id' => $m->product_id]) }}" class="fw-semibold text-decoration-none">{{ \Illuminate\Support\Str::limit($m->product->name, 30) }}</a>
                            <div class="small text-muted">{{ $m->product->sku }}</div>
                        </td>
                        <td><span class="badge {{ $m->type_badge_class }}">{{ $m->type_label }}</span></td>
                        <td class="text-end fw-bold {{ $m->quantity > 0 ? 'text-success' : 'text-danger' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}</td>
                        <td class="text-end text-muted">{{ $m->stock_before }}</td>
                        <td class="text-end fw-semibold">{{ $m->stock_after }}</td>
                        <td class="small text-nowrap">
                            @if ($m->reference_type === 'purchase' && $m->reference_id)
                                @if(auth()->user()->hasRole('gudang'))
                                    <a href="{{ route('purchases.show', $m->reference_id) }}" class="text-decoration-none">{{ $m->reference_no }}</a>
                                @else
                                    {{ $m->reference_no }}
                                @endif
                            @elseif ($m->reference_type === 'restock' && $m->reference_id)
                                @if(auth()->user()->isAdmin())
                                    <a href="{{ route('restocks.show', $m->reference_id) }}" class="text-decoration-none">{{ $m->reference_no }}</a>
                                @else
                                    {{ $m->reference_no }}
                                @endif
                            @elseif ($m->reference_type === 'sale' && $m->reference_id)
                                @if(auth()->user()->isAdmin())
                                    <a href="{{ route('sales.show', $m->reference_id) }}" class="text-decoration-none">{{ $m->reference_no }}</a>
                                @else
                                    {{ $m->reference_no }}
                                @endif
                            @else
                                -
                            @endif
                        </td>
                        <td class="small">{{ $m->user->name }}</td>
                        <td class="small text-muted">{{ \Illuminate\Support\Str::limit($m->notes, 40) ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty-state"><i class="bi bi-clock-history"></i>Belum ada pergerakan stok yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer bg-white">
        @if ($movements->hasPages())
            {{ $movements->links() }}
        @else
            <span class="small text-muted">Total {{ $movements->total() }} data</span>
        @endif
    </div>
</div>
@endsection
