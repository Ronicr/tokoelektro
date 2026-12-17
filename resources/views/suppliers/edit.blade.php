@extends('layouts.app')
@section('title', 'Edit Supplier')
@section('content')
<div class="mb-3"><a href="{{ route('suppliers.index') }}" class="text-decoration-none"><i class="bi bi-arrow-left"></i> Kembali ke supplier</a></div>
<div class="card border-0 shadow-sm"><div class="card-body p-4"><h1 class="h4 fw-bold mb-3">Edit Supplier</h1><form method="POST" action="{{ route('suppliers.update', $supplier) }}">@csrf @method('PUT') @include('suppliers._form', ['submitLabel' => 'Simpan Perubahan'])</form></div></div>
@endsection
