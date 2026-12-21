@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Manajemen Pengguna</h1>
        <p class="page-subtitle">Kelola akun dan hak akses (Administrator, Kasir, Petugas Gudang, dan Keuangan).</p>
    </div>
    <a href="{{ route('users.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Tambah Pengguna</a>
</div>

<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" action="{{ route('users.index') }}" class="row g-2">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama atau email...">
                </div>
            </div>
            <div class="col-md-3">
                <select name="role" class="form-select">
                    <option value="">Semua peran</option>
                    @foreach (\App\Models\User::ROLES as $value => $label)
                        <option value="{{ $value }}" @selected(request('role') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">Semua status</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <div class="col-auto">
                <button class="btn btn-primary" type="submit">Terapkan</button>
                @if (request()->hasAny(['q', 'role', 'status']))
                    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th style="width:60px">No</th>
                    <th>Pengguna</th>
                    <th>Peran</th>
                    <th>Telepon</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>{{ $users->firstItem() + $loop->index }}</td>
                        <td>
                            <div class="fw-semibold">{{ $user->name }} @if ($user->is(auth()->user()))<span class="badge text-bg-info ms-1">Anda</span>@endif</div>
                            <div class="small text-muted">{{ $user->email }}</div>
                        </td>
                        <td>
                            <span class="badge {{ $user->role === 'admin' ? 'text-bg-primary' : ($user->role === 'gudang' ? 'text-bg-secondary' : ($user->role === 'keuangan' ? 'text-bg-warning' : 'text-bg-dark')) }}">{{ $user->role_label }}</span>
                        </td>
                        <td>{{ $user->phone ?: '-' }}</td>
                        <td>
                            @if ($user->is_active)
                                <span class="badge text-bg-success">Aktif</span>
                            @else
                                <span class="badge text-bg-danger">Nonaktif</span>
                            @endif
                        </td>
                        <td class="table-actions">
                            <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-outline-primary" title="Ubah"><i class="bi bi-pencil-square"></i></a>
                            @unless ($user->is(auth()->user()))
                                <form method="POST" action="{{ route('users.destroy', $user) }}" data-confirm="Hapus pengguna ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-state"><i class="bi bi-inbox"></i>Tidak ada pengguna yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer bg-white">
        @if ($users->hasPages())
            {{ $users->links() }}
        @else
            <span class="small text-muted">Total {{ $users->total() }} data</span>
        @endif
    </div>
</div>
@endsection
