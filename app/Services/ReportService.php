<?php

namespace App\Services;

use App\Models\Product;
use App\Models\RestockRequest;
use App\Models\Sale;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Semua query laporan ada di sini (controller hanya mengatur filter dan tampilan).
 * Penjualan yang sudah dikonfirmasi Kasir (PAID sampai COMPLETED) dihitung; pembayaran menunggu konfirmasi dan pembatalan tidak ikut omzet.
 * Semua uang berupa bilangan bulat Rupiah.
 */
class ReportService
{
    /** Query dasar tabel sales: penjualan yang sudah dikonfirmasi Kasir pada rentang tanggal (inklusif) + filter opsional. */
    private function completedSales(CarbonInterface $from, CarbonInterface $to, ?int $cashierId = null, ?string $method = null): Builder
    {
        return DB::table('sales')
            ->whereIn('sales.status', [Sale::STATUS_PAID, Sale::STATUS_PACKING, Sale::STATUS_SHIPPED, Sale::STATUS_COMPLETED])
            ->where('sales.payment_verified_at', '>=', $from->copy()->startOfDay())
            ->where('sales.payment_verified_at', '<=', $to->copy()->endOfDay())
            ->when($cashierId, fn (Builder $query) => $query->where('sales.user_id', $cashierId))
            ->when($method, fn (Builder $query) => $query->where('sales.payment_method', $method));
    }

    /**
     * Rekap penjualan per hari. Hari tanpa transaksi diisi 0 (supaya grafik berkesinambungan).
     * Kunci koleksi = tanggal (Y-m-d).
     */
    public function dailySales(CarbonInterface $from, CarbonInterface $to, ?int $cashierId = null, ?string $method = null): Collection
    {
        $revenueRows = $this->completedSales($from, $to, $cashierId, $method)
            ->selectRaw('DATE(sales.payment_verified_at) as day, COUNT(*) as trx, COALESCE(SUM(sales.subtotal), 0) as gross, COALESCE(SUM(sales.discount), 0) as discount, COALESCE(SUM(sales.total), 0) as revenue')
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $cogsRows = $this->completedSales($from, $to, $cashierId, $method)
            ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->selectRaw('DATE(sales.payment_verified_at) as day, COALESCE(SUM(sale_items.cost_price * sale_items.quantity), 0) as cogs')
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $series = collect();
        $end = $to->copy()->endOfDay();

        for ($date = $from->copy()->startOfDay(); $date->lte($end); $date = $date->copy()->addDay()) {
            $key = $date->toDateString();
            $row = $revenueRows->get($key);
            $revenue = $row ? (int) $row->revenue : 0;
            $cogs = (int) ($cogsRows->get($key)->cogs ?? 0);

            $series->put($key, [
                'date' => $key,
                'trx' => $row ? (int) $row->trx : 0,
                'gross' => $row ? (int) $row->gross : 0,
                'discount' => $row ? (int) $row->discount : 0,
                'revenue' => $revenue,
                'cogs' => $cogs,
                'profit' => $revenue - $cogs,
            ]);
        }

        return $series;
    }

    /** Total dari hasil dailySales(): transaksi, omzet, HPP, laba kotor, rata-rata, margin (%). */
    public function summarize(Collection $daily): array
    {
        $trx = (int) $daily->sum('trx');
        $revenue = (int) $daily->sum('revenue');
        $cogs = (int) $daily->sum('cogs');

        return [
            'trx' => $trx,
            'gross' => (int) $daily->sum('gross'),
            'discount' => (int) $daily->sum('discount'),
            'revenue' => $revenue,
            'cogs' => $cogs,
            'profit' => $revenue - $cogs,
            'average' => $trx > 0 ? intdiv($revenue, $trx) : 0,
            'margin' => $revenue > 0 ? round(($revenue - $cogs) / $revenue * 100, 1) : 0,
        ];
    }

