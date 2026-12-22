@extends('layouts.app')

@section('title', 'Biaya Operasional')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Biaya Operasional</h1>
        <p class="page-subtitle">Pencatatan biaya yang dikeluarkan untuk kegiatan operasional toko.</p>
    </div>
    @role('keuangan')<a href="{{ route('expenses.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Catat Biaya</a>@endrole
</div>

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-4"><x-stat-card icon="bi-cash-stack" color="warning" label="Total Biaya Sesuai Filter" :value="'Rp '.number_format($total, 0, ',', '.')" /></div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('expenses.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1" for="start_date">Dari tanggal</label>
                <input type="date" id="start_date" name="start_date" value="{{ $filters['start_date'] ?? '' }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1" for="end_date">Sampai tanggal</label>
                <input type="date" id="end_date" name="end_date" value="{{ $filters['end_date'] ?? '' }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-1" for="category">Kategori</label>
                <select id="category" name="category" class="form-select">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary" type="submit">Filter</button>
                <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Tanggal</th><th>Uraian</th><th>Kategori</th><th>Metode</th><th>Dicatat oleh</th><th class="text-end">Jumlah</th>@role('keuangan')<th></th>@endrole</tr></thead>
            <tbody>
                @forelse ($expenses as $expense)
                    <tr>
                        <td>{{ $expense->expense_date->format('d/m/Y') }}</td>
                        <td>
                            <div class="fw-semibold">{{ $expense->description }}</div>
                            @if ($expense->reference_no)<div class="small text-muted">Ref: {{ $expense->reference_no }}</div>@endif
                        </td>
                        <td>{{ $expense->category }}</td>
                        <td>{{ \App\Models\Expense::PAYMENT_METHODS[$expense->payment_method] ?? $expense->payment_method }}</td>
                        <td>{{ $expense->creator->name }}</td>
                        <td class="text-end fw-semibold">@rupiah($expense->amount)</td>
                        @role('keuangan')
                        <td class="table-actions">
                            <a href="{{ route('expenses.edit', $expense) }}" class="btn btn-sm btn-outline-primary" title="Ubah"><i class="bi bi-pencil-square"></i></a>
                            <form method="POST" action="{{ route('expenses.destroy', $expense) }}" data-confirm="Hapus catatan biaya ini?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                        @endrole
                    </tr>
                @empty
                    <tr><td colspan="{{ auth()->user()->hasRole('keuangan') ? 7 : 6 }}" class="empty-state"><i class="bi bi-inbox"></i>Belum ada catatan biaya operasional.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $expenses->links() }}</div>
</div>
@endsection
