@extends('layouts.app')
@section('title', 'Edit Kategori')
@section('content')
<div class="mb-3"><a href="{{ route('categories.index') }}" class="text-decoration-none"><i class="bi bi-arrow-left"></i> Kembali ke kategori</a></div>
<div class="card border-0 shadow-sm"><div class="card-body p-4"><h1 class="h4 fw-bold mb-3">Edit Kategori</h1><form method="POST" action="{{ route('categories.update', $category) }}">@csrf @method('PUT') @include('categories._form', ['submitLabel' => 'Simpan Perubahan'])</form></div></div>
@endsection
