@extends('layouts.app')
@section('title','Buat Pengajuan Restock')
@section('content')
<div class="page-header"><div><h1 class="page-title">Buat Pengajuan Restock</h1><p class="page-subtitle">Pilih produk aktif yang akan dibeli dari supplier. Pengajuan dikirim ke Admin dan stok baru bertambah setelah barang diterima Gudang.</p></div><a href="{{ route('restocks.index') }}" class="btn btn-outline-secondary">Kembali</a></div>
<form method="POST" action="{{ route('restocks.store') }}" class="card card-body">@csrf
<div class="mb-3"><label class="form-label">Supplier</label><select name="supplier_id" class="form-select" required><option value="">Pilih supplier</option>@foreach($suppliers as $id=>$name)<option value="{{ $id }}" @selected(old('supplier_id')==$id)>{{ $name }}</option>@endforeach</select>@error('supplier_id')<div class="text-danger small">{{ $message }}</div>@enderror</div>
<div class="alert alert-info py-2"><strong>Catatan:</strong> Semua produk aktif yang telah disetujui Admin dapat dipilih. Produk yang stoknya habis atau menipis ditandai melalui informasi stok/minimum, tetapi restock terencana tidak dibatasi hanya pada produk tersebut.</div>
<div class="mb-3"><label class="form-label">Alasan / kebutuhan restock</label><textarea name="notes" class="form-control" rows="2" required>{{ old('notes') }}</textarea>@error('notes')<div class="text-danger small">{{ $message }}</div>@enderror</div>
<div class="d-flex justify-content-between align-items-center mb-2"><h5 class="mb-0">Barang yang diajukan</h5><button type="button" class="btn btn-sm btn-outline-primary" id="add-restock-line">Tambah barang</button></div>
<div id="restock-lines"></div>
@if($products->isEmpty())
    <div class="alert alert-warning mt-2 mb-0">Belum ada produk aktif yang disetujui Admin. Ajukan produk terlebih dahulu melalui menu Produk dan tunggu persetujuan Admin.</div>
@endif
@error('items')<div class="alert alert-danger">{{ $message }}</div>@enderror
<div class="mt-3"><button class="btn btn-primary" @disabled($products->isEmpty())>Kirim ke Admin</button> <a href="{{ route('restocks.index') }}" class="btn btn-outline-secondary">Batal</a></div>
</form>
<template id="restock-line-template"><div class="row g-2 align-items-end border rounded p-2 mb-2 restock-line">
<div class="col-lg-5"><label class="form-label">Produk</label><select name="items[__INDEX__][product_id]" class="form-select" required><option value="">Pilih produk</option>@foreach($products as $product)<option value="{{ $product->id }}">{{ $product->sku }} — {{ $product->name }} (stok {{ $product->stock }} / min. {{ $product->min_stock }})</option>@endforeach</select></div>
<div class="col-5 col-lg-3"><label class="form-label">Jumlah</label><input name="items[__INDEX__][quantity]" type="number" min="1" class="form-control" value="1" required></div>
<div class="col-5 col-lg-3"><label class="form-label">Estimasi harga/unit (Rp)</label><input name="items[__INDEX__][unit_price]" type="number" min="0" class="form-control" required></div>
<div class="col-2 col-lg-1"><button type="button" class="btn btn-outline-danger remove-line" aria-label="Hapus">×</button></div></div></template>
@endsection
@push('scripts')
<script>
(function(){
 const list=document.getElementById('restock-lines'),tpl=document.getElementById('restock-line-template');
 let index=0;
 function add(){list.insertAdjacentHTML('beforeend',tpl.innerHTML.replaceAll('__INDEX__',index++));}
 document.getElementById('add-restock-line').addEventListener('click',add);
 list.addEventListener('click',e=>{if(e.target.closest('.remove-line')){e.target.closest('.restock-line').remove();}});
 add();
})();
</script>
@endpush