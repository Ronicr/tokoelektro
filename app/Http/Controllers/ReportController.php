<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\RestockRequest;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ReportService;
use App\Support\QueryFilter;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan & rekapitulasi (hak akses diatur di routes/web.php):
 *  - penjualan/laba: Administrator dan Keuangan
 *  - pembelian: Administrator, Keuangan, dan Petugas Gudang; stok: Administrator dan Petugas Gudang
 * Setiap laporan bisa dicetak (CSS print) dan diekspor ke CSV (pemisah ";" + BOM UTF-8 agar terbuka benar di Excel Indonesia).
 */
class ReportController extends Controller
{
    public function __construct(private ReportService $reports)
    {
    }

    /* ------------------------------ Penjualan ------------------------------ */

    public function sales(Request $request): View
    {
        [$from, $to, $notice] = $this->period($request);
        $cashierId = QueryFilter::int($request, 'user_id');
        $method = QueryFilter::string($request, 'payment_method', array_keys(Sale::PAYMENT_METHODS));

        $daily = $this->reports->dailySales($from, $to, $cashierId, $method);

        return view('reports.sales', [
            'from' => $from,
            'to' => $to,
            'notice' => $notice,
            'daily' => $daily,
            'summary' => $this->reports->summarize($daily),
            'cancelled' => $this->reports->cancelledCount($from, $to, $cashierId, $method),
            'payments' => $this->reports->paymentBreakdown($from, $to, $cashierId, $method),
            'cashiers' => $this->reports->cashierBreakdown($from, $to, $cashierId, $method),
            'topProducts' => $this->reports->topProducts($from, $to, $cashierId, $method),
            'filters' => ['user_id' => $cashierId, 'payment_method' => $method],
            'cashierOptions' => User::query()->whereIn('role', [User::ROLE_ADMIN, User::ROLE_KASIR])->orderBy('name')->pluck('name', 'id'),
            'paymentMethods' => Sale::PAYMENT_METHODS,
            'chart' => [
                'labels' => $daily->map(fn ($row) => substr($row['date'], 8, 2).'/'.substr($row['date'], 5, 2))->values(),
                'values' => $daily->pluck('revenue')->values(),
                'format' => 'rupiah',
            ],
        ]);
    }

