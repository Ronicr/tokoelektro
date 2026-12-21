@extends('layouts.app')
@section('title', 'Pengajuan Restock')
@section('content')
<div class="page-header"><div><h1 class="page-title">Pengajuan Restock</h1><p class="page-subtitle">Alur persetujuan Gudang → Admin → Keuangan → Penerimaan Gudang.</p></div>
@role('gudang')<a href="{{ route('restocks.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Ajukan Restock</a>@endrole
</div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Referensi</th><th>Supplier</th><th>Pengaju</th><th class="text-end">Total</th><th>Status</th><th>Tanggal</th><th></th></tr></thead><tbody>
@forelse($requests as $request)
<tr><td class="fw-semibold">{{ $request->reference_no }}</td><td>{{ $request->supplier->name }}</td><td>{{ $request->requester->name }}</td><td class="text-end">Rp {{ number_format($request->total,0,',','.') }}</td><td><span class="badge {{ in_array($request->status,['ADMIN_REJECTED','FINANCE_REJECTED']) ? 'text-bg-danger' : ($request->status === 'RECEIVED' ? 'text-bg-success' : 'text-bg-warning') }}">{{ str_replace('_',' ',$request->status) }}</span></td><td>{{ $request->created_at->format('d/m/Y H:i') }}</td><td><a class="btn btn-sm btn-outline-primary" href="{{ route('restocks.show',$request) }}">Detail</a></td></tr>
@empty<tr><td colspan="7" class="text-center text-muted py-4">Belum ada pengajuan pada antrean ini.</td></tr>@endforelse
</tbody></table></div><div class="card-footer bg-white">{{ $requests->links() }}</div></div>
@endsection