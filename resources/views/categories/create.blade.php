@extends('layouts.app')
@section('title', 'Tambah Kategori')
@section('content')
<div class="mb-3"><a href="{{ route('categories.index') }}" class="text-decoration-none"><i class="bi bi-arrow-left"></i> Kembali ke kategori</a></div>
<div class="card border-0 shadow-sm"><div class="card-body p-4"><h1 class="h4 fw-bold mb-3">Tambah Kategori</h1><form method="POST" action="{{ route('categories.store') }}">@csrf @include('categories._form', ['submitLabel' => 'Simpan'])</form></div></div>
@endsection
