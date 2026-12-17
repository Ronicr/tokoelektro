@extends('layouts.app')
@section('title', 'Detail Kategori')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><div><h1 class="h3 fw-bold mb-1">Detail Kategori</h1><p class="text-secondary mb-0">{{ $category->name }}</p></div><a href="{{ route('categories.edit', $category) }}" class="btn btn-primary">Edit Kategori</a></div>
<div class="card border-0 shadow-sm mb-4"><div class="card-body"><dl class="row mb-0"><dt class="col-sm-3">Nama</dt><dd class="col-sm-9">{{ $category->name }}</dd><dt class="col-sm-3">Deskripsi</dt><dd class="col-sm-9">{{ $category->description ?: '—' }}</dd><dt class="col-sm-3">Status</dt><dd class="col-sm-9">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</dd></dl></div></div>
<h2 class="h5 fw-bold">Produk dalam kategori ini</h2><div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover mb-0"><thead class="table-light"><tr><th>SKU</th><th>Nama Produk</th><th>Stok</th></tr></thead><tbody>@forelse($category->products as $product)<tr><td>{{ $product->sku }}</td><td>{{ $product->name }}</td><td>{{ $product->stock }} {{ $product->unit }}</td></tr>@empty<tr><td colspan="3" class="text-center text-secondary py-3">Belum ada produk pada kategori ini.</td></tr>@endforelse</tbody></table></div></div>
@endsection
