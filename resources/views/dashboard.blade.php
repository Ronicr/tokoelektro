@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-subtitle">Halo, <strong>{{ auth()->user()->name }}</strong> &mdash; {{ auth()->user()->role_label }}</p>
    </div>
</div>

{{-- ============ Kartu penjualan (Administrator & Kasir) ============ --}}
@role('admin', 'kasir')
    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card icon="bi-cash-stack" color="success" :label="auth()->user()->isAdmin() ? 'Omzet Hari Ini' : 'Omzet Saya Hari Ini'" :value="'Rp '.number_format($salesStats['today_total'], 0, ',', '.')" :sub="$salesStats['today_count'].' transaksi'" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card icon="bi-calendar-month" color="primary" :label="auth()->user()->isAdmin() ? 'Omzet Bulan Ini' : 'Omzet Saya Bulan Ini'" :value="'Rp '.number_format($salesStats['month_total'], 0, ',', '.')" :sub="$salesStats['month_count'].' transaksi'" />
        </div>
        @role('admin')
            <div class="col-sm-6 col-xl-3">
                <x-stat-card icon="bi-graph-up-arrow" color="info" label="Laba Kotor Bulan Ini" :value="'Rp '.number_format($salesStats['month_profit'], 0, ',', '.')" sub="Omzet dikurangi harga pokok" />
            </div>
            <div class="col-sm-6 col-xl-3">
                <x-stat-card icon="bi-bag-check" color="warning" label="Pembelian Bulan Ini" :value="'Rp '.number_format($stats['purchase_month'], 0, ',', '.')" />
            </div>
        @endrole
    </div>
@endrole

{{-- ============ Kartu ringkasan (berbeda per role) ============ --}}
<div class="row g-3 mb-4">
    @role('admin', 'gudang')
        <div class="col-sm-6 col-xl-3">
            <x-stat-card icon="bi-box-seam" color="primary" label="Total Produk" :value="number_format($stats['products'], 0, ',', '.')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card icon="bi-stack" color="info" label="Total Unit Stok" :value="number_format($stats['stock_units'], 0, ',', '.')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card icon="bi-cash-coin" color="success" label="Nilai Persediaan (HPP)" :value="'Rp '.number_format($stats['stock_value'], 0, ',', '.')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card icon="bi-exclamation-triangle" color="warning" label="Stok Menipis" :value="number_format($stats['low_stock'], 0, ',', '.')" :sub="$stats['out_of_stock'].' produk habis'" />
        </div>
    @endrole

    @role('gudang')
        <div class="col-sm-6 col-xl-3">
            <x-stat-card icon="bi-bag-check" color="secondary" label="Pembelian Bulan Ini" :value="'Rp '.number_format($stats['purchase_month'], 0, ',', '.')" />
        </div>
    @endrole

    @role('admin')
        <div class="col-sm-6 col-xl-3">
            <x-stat-card icon="bi-tags" color="secondary" label="Kategori" :value="number_format($stats['categories'], 0, ',', '.')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card icon="bi-truck" color="secondary" label="Supplier" :value="number_format($stats['suppliers'], 0, ',', '.')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card icon="bi-people" color="secondary" label="Pelanggan" :value="number_format($stats['customers'], 0, ',', '.')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card icon="bi-person-gear" color="secondary" label="Pengguna Sistem" :value="number_format($stats['users'], 0, ',', '.')" />
        </div>
    @endrole

    @role('kasir')
        <div class="col-sm-6 col-xl-3">
            <x-stat-card icon="bi-box-seam" color="primary" label="Produk Tersedia" :value="number_format($stats['available_products'], 0, ',', '.')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card icon="bi-people" color="info" label="Pelanggan Terdaftar" :value="number_format($stats['customers'], 0, ',', '.')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card icon="bi-exclamation-triangle" color="warning" label="Stok Menipis" :value="number_format($stats['low_stock'], 0, ',', '.')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card icon="bi-x-octagon" color="danger" label="Stok Habis" :value="number_format($stats['out_of_stock'], 0, ',', '.')" />
        </div>
    @endrole
