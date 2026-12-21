@extends('layouts.app')
@section('title','Verifikasi Pembayaran')
@section('content')
<div class="page-header"><div><h1 class="page-title">Verifikasi Pembayaran</h1><p class="page-subtitle">Keuangan memverifikasi pembayaran sebelum pesanan diteruskan ke Gudang.</p></div></div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Invoice</th><th>Kasir</th><th>Pelanggan</th><th>Metode</th><th class="text-end">Total</th><th>Bukti bayar</th><th></th></tr></thead><tbody>
@forelse($sales as $sale)
<tr><td class="fw-semibold">{{ $sale->invoice_no }}</td><td>{{ $sale->cashier->name }}</td><td>{{ $sale->customer?->name ?? 'Umum' }}</td><td>{{ $sale->payment_label }}</td><td class="text-end">Rp {{ number_format($sale->total,0,',','.') }}</td><td>@if($sale->payment_proof_path)<a href="{{ route('finance.payments.proof',$sale) }}" class="btn btn-sm btn-outline-secondary">Unduh bukti</a>@else<span class="text-danger">Belum ada</span>@endif</td><td><form method="POST" action="{{ route('finance.payments.verify',$sale) }}" onsubmit="return confirm('Verifikasi pembayaran dan kurangi stok fisik?')">@csrf<button class="btn btn-sm btn-success" @disabled(!$sale->payment_proof_path)>Verifikasi PAID</button></form></td></tr>
@empty<tr><td colspan="7" class="text-center text-muted py-4">Tidak ada pembayaran yang menunggu verifikasi.</td></tr>@endforelse
</tbody></table></div><div class="card-footer bg-white">{{ $sales->links() }}</div></div>
@endsection