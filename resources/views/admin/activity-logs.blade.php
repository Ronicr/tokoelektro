@extends('layouts.app')
@section('title','Log Aktivitas')
@section('content')
<div class="page-header"><div><h1 class="page-title">Log Aktivitas Pengguna</h1><p class="page-subtitle">Jejak perubahan data dan keputusan workflow semua aktor.</p></div></div>
<form method="GET" class="row g-2 mb-3"><div class="col-md-4"><input name="event" class="form-control" value="{{ request('event') }}" placeholder="Filter jenis aktivitas"></div><div class="col-auto"><button class="btn btn-outline-primary">Filter</button></div></form>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Role</th><th>Aktivitas</th><th>Deskripsi</th><th>IP</th></tr></thead><tbody>
@forelse($logs as $log)<tr><td class="text-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td><td>{{ $log->user?->name ?? 'Pengguna dihapus' }}</td><td>{{ $log->user?->role ?? '—' }}</td><td><code>{{ $log->event }}</code></td><td>{{ $log->description }}</td><td>{{ $log->ip_address ?? '—' }}</td></tr>
@empty<tr><td colspan="6" class="text-center text-muted py-4">Belum ada aktivitas yang tercatat.</td></tr>@endforelse
</tbody></table></div><div class="card-footer bg-white">{{ $logs->links() }}</div></div>
@endsection