@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 p-lg-5">
                <p class="text-uppercase text-muted small fw-semibold mb-2">Increment 1A · Fondasi aplikasi</p>
                <h1 class="h3 fw-bold mb-3">Selamat datang, {{ auth()->user()->name }}.</h1>
                <p class="text-secondary mb-4">Autentikasi dan dasar hak akses ElektroStok telah disiapkan. Tahap berikutnya akan menambahkan modul data master seperti kategori, produk, supplier, pelanggan, dan pengelolaan pengguna.</p>
                <div class="row g-3">
                    <div class="col-md-6"><div class="border rounded p-3 h-100"><div class="small text-muted">Akun aktif</div><div class="fw-semibold">{{ auth()->user()->email }}</div></div></div>
                    <div class="col-md-6"><div class="border rounded p-3 h-100"><div class="small text-muted">Peran pengguna</div><div class="fw-semibold">{{ auth()->user()->role_label }}</div></div></div>
                </div>
                <div class="alert alert-info mt-4 mb-0">Increment 1A merupakan bagian awal dari Increment 1. Fitur data master akan ditambahkan pada tahap Increment 1B.</div>
            </div>
        </div>
    </div>
</div>
@endsection