</div>

<div class="row g-3">
    {{-- ============ Tabel produk perlu perhatian ============ --}}
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-exclamation-triangle text-warning me-1"></i> Produk Stok Menipis / Habis</span>
                <a href="{{ route('products.index', ['stock_status' => 'menipis']) }}" class="btn btn-sm btn-outline-primary">Lihat semua</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Kategori</th>
                            <th class="text-end">Stok</th>
                            <th class="text-end">Minimum</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($restock as $product)
                            <tr>
                                <td>
                                    <a href="{{ route('products.show', $product) }}" class="fw-semibold text-decoration-none">{{ $product->name }}</a>
                                    <div class="small text-muted">{{ $product->sku }}</div>
                                </td>
                                <td>{{ $product->category->name }}</td>
                                <td class="text-end fw-semibold">{{ $product->stock }}</td>
                                <td class="text-end text-muted">{{ $product->min_stock }}</td>
                                <td><span class="badge {{ $product->stock_badge_class }}">{{ ucfirst($product->stock_status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty-state"><i class="bi bi-check2-circle"></i>Semua stok dalam kondisi aman.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ============ Pintasan menu ============ --}}
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-lightning-charge text-primary me-1"></i> Pintasan</div>
            <div class="card-body d-grid gap-2 align-content-start">
                @role('kasir')
                    <a href="{{ route('sales.create') }}" class="btn btn-primary text-start"><i class="bi bi-cart-plus me-2"></i>Penjualan Baru</a>
                    <a href="{{ route('sales.index') }}" class="btn btn-outline-primary text-start"><i class="bi bi-receipt me-2"></i>Riwayat Penjualan</a>
                @endrole
                @role('admin')
                    <a href="{{ route('sales.index') }}" class="btn btn-outline-primary text-start"><i class="bi bi-clipboard-data me-2"></i>Pemantauan Penjualan</a>
                @endrole
                @role('gudang')
                    <a href="{{ route('restocks.create') }}" class="btn btn-primary text-start"><i class="bi bi-bag-plus me-2"></i>Ajukan Restock</a>
                    <a href="{{ route('warehouse.shipments') }}" class="btn btn-outline-primary text-start"><i class="bi bi-truck me-2"></i>Packing & Pengiriman</a>
                    <a href="{{ route('stock.adjust') }}" class="btn btn-outline-primary text-start"><i class="bi bi-sliders me-2"></i>Penyesuaian Stok</a>
                @endrole
                @role('admin')
                    <a href="{{ route('restocks.index') }}" class="btn btn-primary text-start"><i class="bi bi-check2-square me-2"></i>Persetujuan Restock</a>
                    <a href="{{ route('admin.activity-logs') }}" class="btn btn-outline-primary text-start"><i class="bi bi-journal-text me-2"></i>Log Aktivitas</a>
                @endrole
                @role('keuangan')
                    <a href="{{ route('finance.payments') }}" class="btn btn-primary text-start"><i class="bi bi-shield-check me-2"></i>Verifikasi Pembayaran</a>
                    <a href="{{ route('restocks.index') }}" class="btn btn-outline-primary text-start"><i class="bi bi-cash-stack me-2"></i>Persetujuan Dana Restock</a>
                @endrole
                <a href="{{ route('products.index') }}" class="btn btn-outline-primary text-start"><i class="bi bi-box-seam me-2"></i>Lihat Daftar Produk</a>
                @role('gudang')
                    <a href="{{ route('products.create') }}" class="btn btn-outline-primary text-start"><i class="bi bi-plus-circle me-2"></i>Ajukan Produk Baru</a>
                    <a href="{{ route('categories.index') }}" class="btn btn-outline-primary text-start"><i class="bi bi-tags me-2"></i>Kelola Kategori</a>
                    <a href="{{ route('suppliers.index') }}" class="btn btn-outline-primary text-start"><i class="bi bi-truck me-2"></i>Kelola Supplier</a>
                @endrole
                @role('admin', 'kasir')
                    <a href="{{ route('customers.index') }}" class="btn btn-outline-primary text-start"><i class="bi bi-people me-2"></i>Kelola Pelanggan</a>
                @endrole
                @role('admin')
                    <a href="{{ route('users.index') }}" class="btn btn-outline-primary text-start"><i class="bi bi-person-gear me-2"></i>Kelola Pengguna</a>
                @endrole
            </div>
        </div>
    </div>
</div>

{{-- ============ Grafik ============ --}}
@role('admin', 'kasir')
    <div class="row g-3 mt-1">
        <div class="{{ auth()->user()->isAdmin() ? 'col-lg-7' : 'col-12' }}">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-bar-chart-line text-primary me-1"></i> {{ auth()->user()->isAdmin() ? 'Omzet 14 Hari Terakhir' : 'Omzet Saya 14 Hari Terakhir' }}</div>
                <div class="card-body"><div class="chart" data-chart="vbar" data-source="chart-revenue"></div></div>
            </div>
        </div>
        @role('admin')
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-trophy text-primary me-1"></i> 5 Produk Terlaris Bulan Ini</div>
                    <div class="card-body"><div class="chart" data-chart="hbar" data-source="chart-top"></div></div>
                </div>
            </div>
        @endrole
    </div>
    <script type="application/json" id="chart-revenue">@json($charts['revenue'])</script>
    @role('admin')
        <script type="application/json" id="chart-top">@json($charts['top_products'])</script>
    @endrole
@endrole

@role('admin', 'gudang')
    <div class="card mt-3">
        <div class="card-header"><i class="bi bi-diagram-3 text-primary me-1"></i> Nilai Persediaan per Kategori (HPP)</div>
        <div class="card-body"><div class="chart" data-chart="vbar" data-source="chart-stock"></div></div>
    </div>
    <script type="application/json" id="chart-stock">@json($charts['stock_value'])</script>
@endrole

{{-- ============ Transaksi penjualan terbaru (Administrator & Kasir) ============ --}}
@role('admin', 'kasir')
    <div class="card mt-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-receipt text-primary me-1"></i> Transaksi Penjualan Terbaru</span>
            <a href="{{ route('sales.index') }}" class="btn btn-sm btn-outline-primary">Lihat semua</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Tanggal</th>
                        <th>Pelanggan</th>
                        <th class="text-end">Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($latestSales as $sale)
                        <tr>
                            <td><a href="{{ route('sales.show', $sale) }}" class="fw-semibold text-decoration-none">{{ $sale->invoice_no }}</a></td>
                            <td>{{ $sale->sale_date->format('d/m/Y H:i') }}</td>
                            <td>{{ $sale->customer?->name ?? 'Pembeli umum' }}</td>
                            <td class="text-end fw-semibold">@rupiah($sale->total)</td>
                            <td><span class="badge {{ $sale->status_badge_class }}">{{ $sale->status_label }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-state"><i class="bi bi-receipt"></i>Belum ada transaksi penjualan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endrole

{{-- ============ Pergerakan stok terbaru (Administrator & Petugas Gudang) ============ --}}
@role('admin', 'gudang')
    <div class="card mt-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-journal-text text-primary me-1"></i> Pergerakan Stok Terbaru</span>
            <a href="{{ route('stock.movements') }}" class="btn btn-sm btn-outline-primary">Kartu stok</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Produk</th>
                        <th>Jenis</th>
                        <th class="text-end">Perubahan</th>
                        <th class="text-end">Stok Akhir</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($latestMovements as $movement)
                        <tr>
                            <td class="text-nowrap">{{ $movement->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $movement->product->name }}</td>
                            <td><span class="badge {{ $movement->type_badge_class }}">{{ $movement->type_label }}</span></td>
                            <td class="text-end fw-semibold {{ $movement->quantity > 0 ? 'text-success' : 'text-danger' }}">{{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }}</td>
                            <td class="text-end">{{ $movement->stock_after }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-state"><i class="bi bi-journal-x"></i>Belum ada pergerakan stok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endrole
@endsection

@push('scripts')
<script src="{{ asset('assets/js/charts.js') }}"></script>
@endpush
