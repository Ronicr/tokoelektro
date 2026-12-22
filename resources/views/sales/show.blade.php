@extends('layouts.app')

@section('title', $sale->invoice_no)

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">
            {{ $sale->invoice_no }}
            <span class="badge fs-6 align-middle {{ $sale->status_badge_class }}">{{ $sale->status_label }}</span>
        </h1>
        <p class="page-subtitle">{{ $sale->sale_date->translatedFormat('l, d F Y H:i') }} WIB</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
        <a href="{{ route('sales.invoice', $sale) }}" target="_blank" class="btn btn-primary"><i class="bi bi-printer me-1"></i> Cetak Invoice</a>
        @role('admin')
            @if ($sale->status === 'PENDING_PAYMENT')
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelModal">
                    <i class="bi bi-x-octagon me-1"></i> Batalkan
                </button>
            @endif
        @endrole
    </div>
</div>

@if ($sale->is_cancelled && $errors->has('cancel_reason'))
    <div class="alert alert-warning"><i class="bi bi-info-circle me-2"></i>{{ $errors->first('cancel_reason') }}</div>
@endif

@if ($sale->is_cancelled)
    <div class="alert alert-danger">
        <i class="bi bi-x-octagon-fill me-2"></i>
        <strong>Transaksi dibatalkan</strong> pada {{ $sale->cancelled_at?->format('d/m/Y H:i') }}
        oleh {{ $sale->canceller?->name ?? '-' }}. Alasan: {{ $sale->cancel_reason }}
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">Rincian Barang</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr><th>Produk</th><th class="text-end">Harga</th><th class="text-center">Qty</th><th class="text-end">Subtotal</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($sale->items as $item)
                            <tr>
                                <td>
                                    <span class="fw-semibold">{{ $item->product->name }}</span>
                                    <div class="small text-muted">{{ $item->product->sku }}</div>
                                    @if($item->serials->isNotEmpty())
                                        <div class="small text-muted">IMEI/Serial: {{ $item->serials->pluck('serial_number')->join(', ') }}</div>
                                    @endif
                                </td>
                                <td class="text-end">@rupiah($item->price)</td>
                                <td class="text-center">{{ $item->quantity }}</td>
                                <td class="text-end">@rupiah($item->subtotal)</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header">Informasi</div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-5">Pelanggan</dt><dd class="col-7">{{ $sale->customer?->name ?? 'Umum' }}</dd>
                    <dt class="col-5">Kasir</dt><dd class="col-7">{{ $sale->cashier->name }}</dd>
                    <dt class="col-5">Metode</dt><dd class="col-7">{{ $sale->payment_label }}</dd>
                    <dt class="col-5">Catatan</dt><dd class="col-7">{{ $sale->notes ?: '-' }}</dd>
                    <dt class="col-5">Kanal</dt><dd class="col-7">{{ $sale->channel === 'ONLINE' ? 'Pesanan Online' : 'POS / Toko Fisik' }}</dd>
                    <dt class="col-5">Dikonfirmasi Kasir</dt><dd class="col-7">{{ $sale->paymentVerifier?->name ?? 'Belum dikonfirmasi' }}</dd>
                    <dt class="col-5">Waktu konfirmasi</dt><dd class="col-7">{{ $sale->payment_verified_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    @if($sale->payment_proof_path)
                        <dt class="col-5">Bukti bayar</dt><dd class="col-7"><a href="{{ route('sales.payment-proof', $sale) }}">Unduh lampiran</a></dd>
                    @endif
                    <dt class="col-5">Pengemas</dt><dd class="col-7">{{ $sale->packer?->name ?? '—' }}</dd>
                    <dt class="col-5">Nomor resi</dt><dd class="col-7">{{ $sale->shipping_tracking_no ?? 'Belum dikirim' }}</dd>
                    <dt class="col-5">Dikirim pada</dt><dd class="col-7">{{ $sale->shipped_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                </dl>
            </div>
        </div>
        <div class="card">
            <div class="card-header">Pembayaran</div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Subtotal</span><span>@rupiah($sale->subtotal)</span></div>
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Diskon</span><span>- @rupiah($sale->discount)</span></div>
                <hr class="my-2">
                <div class="d-flex justify-content-between fs-5 fw-bold mb-2"><span>Total</span><span>@rupiah($sale->total)</span></div>
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Dibayar</span><span>@rupiah($sale->paid_amount)</span></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Kembalian</span><span>@rupiah($sale->change_amount)</span></div>
                @role('admin')
                    <hr class="my-2">
                    <div class="d-flex justify-content-between"><span class="text-muted">Laba kotor</span><span class="fw-semibold text-success">@rupiah($sale->profit)</span></div>
                @endrole
            </div>
        </div>
    </div>
</div>
@if ($sale->status === 'PENDING_PAYMENT')
    <div class="alert alert-warning mt-3">Menunggu konfirmasi Kasir. Untuk pesanan online, Kasir memastikan dana sudah diterima bagian Keuangan. Gudang belum dapat memproses pesanan sebelum pembayaran dikonfirmasi.</div>
@elseif ($sale->status === 'PAID')
    <div class="alert alert-info mt-3">Pembayaran terverifikasi. Pesanan menunggu proses pengemasan Gudang.</div>
@elseif ($sale->status === 'PACKING')
    <div class="alert alert-info mt-3">Pesanan sedang dikemas oleh Gudang.</div>
@elseif ($sale->status === 'SHIPPED')
    <div class="alert alert-success mt-3">Pesanan sudah dikirim dengan nomor resi {{ $sale->shipping_tracking_no }}.</div>
@endif

@role('kasir')
    @if ($sale->status === 'PENDING_PAYMENT' && (int) $sale->user_id === (int) auth()->id())
        <div class="card card-body mt-3">
            <h5>Konfirmasi Pembayaran</h5>
            @if ($sale->channel === 'ONLINE')
                <p class="text-muted">Pastikan dana transfer/QRIS sudah benar-benar diterima bagian Keuangan. Setelah itu Kasir mengonfirmasi pesanan agar dapat diproses Gudang.</p>
            @else
                <p class="text-muted">Konfirmasi bahwa pembayaran pelanggan sudah diterima oleh Kasir.</p>
            @endif
            <form method="POST" action="{{ route('sales.confirm-payment', $sale) }}" onsubmit="return confirm('Pastikan pembayaran benar-benar sudah diterima sebelum dikonfirmasi.')">
                @csrf
                <button type="submit" class="btn btn-success"><i class="bi bi-check-circle me-1"></i> Konfirmasi Pembayaran Diterima</button>
            </form>
        </div>
    @endif
@endrole

@role('admin')
    @if ($sale->status === 'PENDING_PAYMENT')
        <div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="cancelModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('sales.cancel', $sale) }}" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="cancelModalLabel">Batalkan Transaksi {{ $sale->invoice_no }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted">Reservasi stok dan nomor seri yang belum dibayar akan dilepas. Pesanan yang sudah PAID harus melalui proses refund terpisah. Tindakan ini tidak dapat dibatalkan.</p>
                        <label for="cancel_reason" class="form-label">Alasan pembatalan <span class="required-mark">*</span></label>
                        <textarea name="cancel_reason" id="cancel_reason" rows="3" class="form-control @error('cancel_reason') is-invalid @enderror">{{ old('cancel_reason') }}</textarea>
                        @error('cancel_reason')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-danger">Ya, Batalkan Transaksi</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endrole
@endsection

@push('scripts')
@if ($errors->has('cancel_reason'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var modalEl = document.getElementById('cancelModal');
            if (modalEl && window.bootstrap) { new bootstrap.Modal(modalEl).show(); }
        });
    </script>
@endif
@endpush
