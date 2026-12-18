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

            <div class="mb-3">
                <label for="product_id" class="form-label">Produk <span class="required-mark">*</span></label>
                <select name="product_id" id="product_id" class="form-select @error('product_id') is-invalid @enderror">
                    <option value="">-- Pilih produk --</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" data-stock="{{ $product->stock }}" @selected((string) old('product_id', $selected) === (string) $product->id)>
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

        function update() {
            var opt = select.options[select.selectedIndex];
            var stock = opt && opt.getAttribute('data-stock');
            if (stock === null || stock === undefined || select.value === '') {
                systemStock.value = '-';
                box.style.display = 'none';
                return;
            }
            systemStock.value = stock;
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
