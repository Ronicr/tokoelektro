@extends('layouts.app')
@section('title',$restock->reference_no)
@section('content')
<div class="page-header"><div><h1 class="page-title">{{ $restock->reference_no }}</h1><p class="page-subtitle">Status: <strong>{{ str_replace('_',' ',$restock->status) }}</strong></p></div><a href="{{ route('restocks.index') }}" class="btn btn-outline-secondary">Kembali</a></div>
<div class="row g-3"><div class="col-lg-8"><div class="card"><div class="card-header">Rincian Pengajuan</div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Produk</th><th class="text-end">Jumlah</th><th class="text-end">Harga/unit</th><th class="text-end">Subtotal</th></tr></thead><tbody>
@foreach($restock->items as $item)<tr><td>{{ $item->product->name }} <small class="text-muted">{{ $item->product->sku }}</small></td><td class="text-end">{{ $item->quantity }}</td><td class="text-end">Rp {{ number_format($item->unit_price,0,',','.') }}</td><td class="text-end">Rp {{ number_format($item->subtotal,0,',','.') }}</td></tr>@endforeach
</tbody><tfoot><tr><th colspan="3" class="text-end">TOTAL</th><th class="text-end">Rp {{ number_format($restock->total,0,',','.') }}</th></tr></tfoot></table></div></div>
@if($restock->rejection_reason)<div class="alert alert-danger mt-3"><strong>Alasan penolakan:</strong> {{ $restock->rejection_reason }}</div>@endif
</div><div class="col-lg-4"><div class="card"><div class="card-header">Jejak Persetujuan</div><div class="card-body small">
<p><strong>Pengaju:</strong><br>{{ $restock->requester->name }}<br>{{ $restock->submitted_at?->format('d/m/Y H:i') }}</p>
<p><strong>Admin:</strong><br>{{ $restock->adminApprover?->name ?? 'Belum diproses' }}<br>{{ $restock->admin_approved_at?->format('d/m/Y H:i') ?? '—' }}</p>
<p><strong>Keuangan:</strong><br>{{ $restock->financeApprover?->name ?? 'Belum diproses' }}<br>{{ $restock->finance_approved_at?->format('d/m/Y H:i') ?? '—' }}</p>
<p><strong>Penerima:</strong><br>{{ $restock->receiver?->name ?? 'Belum diterima' }}<br>{{ $restock->received_at?->format('d/m/Y H:i') ?? '—' }}</p>
@if($restock->payment_proof_path)<p class="text-success"><i class="bi bi-file-earmark-check"></i> Bukti pembayaran supplier sudah diunggah.</p><a href="{{ route('restocks.payment-proof',$restock) }}" class="btn btn-sm btn-outline-primary">Unduh bukti pembayaran</a>@endif
</div></div></div></div>

@role('admin')
@if($restock->status === 'SUBMITTED_TO_ADMIN')
<div class="card card-body mt-3"><h5>Keputusan Admin</h5><div class="d-flex flex-wrap gap-2">
<form method="POST" action="{{ route('restocks.admin-approve',$restock) }}">@csrf<button class="btn btn-success">Setujui Pengajuan</button></form>
<form method="POST" action="{{ route('restocks.admin-reject',$restock) }}" class="d-flex gap-2">@csrf<input name="rejection_reason" class="form-control" placeholder="Alasan penolakan" required minlength="5"><button class="btn btn-danger">Tolak</button></form>
</div></div>
@endif
@endrole

@role('keuangan')
@if($restock->status === 'ADMIN_APPROVED')
<div class="card card-body mt-3"><h5>Persetujuan Dana</h5>
<form method="POST" enctype="multipart/form-data" action="{{ route('restocks.finance-approve',$restock) }}">@csrf<label class="form-label">Bukti transfer / pembayaran ke supplier (PDF/JPG/PNG, maks. 5 MB)</label><input type="file" name="payment_proof" class="form-control mb-2" accept=".pdf,.jpg,.jpeg,.png" required><button class="btn btn-success">Setujui dan Catat Pembayaran</button></form>
<hr><form method="POST" action="{{ route('restocks.finance-reject',$restock) }}" class="d-flex gap-2">@csrf<input name="rejection_reason" class="form-control" placeholder="Alasan penolakan anggaran" required minlength="5"><button class="btn btn-danger">Tolak Dana</button></form>
</div>
@endif
@endrole

@role('gudang')
@if($restock->status === 'FINANCE_APPROVED')
<div class="card card-body mt-3"><h5>Konfirmasi Barang Diterima</h5><p class="text-muted small">Stok baru ditambahkan setelah konfirmasi ini berhasil. Produk dengan pelacakan serial wajib memiliki satu nomor seri untuk setiap unit.</p>
<form method="POST" action="{{ route('restocks.receive',$restock) }}">@csrf
@foreach($restock->items as $item)
@if($item->product->tracks_serial)
<div class="mb-3"><label class="form-label">{{ $item->product->name }} — {{ $item->quantity }} nomor seri/IMEI</label><textarea class="form-control" name="serial_numbers[{{ $item->id }}]" rows="3" placeholder="Satu nomor per baris atau pisahkan dengan koma" required></textarea></div>
@endif
@endforeach
<button class="btn btn-primary">Konfirmasi Barang Diterima</button></form></div>
@endif
@endrole
@endsection