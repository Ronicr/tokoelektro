@extends('layouts.app')
@section('title', 'Kategori')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h1 class="h3 fw-bold mb-1">Kategori Produk</h1><p class="text-secondary mb-0">Daftar kategori barang elektronik.</p></div>
    <a href="{{ route('categories.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Kategori</a>
</div>
<form method="GET" action="{{ route('categories.index') }}" class="row g-2 mb-3">
    <div class="col-sm-8 col-md-5"><input type="search" name="search" class="form-control" placeholder="Cari nama kategori..." value="{{ request('search') }}"></div>
    <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Cari</button> <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary">Reset</a></div>
</form>
<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead class="table-light"><tr><th>Nama Kategori</th><th>Deskripsi</th><th class="text-center">Jumlah Produk</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
    <tbody>
    @forelse ($categories as $category)
        <tr>
            <td class="fw-semibold">{{ $category->name }}</td><td>{{ $category->description ?: '—' }}</td>
            <td class="text-center">{{ $category->products_count }}</td>
            <td><span class="badge {{ $category->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
            <td class="text-end text-nowrap"><a href="{{ route('categories.show', $category) }}" class="btn btn-sm btn-outline-secondary">Detail</a> <a href="{{ route('categories.edit', $category) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                <form method="POST" action="{{ route('categories.destroy', $category) }}" class="d-inline" onsubmit="return confirm('Hapus kategori ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button></form>
            </td>
        </tr>
    @empty
        <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada data kategori.</td></tr>
    @endforelse
    </tbody>
</table></div><div class="card-body">{{ $categories->links() }}</div></div>
@endsection