    public function exportSales(Request $request): StreamedResponse
    {
        [$from, $to] = $this->period($request);
        $cashierId = QueryFilter::int($request, 'user_id');
        $method = QueryFilter::string($request, 'payment_method', array_keys(Sale::PAYMENT_METHODS));
        $type = QueryFilter::string($request, 'type', ['harian', 'transaksi']) ?? 'harian';
        $range = $from->toDateString().'_'.$to->toDateString();

        if ($type === 'transaksi') {
            $sales = Sale::query()
                ->with(['user', 'customer'])
                ->recognizedRevenue()
                ->whereBetween('payment_verified_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
                ->when($cashierId, fn ($query) => $query->where('user_id', $cashierId))
                ->when($method, fn ($query) => $query->where('payment_method', $method))
                ->orderBy('payment_verified_at')
                ->orderBy('id')
                ->get();

            $rows = $sales->map(fn (Sale $sale) => [
                $sale->invoice_no,
                $sale->sale_date->format('Y-m-d H:i'),
                $sale->payment_verified_at?->format('Y-m-d H:i') ?? '-',
                $sale->user?->name ?? '-',
                $sale->customer?->name ?? 'Pembeli umum',
                $sale->payment_label,
                $sale->subtotal,
                $sale->discount,
                $sale->total,
            ])->all();

            return $this->csv(
                'laporan-penjualan-transaksi_'.$range.'.csv',
                ['No. Invoice', 'Tanggal Transaksi', 'Tanggal Verifikasi Bayar', 'Kasir', 'Pelanggan', 'Metode Bayar', 'Subtotal', 'Diskon', 'Total'],
                $rows
            );
        }

        $rows = $this->reports->dailySales($from, $to, $cashierId, $method)
            ->map(fn (array $row) => [
                $row['date'],
                $row['trx'],
                $row['gross'],
                $row['discount'],
                $row['revenue'],
                $row['cogs'],
                $row['profit'],
            ])->values()->all();

        return $this->csv(
            'laporan-penjualan-harian_'.$range.'.csv',
            ['Tanggal', 'Jumlah Transaksi', 'Penjualan Kotor', 'Diskon', 'Omzet', 'Harga Pokok (HPP)', 'Laba Kotor'],
            $rows
        );
    }

    /* ------------------------------ Pembelian ------------------------------ */

    public function purchases(Request $request): View
    {
        [$from, $to, $notice] = $this->period($request);
        $supplierId = QueryFilter::int($request, 'supplier_id');

        $purchases = $this->purchaseRows($from, $to, $supplierId);

        return view('reports.purchases', [
            'from' => $from,
            'to' => $to,
            'notice' => $notice,
            'purchases' => $purchases,
            'summary' => $this->reports->purchaseSummary($from, $to, $supplierId),
            'filters' => ['supplier_id' => $supplierId],
            'suppliers' => Supplier::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function exportPurchases(Request $request): StreamedResponse
    {
        [$from, $to] = $this->period($request);
        $supplierId = QueryFilter::int($request, 'supplier_id');

        $rows = $this->purchaseRows($from, $to, $supplierId)
            ->map(fn ($purchase) => [
                $purchase->reference_no,
                $purchase->purchase_date?->format('Y-m-d') ?? '-',
                $purchase->supplier?->name ?? '-',
                $purchase->user?->name ?? '-',
                $purchase->source,
                $purchase->status,
                (int) $purchase->total,
            ])->all();

        return $this->csv(
            'laporan-pembelian_'.$from->toDateString().'_'.$to->toDateString().'.csv',
            ['No. Referensi', 'Tanggal Pembayaran/Pembelian', 'Supplier', 'Petugas', 'Sumber', 'Status', 'Total'],
            $rows
        );
    }

    /**
     * Menggabungkan riwayat pembelian lama dengan restock yang sudah dibayar.
     * Restock ditanggal berdasarkan finance_approved_at (arus kas keluar).
     */
    private function purchaseRows(CarbonInterface $from, CarbonInterface $to, ?int $supplierId)
    {
        $legacy = Purchase::query()
            ->with(['supplier', 'user'])
            ->betweenDates($from, $to)
            ->when($supplierId, fn ($query) => $query->where('supplier_id', $supplierId))
            ->get()
            ->map(fn (Purchase $purchase) => (object) [
                'id' => $purchase->id,
                'reference_no' => $purchase->reference_no,
                'purchase_date' => $purchase->purchase_date,
                'supplier' => $purchase->supplier,
                'user' => $purchase->user,
                'total' => (int) $purchase->total,
                'source' => 'PEMBELIAN_LAMA',
                'status' => 'RECEIVED',
                'requested_by' => null,
            ]);

        $restocks = RestockRequest::query()
            ->with(['supplier', 'financeApprover'])
            ->whereIn('status', [RestockRequest::FINANCE_APPROVED, RestockRequest::RECEIVED])
            ->whereBetween('finance_approved_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->when($supplierId, fn ($query) => $query->where('supplier_id', $supplierId))
            ->get()
            ->map(fn (RestockRequest $restock) => (object) [
                'id' => $restock->id,
                'reference_no' => $restock->reference_no,
                'purchase_date' => $restock->finance_approved_at,
                'supplier' => $restock->supplier,
                'user' => $restock->financeApprover,
                'total' => (int) $restock->total,
                'source' => 'RESTOCK',
                'status' => $restock->status,
                'requested_by' => (int) $restock->requested_by,
            ]);

        return $legacy->concat($restocks)
            ->sortBy(fn ($purchase) => $purchase->purchase_date?->getTimestamp() ?? 0)
            ->values();
    }

    /* ------------------------------ Stok ------------------------------ */

    public function stock(Request $request): View
    {
        $categoryId = QueryFilter::int($request, 'category_id');
        $status = QueryFilter::string($request, 'stock_status', ['aman', 'menipis', 'habis']);
        $term = QueryFilter::string($request, 'q');

        $products = $this->reports->stockProducts($categoryId, $status, $term);

        return view('reports.stock', [
            'products' => $products,
            'byCategory' => $this->reports->stockByCategory(),
            'filters' => ['q' => $term, 'category_id' => $categoryId, 'stock_status' => $status],
            'categories' => Category::query()->orderBy('name')->pluck('name', 'id'),
            'totals' => [
                'products' => $products->count(),
                'units' => (int) $products->sum('stock'),
                'cost_value' => (int) $products->sum(fn (Product $product) => $product->stock * $product->purchase_price),
                'retail_value' => (int) $products->sum(fn (Product $product) => $product->stock * $product->selling_price),
            ],
        ]);
    }

    public function exportStock(Request $request): StreamedResponse
    {
        $categoryId = QueryFilter::int($request, 'category_id');
        $status = QueryFilter::string($request, 'stock_status', ['aman', 'menipis', 'habis']);
        $term = QueryFilter::string($request, 'q');

        $rows = $this->reports->stockProducts($categoryId, $status, $term)
            ->map(fn (Product $product) => [
                $product->sku,
                $product->name,
                $product->category->name,
                $product->stock,
                $product->min_stock,
                ucfirst($product->stock_status),
                $product->purchase_price,
                $product->selling_price,
                $product->stock * $product->purchase_price,
            ])->all();

        return $this->csv(
            'laporan-stok_'.now()->format('Y-m-d').'.csv',
            ['SKU', 'Nama Produk', 'Kategori', 'Stok', 'Stok Minimum', 'Status', 'Harga Beli (HPP)', 'Harga Jual', 'Nilai Persediaan'],
            $rows
        );
    }

    /* ------------------------------ Pembantu ------------------------------ */

    /**
     * Rentang tanggal laporan dari ?start_date & ?end_date (Y-m-d).
     * Default: awal bulan ini s.d. hari ini. Rentang terbalik ditukar; maksimal 366 hari.
     *
     * @return array{0: CarbonInterface, 1: CarbonInterface, 2: ?string}
     */
    private function period(Request $request): array
    {
        $from = QueryFilter::date($request, 'start_date') ?? now()->startOfMonth();
        $to = QueryFilter::date($request, 'end_date') ?? now()->startOfDay();
        $notice = null;

        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
            $notice = 'Tanggal awal lebih besar dari tanggal akhir, rentang ditukar otomatis.';
        }

        if ($from->diffInDays($to) > 366) {
            $to = $from->copy()->addDays(366);
            $notice = 'Rentang laporan dibatasi maksimal 366 hari.';
        }

        return [$from->copy()->startOfDay(), $to->copy()->startOfDay(), $notice];
    }

    /** Unduhan CSV: pemisah ";", BOM UTF-8, dan sel yang diawali = + - @ diberi tanda kutip (cegah CSV injection). */
    private function csv(string $filename, array $header, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header, ';', '"', '\\');

            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($cell) => $this->safeCell($cell), $row), ';', '"', '\\');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function safeCell(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            return "'".$value;
        }

        return $value;
    }
}
