@extends('layouts.app')

@section('title', $expense->exists ? 'Ubah Biaya Operasional' : 'Catat Biaya Operasional')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ $expense->exists ? 'Ubah Biaya Operasional' : 'Catat Biaya Operasional' }}</h1>
        <p class="page-subtitle">Masukkan pengeluaran toko sesuai bukti transaksi.</p>
    </div>
    <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
</div>

<div class="card" style="max-width:850px">
    <div class="card-body">
        <form method="POST" action="{{ $expense->exists ? route('expenses.update', $expense) : route('expenses.store') }}">
            @csrf
            @if ($expense->exists) @method('PUT') @endif

            <div class="row g-3">
                <div class="col-md-8">
                    <label for="description" class="form-label">Uraian biaya <span class="text-danger">*</span></label>
                    <input id="description" name="description" value="{{ old('description', $expense->description) }}" class="form-control @error('description') is-invalid @enderror" maxlength="150" required>
                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="expense_date" class="form-label">Tanggal biaya <span class="text-danger">*</span></label>
                    <input type="date" id="expense_date" name="expense_date" value="{{ old('expense_date', $expense->expense_date?->format('Y-m-d')) }}" max="{{ today()->toDateString() }}" class="form-control @error('expense_date') is-invalid @enderror" required>
                    @error('expense_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="category" class="form-label">Kategori <span class="text-danger">*</span></label>
                    <select id="category" name="category" class="form-select @error('category') is-invalid @enderror" required>
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(old('category', $expense->category) === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                    @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="amount" class="form-label">Jumlah (Rupiah) <span class="text-danger">*</span></label>
                    <input type="number" id="amount" name="amount" value="{{ old('amount', $expense->amount) }}" class="form-control @error('amount') is-invalid @enderror" min="1" step="1" required>
                    @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="payment_method" class="form-label">Metode pembayaran <span class="text-danger">*</span></label>
                    <select id="payment_method" name="payment_method" class="form-select @error('payment_method') is-invalid @enderror" required>
                        @foreach ($paymentMethods as $code => $label)
                            <option value="{{ $code }}" @selected(old('payment_method', $expense->payment_method) === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('payment_method')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="reference_no" class="form-label">Nomor bukti / referensi</label>
                    <input id="reference_no" name="reference_no" value="{{ old('reference_no', $expense->reference_no) }}" class="form-control @error('reference_no') is-invalid @enderror" maxlength="60" placeholder="Nomor kuitansi atau transaksi">
                    @error('reference_no')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label for="notes" class="form-label">Catatan</label>
                    <textarea id="notes" name="notes" rows="3" class="form-control @error('notes') is-invalid @enderror" maxlength="2000">{{ old('notes', $expense->notes) }}</textarea>
                    @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <hr class="my-4">
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan</button>
                <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
