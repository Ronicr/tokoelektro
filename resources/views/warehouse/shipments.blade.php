@extends('layouts.app')
@section('title','Pengemasan dan Pengiriman')
@section('content')
<div class="page-header"><div><h1 class="page-title">Pengemasan dan Pengiriman</h1><p class="page-subtitle">Hanya pesanan PAID yang dapat mulai diproses Gudang.</p></div></div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Invoice</th><th>Waktu</th><th>Pelanggan</th><th class="text-end">Total</th><th>Status</th><th>Resi</th><th>Aksi Gudang</th></tr></thead><tbody>
@forelse($sales as $sale)
<tr><td class="fw-semibold">{{ $sale->invoice_no }}<div class="small text-muted">@foreach($sale->items as $item){{ $item->product->name }} × {{ $item->quantity }}@if(!$loop->last), @endif @endforeach</div></td><td>{{ $sale->sale_date->format('d/m/Y H:i') }}</td><td>{{ $sale->customer?->name ?? 'Umum' }}</td><td class="text-end">Rp {{ number_format($sale->total,0,',','.') }}</td><td><span class="badge {{ $sale->status === 'SHIPPED' || $sale->status === 'COMPLETED' ? 'text-bg-success' : 'text-bg-warning' }}">{{ $sale->status }}</span></td><td>{{ $sale->shipping_tracking_no ?? '—' }}</td><td class="text-nowrap">
@if($sale->status === 'PAID')<form method="POST" action="{{ route('warehouse.shipments.pack',$sale) }}">@csrf<button class="btn btn-sm btn-primary">Mulai Packing</button></form>
@elseif($sale->status === 'PACKING')<form method="POST" action="{{ route('warehouse.shipments.ship',$sale) }}" class="d-flex gap-1">@csrf<input name="shipping_tracking_no" class="form-control form-control-sm" placeholder="Nomor resi" required minlength="4"><button class="btn btn-sm btn-success">Kirim</button></form>
@elseif($sale->status === 'SHIPPED')<form method="POST" action="{{ route('warehouse.shipments.complete',$sale) }}">@csrf<button class="btn btn-sm btn-success">Tandai Selesai</button></form>
@endif
</td></tr>
@empty<tr><td colspan="7" class="text-center text-muted py-4">Belum ada pesanan lunas dalam antrean Gudang.</td></tr>@endforelse
</tbody></table></div><div class="card-footer bg-white">{{ $sales->links() }}</div></div>
@endsection