@extends('layouts.app')
@section('title','Produk')
@section('content')
<div class="page-header"><div><h1 class="page-title">Data Produk</h1><p class="page-subtitle">Produk baru dan perubahan produk menunggu persetujuan Admin sebelum dapat dijual.</p></div>@role('gudang')<a href="{{ route('products.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Ajukan Produk Baru</a>@endrole</div>
<form method="GET" action="{{ route('products.index') }}" class="row g-2 mb-3"><div class="col-md-4"><input type="search" name="search" class="form-control" placeholder="Cari SKU atau nama produk..." value="{{ request('search') }}"></div><div class="col-md-3"><select name="category_id" class="form-select"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></div><div class="col-md-3"><select name="approval_status" class="form-select"><option value="">Semua status persetujuan</option>@foreach(['PENDING_ADMIN','ACTIVE','REJECTED'] as $status)<option value="{{ $status }}" @selected(request('approval_status')===$status)>{{ $status }}</option>@endforeach</select></div><div class="col-auto"><button class="btn btn-outline-primary">Filter</button><a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Reset</a></div></form>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>SKU / Produk</th><th>Kategori</th><th class="text-end">Harga Jual</th><th class="text-center">Stok fisik</th><th>Persetujuan</th><th>Aksi</th></tr></thead><tbody>
@forelse($products as $product)
<tr><td><div class="fw-semibold">{{ $product->name }}</div><div class="small text-muted">{{ $product->sku }} · {{ $product->brand ?: 'Tanpa merek' }}</div></td><td>{{ $product->category->name }}</td><td class="text-end">Rp {{ number_format((float)$product->selling_price,0,',','.') }}</td><td class="text-center">{{ $product->stock }} <small class="text-muted">({{ $product->reserved_stock }} reservasi)</small></td><td><span class="badge {{ $product->approval_status==='ACTIVE' ? 'text-bg-success' : ($product->approval_status==='REJECTED' ? 'text-bg-danger' : 'text-bg-warning') }}">{{ $product->approval_status }}</span>@if($product->rejection_reason)<div class="small text-danger">{{ $product->rejection_reason }}</div>@endif</td><td class="text-nowrap"><a href="{{ route('products.show',$product) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
@role('gudang')<a href="{{ route('products.edit',$product) }}" class="btn btn-sm btn-outline-primary">Edit / Ajukan Ulang</a>@endrole
@role('admin')
@if($product->approval_status==='PENDING_ADMIN')
<form method="POST" action="{{ route('products.approve',$product) }}" class="d-inline">@csrf<button class="btn btn-sm btn-success">Setujui</button></form>
<form method="POST" action="{{ route('products.reject',$product) }}" class="d-inline-flex gap-1" onsubmit="return confirm('Tolak produk ini?')">@csrf<input name="rejection_reason" class="form-control form-control-sm" style="max-width:180px" minlength="5" placeholder="Alasan penolakan" required><button class="btn btn-sm btn-danger">Tolak</button></form>
@endif
@endrole
</td></tr>
@empty<tr><td colspan="6" class="text-center text-muted py-4">Belum ada data produk.</td></tr>@endforelse
</tbody></table></div><div class="card-footer bg-white">{{ $products->links() }}</div></div>
@endsection