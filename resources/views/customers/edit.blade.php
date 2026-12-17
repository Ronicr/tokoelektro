@extends('layouts.app')
@section('title', 'Edit Pelanggan')
@section('content')
<div class="mb-3"><a href="{{ route('customers.index') }}" class="text-decoration-none"><i class="bi bi-arrow-left"></i> Kembali ke pelanggan</a></div>
<div class="card border-0 shadow-sm"><div class="card-body p-4"><h1 class="h4 fw-bold mb-3">Edit Pelanggan</h1><form method="POST" action="{{ route('customers.update', $customer) }}">@csrf @method('PUT') @include('customers._form', ['submitLabel' => 'Simpan Perubahan'])</form></div></div>
@endsection
