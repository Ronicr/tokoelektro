@extends('layouts.app')
@section('title', 'Detail Pelanggan')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><div><h1 class="h3 fw-bold mb-1">Detail Pelanggan</h1><p class="text-secondary mb-0">{{ $customer->name }}</p></div>@role('kasir')<a href="{{ route('customers.edit', $customer) }}" class="btn btn-primary">Edit Pelanggan</a>@endrole</div>
<div class="card border-0 shadow-sm"><div class="card-body"><dl class="row mb-0"><dt class="col-sm-3">Nama</dt><dd class="col-sm-9">{{ $customer->name }}</dd><dt class="col-sm-3">Telepon</dt><dd class="col-sm-9">{{ $customer->phone ?: '—' }}</dd><dt class="col-sm-3">Email</dt><dd class="col-sm-9">{{ $customer->email ?: '—' }}</dd><dt class="col-sm-3">Alamat</dt><dd class="col-sm-9">{{ $customer->address ?: '—' }}</dd><dt class="col-sm-3">Terdaftar</dt><dd class="col-sm-9">{{ $customer->created_at?->format('d/m/Y H:i') ?: '—' }}</dd></dl></div></div>
@endsection
