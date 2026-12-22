@extends('layouts.app')

@section('title', 'Transaksi Baru')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Transaksi Penjualan Baru</h1>
        <p class="page-subtitle">Transaksi POS selesai saat Kasir menerima pembayaran. Pesanan online menunggu konfirmasi Kasir setelah dana dipastikan diterima Keuangan.</p>
    </div>
    <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary"><i class="bi bi-receipt me-1"></i> Riwayat Penjualan</a>
</div>

<form method="POST" action="{{ route('sales.store') }}" id="pos-form" enctype="multipart/form-data" novalidate>
    @csrf
    <div class="row g-3">
        {{-- ================= Daftar produk ================= --}}
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                        <input type="search" id="pos-search" class="form-control" placeholder="Cari produk: nama atau SKU (Enter = tambah teratas)" autocomplete="off" autofocus>
                    </div>
                </div>
                <div class="table-responsive" style="max-height:620px;overflow-y:auto">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr><th>Produk</th><th class="text-end">Harga</th><th class="text-center">Stok</th><th></th></tr>
                        </thead>
                        <tbody id="pos-products"></tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ================= Keranjang & pembayaran ================= --}}
        <div class="col-lg-5">
            <div class="card pos-card" id="pos-cart-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-cart3 me-1"></i> Keranjang</span>
                    <span class="badge text-bg-primary" id="pos-count">0</span>
                </div>
                <div class="card-body pos-body">
                    @foreach ($errors->getMessages() as $key => $messages)
                        @if ($key === 'items' || str_starts_with($key, 'items.'))
                            @foreach ($messages as $message)
                                <div class="alert alert-danger py-2 mb-2">{{ $message }}</div>
                            @endforeach
                        @endif
                    @endforeach

                    <div id="pos-empty" class="text-center text-muted py-4">
                        <i class="bi bi-cart-x fs-1 d-block mb-1"></i>Keranjang masih kosong
                    </div>
                    <div id="pos-cart" class="mb-3"></div>

                    <x-form.select name="customer_id" label="Pelanggan" :options="$customers" placeholder="Pembeli umum (tanpa data)" />
                    <x-form.select name="channel" label="Sumber Pesanan" :options="['POS' => 'Penjualan Toko / POS', 'ONLINE' => 'Pesanan Online Masuk']" value="POS" required />
                    <div class="form-text mb-3">Pesanan ONLINE dicatat Kasir dari kanal luar. Dana masuk langsung ke bagian Keuangan, sedangkan Kasir mengonfirmasi setelah memastikan pembayaran diterima. Portal checkout publik belum termasuk aplikasi ini.</div>

                    <div class="row">
                        <div class="col-6">
                            <x-form.input name="discount" type="number" min="0" label="Diskon (Rp)" value="0" />
                        </div>
                        <div class="col-6">
                            <x-form.select name="payment_method" label="Metode Bayar" :options="\App\Models\Sale::PAYMENT_METHODS" value="tunai" required />
                        </div>
                    </div>

                    <div id="paid-group">
                        <x-form.input name="paid_amount" type="number" min="0" label="Jumlah Bayar (Rp)" required />
                        <button type="button" id="btn-exact" class="btn btn-sm btn-outline-secondary mb-3"><i class="bi bi-cash me-1"></i>Uang pas</button>
                    </div>

                    <x-form.input name="notes" label="Catatan (opsional)" />
                    <div class="mb-3" id="payment-proof-group" style="display:none"><label for="payment_proof" class="form-label">Bukti pembayaran online (opsional)</label><input type="file" id="payment_proof" name="payment_proof" class="form-control" accept=".jpg,.jpeg,.png,.pdf"><div class="form-text">Lampiran ini untuk arsip. Kasir tetap menjadi pihak yang mengonfirmasi setelah memastikan dana online diterima bagian Keuangan. Maks. 5 MB.</div>@error('payment_proof')<div class="text-danger small">{{ $message }}</div>@enderror</div>

                </div>

                {{-- Ringkasan & tombol simpan selalu terlihat (footer tetap) --}}
                <div class="pos-footer">
                    <div class="d-flex justify-content-between small"><span class="text-muted">Subtotal</span><span id="sum-subtotal">Rp 0</span></div>
                    <div class="d-flex justify-content-between small"><span class="text-muted">Diskon</span><span id="sum-discount">- Rp 0</span></div>
                    <div class="d-flex justify-content-between fs-4 fw-bold my-1"><span>Total</span><span id="sum-total">Rp 0</span></div>
                    <div class="d-flex justify-content-between"><span id="sum-change-label">Kembalian</span><span id="sum-change" class="fw-bold">Rp 0</span></div>
                    <button type="submit" id="pos-submit" class="btn btn-primary btn-lg w-100 mt-2" disabled>
                        <i class="bi bi-check2-circle me-1"></i> Simpan Transaksi
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Bar bawah khusus layar kecil: ringkasan keranjang + pintasan ke keranjang --}}
    <a href="#pos-cart-card" class="pos-mobile-bar d-lg-none">
        <span><i class="bi bi-cart3 me-1"></i><span id="mbar-count">0</span> item</span>
        <span class="fw-bold" id="mbar-total">Rp 0</span>
        <span>Keranjang <i class="bi bi-chevron-down"></i></span>
    </a>
</form>
@endsection

@push('scripts')
<script>
    window.POS_CONFIG = {{ \Illuminate\Support\Js::from(['products' => $products, 'old' => old('items', [])]) }};
</script>
<script src="{{ asset('assets/js/pos.js') }}"></script>
@endpush
