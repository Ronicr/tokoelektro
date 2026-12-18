@extends('layouts.app')
@section('title', 'Edit Produk')
@section('content')
<div class="mb-3"><a href="{{ route('products.index') }}" class="text-decoration-none"><i class="bi bi-arrow-left"></i> Kembali ke produk</a></div>
<div class="card border-0 shadow-sm"><div class="card-body p-4"><h1 class="h4 fw-bold mb-3">Edit Produk</h1><form method="POST" enctype="multipart/form-data" action="{{ route('products.update', $product) }}">@csrf @method('PUT') @include('products._form', ['submitLabel' => 'Simpan Perubahan'])</form></div></div>
@endsection