    /** Jumlah penjualan yang dibatalkan pada rentang yang sama (informasi pelengkap). */
    public function cancelledCount(CarbonInterface $from, CarbonInterface $to, ?int $cashierId = null, ?string $method = null): int
    {
        return (int) DB::table('sales')
            ->where('sales.status', Sale::STATUS_CANCELLED)
            ->where('sales.sale_date', '>=', $from->copy()->startOfDay())
            ->where('sales.sale_date', '<=', $to->copy()->endOfDay())
            ->when($cashierId, fn (Builder $query) => $query->where('sales.user_id', $cashierId))
            ->when($method, fn (Builder $query) => $query->where('sales.payment_method', $method))
            ->count();
    }

    /** Rekap per metode pembayaran. */
    public function paymentBreakdown(CarbonInterface $from, CarbonInterface $to, ?int $cashierId = null, ?string $method = null): Collection
    {
        return $this->completedSales($from, $to, $cashierId, $method)
            ->selectRaw('sales.payment_method as pay_method, COUNT(*) as trx, COALESCE(SUM(sales.total), 0) as revenue')
            ->groupBy('sales.payment_method')
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($row) => [
                'label' => Sale::PAYMENT_METHODS[$row->pay_method] ?? ucfirst((string) $row->pay_method),
                'trx' => (int) $row->trx,
                'revenue' => (int) $row->revenue,
            ]);
    }

    /** Rekap per kasir. */
    public function cashierBreakdown(CarbonInterface $from, CarbonInterface $to, ?int $cashierId = null, ?string $method = null): Collection
    {
        $rows = $this->completedSales($from, $to, $cashierId, $method)
            ->selectRaw('sales.user_id as cashier_id, COUNT(*) as trx, COALESCE(SUM(sales.total), 0) as revenue')
            ->groupBy('sales.user_id')
            ->orderByDesc('revenue')
            ->get();

        $names = User::query()->whereIn('id', $rows->pluck('cashier_id')->all())->pluck('name', 'id');

        return $rows->map(fn ($row) => [
            'name' => $names->get($row->cashier_id, '-'),
            'trx' => (int) $row->trx,
            'revenue' => (int) $row->revenue,
        ]);
    }

    /** Produk terlaris berdasarkan jumlah unit terjual. Omzet produk = sebelum diskon transaksi. */
    public function topProducts(CarbonInterface $from, CarbonInterface $to, ?int $cashierId = null, ?string $method = null, int $limit = 10): Collection
    {
        return $this->completedSales($from, $to, $cashierId, $method)
            ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->selectRaw('products.id as product_id, products.sku as sku, products.name as name, SUM(sale_items.quantity) as qty, SUM(sale_items.subtotal) as revenue, SUM(sale_items.cost_price * sale_items.quantity) as cogs')
            ->groupBy('products.id', 'products.sku', 'products.name')
            ->orderByDesc('qty')
            ->orderBy('products.name')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => [
                'sku' => $row->sku,
                'name' => $row->name,
                'qty' => (int) $row->qty,
                'revenue' => (int) $row->revenue,
                'profit' => (int) $row->revenue - (int) $row->cogs,
            ]);
    }

    /** Pembelian pada rentang tanggal: total, jumlah unit masuk, dan rekap per supplier. */
    public function purchaseSummary(CarbonInterface $from, CarbonInterface $to, ?int $supplierId = null): array
    {
        $start = $from->copy()->startOfDay();
        $end = $to->copy()->endOfDay();

        $legacy = fn () => DB::table('purchases')
            ->where('purchases.purchase_date', '>=', $from->toDateString())
            ->where('purchases.purchase_date', '<=', $to->toDateString())
            ->when($supplierId, fn (Builder $query) => $query->where('purchases.supplier_id', $supplierId));

        // Pengeluaran supplier dicatat pada saat Keuangan menyetujui pembayaran.
        $paidRestocks = fn () => DB::table('restock_requests')
            ->whereIn('restock_requests.status', [
                RestockRequest::FINANCE_APPROVED,
                RestockRequest::RECEIVED,
            ])
            ->whereBetween('restock_requests.finance_approved_at', [$start, $end])
            ->when($supplierId, fn (Builder $query) => $query->where('restock_requests.supplier_id', $supplierId));

        $legacyTotals = $legacy()
            ->selectRaw('COUNT(*) as trx, COALESCE(SUM(purchases.total), 0) as spending')
            ->first();
        $restockTotals = $paidRestocks()
            ->selectRaw('COUNT(*) as trx, COALESCE(SUM(restock_requests.total), 0) as spending')
            ->first();

        // Unit barang masuk dicatat ketika Gudang benar-benar mengonfirmasi RECEIVED.
        $legacyUnits = (int) $legacy()
            ->join('purchase_items', 'purchase_items.purchase_id', '=', 'purchases.id')
            ->sum('purchase_items.quantity');
        $receivedRestocks = DB::table('restock_requests')
            ->where('restock_requests.status', RestockRequest::RECEIVED)
            ->whereBetween('restock_requests.received_at', [$start, $end])
            ->when($supplierId, fn (Builder $query) => $query->where('restock_requests.supplier_id', $supplierId));
        $restockUnits = (int) (clone $receivedRestocks)
            ->join('restock_request_items', 'restock_request_items.restock_request_id', '=', 'restock_requests.id')
            ->sum('restock_request_items.quantity');

        $legacyBySupplier = $legacy()
            ->join('suppliers', 'suppliers.id', '=', 'purchases.supplier_id')
            ->selectRaw('suppliers.id as supplier_id, suppliers.name as supplier_name, COUNT(purchases.id) as trx, COALESCE(SUM(purchases.total), 0) as spending')
            ->groupBy('suppliers.id', 'suppliers.name')
            ->get();

        $restockBySupplier = $paidRestocks()
            ->join('suppliers', 'suppliers.id', '=', 'restock_requests.supplier_id')
            ->selectRaw('suppliers.id as supplier_id, suppliers.name as supplier_name, COUNT(restock_requests.id) as trx, COALESCE(SUM(restock_requests.total), 0) as spending')
            ->groupBy('suppliers.id', 'suppliers.name')
            ->get();

        $bySupplier = $legacyBySupplier->concat($restockBySupplier)
            ->groupBy('supplier_id')
            ->map(fn ($rows) => [
                'name' => $rows->first()->supplier_name,
                'trx' => (int) $rows->sum('trx'),
                'spending' => (int) $rows->sum('spending'),
            ])
            ->sortByDesc('spending')
            ->values();

        return [
            'trx' => (int) ($legacyTotals->trx ?? 0) + (int) ($restockTotals->trx ?? 0),
            'spending' => (int) ($legacyTotals->spending ?? 0) + (int) ($restockTotals->spending ?? 0),
            'units' => $legacyUnits + $restockUnits,
            'by_supplier' => $bySupplier,
        ];
    }

    /** Stok & nilai persediaan per kategori. */
    public function stockByCategory(): Collection
    {
        return DB::table('products')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->selectRaw('categories.id as category_id, categories.name as category_name, COUNT(products.id) as product_count, COALESCE(SUM(products.stock), 0) as units, COALESCE(SUM(products.stock * products.purchase_price), 0) as stock_value, COALESCE(SUM(products.stock * products.selling_price), 0) as retail_value')
            ->groupBy('categories.id', 'categories.name')
            ->orderBy('categories.name')
            ->get()
            ->map(fn ($row) => [
                'name' => $row->category_name,
                'product_count' => (int) $row->product_count,
                'units' => (int) $row->units,
                'stock_value' => (int) $row->stock_value,
                'retail_value' => (int) $row->retail_value,
            ]);
    }

    /** Daftar produk untuk laporan stok (dengan filter yang sama seperti halaman Ringkasan Stok). */
    public function stockProducts(?int $categoryId, ?string $status, ?string $term): Collection
    {
        return Product::query()
            ->with('category')
            ->search($term)
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->when($status === 'habis', fn ($query) => $query->outOfStock())
            ->when($status === 'menipis', fn ($query) => $query->lowStock())
            ->when($status === 'aman', fn ($query) => $query->safeStock())
            ->orderBy('name')
            ->get();
    }
}
