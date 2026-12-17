@extends('layouts.app')
@section('title', 'Tambah Supplier')
@section('content')
<div class="mb-3"><a href="{{ route('suppliers.index') }}" class="text-decoration-none"><i class="bi bi-arrow-left"></i> Kembali ke supplier</a></div>
<div class="card border-0 shadow-sm"><div class="card-body p-4"><h1 class="h4 fw-bold mb-3">Tambah Supplier</h1><form method="POST" action="{{ route('suppliers.store') }}">@csrf @include('suppliers._form', ['submitLabel' => 'Simpan'])</form></div></div>
@endsection
