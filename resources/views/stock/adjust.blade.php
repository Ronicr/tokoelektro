@extends('layouts.app')

@section('title', 'Penyesuaian Stok')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Penyesuaian Stok (Stok Opname)</h1>
        <p class="page-subtitle">Samakan stok di sistem dengan hasil hitung fisik di gudang.</p>
    </div>
    <a href="{{ route('stock.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
</div>

<div class="card" style="max-width:720px">
    <div class="card-body">
        <form method="POST" action="{{ route('stock.adjust.store') }}" id="adjust-form" novalidate>
            @csrf

            <div class="alert alert-info py-2">
                <strong>Fungsi penyesuaian stok:</strong> halaman ini khusus untuk mencatat koreksi hasil stok opname, barang rusak, atau hilang. Penambahan stok tidak dilakukan di sini. Untuk menambah persediaan dari supplier, gunakan menu <strong>Persediaan &gt; Buat Pengajuan Restock</strong>.
            </div>

            <div class="mb-3">
                <label for="product_id" class="form-label">Produk <span class="required-mark">*</span></label>
                <select name="product_id" id="product_id" class="form-select @error('product_id') is-invalid @enderror">
                    <option value="">-- Pilih produk --</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" data-stock="{{ $product->stock }}" data-tracks-serial="{{ $product->tracks_serial ? 1 : 0 }}" @selected((string) old('product_id', $selected) === (string) $product->id)>
                            {{ $product->sku }} - {{ $product->name }} (stok sistem: {{ $product->stock }})
                        </option>
                    @endforeach
                </select>
                @error('product_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="row">
                <div class="col-md-6">
                    <label class="form-label">Stok di sistem</label>
                    <input type="text" id="system-stock" class="form-control" value="-" disabled>
                </div>
                <div class="col-md-6">
                    <x-form.input name="new_stock" type="number" min="0" label="Stok fisik (hasil hitung)" required />
                </div>
            </div>

            <div class="mb-3" id="serial-adjust-fields" style="display:none">
                <label for="serial_numbers" class="form-label">Serial Number / IMEI yang dikeluarkan</label>
                <textarea name="serial_numbers" id="serial_numbers" rows="3" class="form-control" placeholder="Masukkan satu nomor per baris atau pisahkan dengan koma">{{ old('serial_numbers') }}</textarea>
                <div class="form-text">Jumlah nomor harus sama persis dengan jumlah stok yang dikurangi. Hanya nomor berstatus AVAILABLE yang dapat dipilih.</div>
                <label for="serial_disposition" class="form-label mt-2">Alasan kondisi unit</label>
                <select name="serial_disposition" id="serial_disposition" class="form-select">
                    <option value="">Pilih kondisi</option>
                    <option value="DAMAGED" @selected(old('serial_disposition') === 'DAMAGED')>Rusak</option>
                    <option value="LOST" @selected(old('serial_disposition') === 'LOST')>Hilang</option>
                </select>
            </div>

            <div class="alert alert-light border" id="diff-box" style="display:none">
                Selisih: <strong id="diff-value">0</strong> unit
            </div>

            <x-form.textarea name="notes" label="Alasan penyesuaian" rows="2" required help="Contoh: hasil stok opname akhir bulan, barang rusak, barang hilang." />

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan Penyesuaian</button>
                <a href="{{ route('stock.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var select = document.getElementById('product_id');
        var input = document.getElementById('new_stock');
        var systemStock = document.getElementById('system-stock');
        var box = document.getElementById('diff-box');
        var diffValue = document.getElementById('diff-value');
        var serialFields = document.getElementById('serial-adjust-fields');
        var serialInput = document.getElementById('serial_numbers');
        var serialDisposition = document.getElementById('serial_disposition');

        function update() {
            var opt = select.options[select.selectedIndex];
            var stock = opt && opt.getAttribute('data-stock');
            if (stock === null || stock === undefined || select.value === '') {
                systemStock.value = '-';
                box.style.display = 'none';
                return;
            }
            systemStock.value = stock;
            var tracksSerial = opt.getAttribute('data-tracks-serial') === '1';
            serialFields.style.display = tracksSerial ? 'block' : 'none';
            serialInput.required = tracksSerial && input.value !== '' && parseInt(input.value, 10) < parseInt(stock, 10);
            serialDisposition.required = serialInput.required;
            if (!tracksSerial) { serialInput.required = false; serialDisposition.required = false; serialInput.value = ''; serialDisposition.value = ''; }
            if (input.value === '') { box.style.display = 'none'; return; }
            var diff = parseInt(input.value, 10) - parseInt(stock, 10);
            diffValue.textContent = (diff > 0 ? '+' : '') + diff;
            diffValue.className = diff === 0 ? '' : (diff > 0 ? 'text-success' : 'text-danger');
            box.style.display = 'block';
        }
        select.addEventListener('change', update);
        input.addEventListener('input', update);
        update();
    })();
</script>
@endpush
