<aside class="sidebar" id="sidebar">
    <a href="{{ route('dashboard') }}" class="sidebar-brand">
        <span class="brand-icon"><i class="bi bi-lightning-charge-fill"></i></span>
        <span>{{ config('app.name', 'ElektroStok') }}</span>
    </a>

    <nav class="sidebar-nav">
        <div class="nav-section">Menu Utama</div>
        <a href="{{ route('dashboard') }}" class="nav-link-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>

        @role('kasir')
            <div class="nav-section">Penjualan</div>
            <a href="{{ route('sales.create') }}" class="nav-link-item {{ request()->routeIs('sales.create') ? 'active' : '' }}"><i class="bi bi-cart-plus"></i> Transaksi Baru</a>
            <a href="{{ route('sales.index') }}" class="nav-link-item {{ request()->routeIs('sales.index', 'sales.show', 'sales.invoice') ? 'active' : '' }}"><i class="bi bi-receipt"></i> Riwayat Penjualan</a>
        @endrole
        @role('admin')
            <div class="nav-section">Monitoring Penjualan</div>
            <a href="{{ route('sales.index') }}" class="nav-link-item {{ request()->routeIs('sales.index', 'sales.show', 'sales.invoice') ? 'active' : '' }}"><i class="bi bi-clipboard-data"></i> Pemantauan Penjualan</a>
        @endrole

        @role('admin', 'gudang')
            <div class="nav-section">Persediaan</div>
            <a href="{{ route('restocks.index') }}" class="nav-link-item {{ request()->routeIs('restocks.*') ? 'active' : '' }}">
                <i class="bi bi-box-arrow-in-down"></i> Pengajuan Restock
            </a>
            <a href="{{ route('stock.index') }}" class="nav-link-item {{ request()->routeIs('stock.index', 'stock.adjust', 'stock.adjust.store') ? 'active' : '' }}">
                <i class="bi bi-boxes"></i> Stok Barang
            </a>
            <a href="{{ route('stock.movements') }}" class="nav-link-item {{ request()->routeIs('stock.movements') ? 'active' : '' }}">
                <i class="bi bi-clock-history"></i> Kartu Stok
            </a>
        @endrole

        <div class="nav-section">Data Master</div>
        @role('admin', 'gudang')
            <a href="{{ route('products.index') }}" class="nav-link-item {{ request()->routeIs('products.*') ? 'active' : '' }}">
                <i class="bi bi-box-seam"></i> Produk
            </a>
            @role('gudang')
                <a href="{{ route('categories.index') }}" class="nav-link-item {{ request()->routeIs('categories.*') ? 'active' : '' }}"><i class="bi bi-tags"></i> Kategori</a>
                <a href="{{ route('suppliers.index') }}" class="nav-link-item {{ request()->routeIs('suppliers.*') ? 'active' : '' }}"><i class="bi bi-truck"></i> Supplier</a>
                <a href="{{ route('restocks.create') }}" class="nav-link-item {{ request()->routeIs('restocks.create') ? 'active' : '' }}"><i class="bi bi-plus-circle"></i> Ajukan Restock</a>
                <a href="{{ route('warehouse.shipments') }}" class="nav-link-item {{ request()->routeIs('warehouse.shipments') ? 'active' : '' }}"><i class="bi bi-truck"></i> Packing & Pengiriman</a>
            @endrole
        @endrole
        @role('admin', 'kasir')
            <a href="{{ route('customers.index') }}" class="nav-link-item {{ request()->routeIs('customers.*') ? 'active' : '' }}">
                <i class="bi bi-people"></i> Pelanggan
            </a>
        @endrole

        <div class="nav-section">Laporan</div>
        @role('admin', 'keuangan')
            <a href="{{ route('reports.sales') }}" class="nav-link-item {{ request()->routeIs('reports.sales*') ? 'active' : '' }}">
                <i class="bi bi-graph-up-arrow"></i> Laporan Penjualan
            </a>
        @endrole
        @role('admin', 'gudang', 'keuangan')
            <a href="{{ route('reports.purchases') }}" class="nav-link-item {{ request()->routeIs('reports.purchases*') ? 'active' : '' }}">
                <i class="bi bi-clipboard-data"></i> Laporan Pembelian
            </a>
        @endrole
        @role('admin', 'gudang')
            <a href="{{ route('reports.stock') }}" class="nav-link-item {{ request()->routeIs('reports.stock*') ? 'active' : '' }}">
                <i class="bi bi-bar-chart-line"></i> Laporan Stok
            </a>
        @endrole

        @role('keuangan')
            <div class="nav-section">Keuangan</div>
            <a href="{{ route('finance.payments') }}" class="nav-link-item {{ request()->routeIs('finance.payments*') ? 'active' : '' }}"><i class="bi bi-shield-check"></i> Verifikasi Pembayaran</a>
            <a href="{{ route('restocks.index') }}" class="nav-link-item {{ request()->routeIs('restocks.*') ? 'active' : '' }}"><i class="bi bi-cash-stack"></i> Persetujuan Dana Restock</a>
        @endrole
        @role('admin', 'keuangan')
            <div class="nav-section">Keuangan</div>
            <a href="{{ route('finance.report') }}" class="nav-link-item {{ request()->routeIs('finance.report') ? 'active' : '' }}">
                <i class="bi bi-file-earmark-bar-graph"></i> Laporan Keuangan
            </a>
            <a href="{{ route('expenses.index') }}" class="nav-link-item {{ request()->routeIs('expenses.*') ? 'active' : '' }}">
                <i class="bi bi-receipt"></i> Biaya Operasional
            </a>
        @endrole

        @role('admin')
            <div class="nav-section">Administrasi</div>
            <a href="{{ route('users.index') }}" class="nav-link-item {{ request()->routeIs('users.*') ? 'active' : '' }}"><i class="bi bi-person-gear"></i> Pengguna</a>
            <a href="{{ route('admin.activity-logs') }}" class="nav-link-item {{ request()->routeIs('admin.activity-logs') ? 'active' : '' }}"><i class="bi bi-journal-text"></i> Log Aktivitas</a>
            <a href="{{ route('restocks.index') }}" class="nav-link-item {{ request()->routeIs('restocks.*') ? 'active' : '' }}"><i class="bi bi-check2-square"></i> Persetujuan Restock</a>
        @endrole

        <div class="nav-section">Akun</div>
        <a href="{{ route('profile.edit') }}" class="nav-link-item {{ request()->routeIs('profile.*') ? 'active' : '' }}">
            <i class="bi bi-person-circle"></i> Profil Saya
        </a>
    </nav>

    <div class="sidebar-footer">
        <span class="avatar">{{ auth()->user()->initial }}</span>
        <div class="lh-sm">
            <div class="text-white fw-semibold">{{ \Illuminate\Support\Str::limit(auth()->user()->name, 20) }}</div>
            <div>{{ auth()->user()->role_label }}</div>
        </div>
    </div>
</aside>
