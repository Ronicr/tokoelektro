@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Profil Saya</h1>
        <p class="page-subtitle">Perbarui data diri dan password Anda.</p>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-person-lines-fill me-1"></i> Data Diri</div>
            <div class="card-body">
                <form method="POST" action="{{ route('profile.update') }}" novalidate>
                    @csrf
                    @method('PUT')
                    <x-form.input name="name" label="Nama Lengkap" :value="$user->name" required />
                    <x-form.input name="email" type="email" label="Email" :value="$user->email" required />
                    <x-form.input name="phone" label="Nomor Telepon" :value="$user->phone" />
                    <div class="mb-3">
                        <label class="form-label">Peran</label>
                        <input type="text" class="form-control" value="{{ $user->role_label }}" disabled>
                        <div class="form-text">Peran hanya dapat diubah oleh Administrator.</div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan Perubahan</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-shield-lock me-1"></i> Ganti Password</div>
            <div class="card-body">
                <form method="POST" action="{{ route('profile.password') }}" novalidate>
                    @csrf
                    @method('PUT')
                    <x-form.input name="current_password" type="password" label="Password Saat Ini" required autocomplete="current-password" />
                    <x-form.input name="password" type="password" label="Password Baru" required autocomplete="new-password" help="Minimal 8 karakter." />
                    <x-form.input name="password_confirmation" type="password" label="Konfirmasi Password Baru" required autocomplete="new-password" />
                    <button type="submit" class="btn btn-primary"><i class="bi bi-key me-1"></i> Ganti Password</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
