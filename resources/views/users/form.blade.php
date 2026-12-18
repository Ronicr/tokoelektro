@extends('layouts.app')

@section('title', $user->exists ? 'Ubah Pengguna' : 'Tambah Pengguna')

@section('content')
@php($isSelf = $user->exists && $user->is(auth()->user()))

<div class="page-header">
    <div>
        <h1 class="page-title">{{ $user->exists ? 'Ubah Pengguna' : 'Tambah Pengguna' }}</h1>
        <p class="page-subtitle">Atur identitas, peran, dan status akun.</p>
    </div>
    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
</div>

<div class="card" style="max-width:820px">
    <div class="card-body">
        <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" novalidate>
            @csrf
            @if ($user->exists)
                @method('PUT')
            @endif

            <div class="row">
                <div class="col-md-6"><x-form.input name="name" label="Nama Lengkap" :value="$user->name" required /></div>
                <div class="col-md-6"><x-form.input name="email" type="email" label="Email" :value="$user->email" required /></div>
            </div>
            <div class="row">
                <div class="col-md-6"><x-form.input name="phone" label="Nomor Telepon" :value="$user->phone" placeholder="mis. 081234567890" /></div>
                <div class="col-md-6">
                    <x-form.select name="role" label="Peran / Hak Akses" :options="\App\Models\User::ROLES" :value="$user->role" required :disabled="$isSelf"
                        :help="$isSelf ? 'Anda tidak dapat mengubah peran akun sendiri.' : null" />
                </div>
            </div>

            <hr class="my-3">

            <div class="row">
                <div class="col-md-6">
                    <x-form.input name="password" type="password" label="Password" :required="! $user->exists" autocomplete="new-password"
                        :help="$user->exists ? 'Kosongkan jika tidak ingin mengganti password.' : 'Minimal 8 karakter.'" />
                </div>
                <div class="col-md-6">
                    <x-form.input name="password_confirmation" type="password" label="Konfirmasi Password" :required="! $user->exists" autocomplete="new-password" />
                </div>
            </div>

            <x-form.switch name="is_active" label="Akun aktif (dapat login)" :value="$user->is_active" :disabled="$isSelf"
                :help="$isSelf ? 'Anda tidak dapat menonaktifkan akun sendiri.' : null" />

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan</button>
                <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
