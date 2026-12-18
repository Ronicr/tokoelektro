@extends('layouts.app')

@section('title', 'Pembelian Baru')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Pembelian / Barang Masuk</h1>
        <p class="page-subtitle">Catat barang yang dibeli dari supplier. Stok akan bertambah otomatis.</p>
    </div>
    <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Daftar Pembelian</a>
</div>

<form method="POST" action="{{ route('purchases.store') }}" id="purchase-form" novalidate>
    @csrf
    <div class="card mb-3">
        <div class="card-body">
            <div class="row">
                <div class="col-md-5">
                    <x-form.select name="supplier_id" label="Supplier" :options="$suppliers" placeholder="-- Pilih supplier --" required />
                </div>
                <div class="col-md-3">
                    <x-form.input name="purchase_date" type="date" label="Tanggal Pembelian" :value="now()->toDateString()" :max="now()->toDateString()" required />
                </div>
                <div class="col-md-4">
                    <x-form.input name="notes" label="Catatan (opsional)" placeholder="mis. No. surat jalan" />
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-list-check me-1"></i> Daftar Barang</span>
            <button type="button" id="btn-add-row" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-lg me-1"></i> Tambah Baris</button>
        </div>
        <div class="card-body pb-0">
            @foreach ($errors->getMessages() as $key => $messages)
                @if ($key === 'items' || str_starts_with($key, 'items.'))
                    @foreach ($messages as $message)
                        <div class="alert alert-danger py-2 mb-2">{{ $message }}</div>
                    @endforeach
                @endif
            @endforeach
        </div>
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th class="text-center">Jumlah</th>
                        <th class="text-end">Harga Beli (Rp)</th>
                        <th class="text-end">Subtotal</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="purchase-rows"></tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="text-end fw-bold">TOTAL PEMBELIAN</td>
                        <td class="text-end fw-bold fs-5 text-nowrap" id="purchase-total">Rp 0</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="card-body border-top">
            <x-form.switch name="update_cost" label="Perbarui harga beli (HPP) produk dengan harga pada pembelian ini" :value="true"
                help="Dipakai untuk menghitung laba penjualan berikutnya (metode harga beli terakhir)." />
            <button type="submit" id="purchase-submit" class="btn btn-primary btn-lg">
                <i class="bi bi-check2-circle me-1"></i> Simpan Pembelian
            </button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
    window.PURCHASE_CONFIG = {{ \Illuminate\Support\Js::from(['products' => $products, 'old' => old('items', [])]) }};
</script>
<script src="{{ asset('assets/js/purchase.js') }}"></script>
@endpush
