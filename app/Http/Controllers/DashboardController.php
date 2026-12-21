<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\RestockRequest;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dashboard satu pintu; isi kartu/tabel disesuaikan dengan role di view
 * (@role ... @endrole) dan di sini (kasir hanya melihat penjualannya sendiri).
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, ReportService $reports): View
    {
        $user = $request->user();

        // Dashboard khusus Keuangan: hanya ringkasan dan laporan keuangan, tanpa modul POS/stok.
        if ($user->hasRole(User::ROLE_KEUANGAN)) {
            $todayStart = now()->startOfDay();
            $todayEnd = now()->endOfDay();
            $monthStart = now()->startOfMonth();
            $monthEnd = now()->endOfMonth();

            $monthSales = fn () => Sale::query()
                ->recognizedRevenue()
                ->whereBetween('payment_verified_at', [$monthStart, $monthEnd]);

            $revenue = (int) $monthSales()->sum('total');
            $transactionCount = (int) $monthSales()->count();

            $cogs = (int) SaleItem::query()
                ->whereHas('sale', fn ($query) => $query->recognizedRevenue()->whereBetween('payment_verified_at', [$monthStart, $monthEnd]))
                ->selectRaw('COALESCE(SUM(cost_price * quantity), 0) as total')
                ->value('total');

            $expenses = (int) Expense::query()
                ->whereBetween('expense_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->sum('amount');

            $legacyPurchases = (int) Purchase::query()
                ->whereBetween('purchase_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->sum('total');

            $approvedRestocks = (int) RestockRequest::query()
                ->whereIn('status', [RestockRequest::FINANCE_APPROVED, RestockRequest::RECEIVED])
                ->whereBetween('finance_approved_at', [$monthStart, $monthEnd])
                ->sum('total');

            $purchases = $legacyPurchases + $approvedRestocks;

            $todayRevenue = (int) Sale::query()
                ->recognizedRevenue()
                ->whereBetween('payment_verified_at', [$todayStart, $todayEnd])
                ->sum('total');

            $grossProfit = $revenue - $cogs;
            $operatingProfit = $grossProfit - $expenses;

            return view('finance.dashboard', compact(
                'todayRevenue',
                'revenue',
                'transactionCount',
                'cogs',
                'grossProfit',
                'expenses',
                'purchases',
                'operatingProfit'
            ));
        }
        $isCashier = $user->hasRole(User::ROLE_KASIR);
        $canManageStock = $user->hasRole(User::ROLE_ADMIN, User::ROLE_GUDANG);

        $startOfDay = now()->startOfDay();
        $startOfMonth = now()->startOfMonth();

        $stats = [
            'products' => Product::count(),
            'available_products' => Product::active()->where('stock', '>', 0)->count(),
            'categories' => Category::count(),
            'suppliers' => Supplier::count(),
            'customers' => Customer::count(),
            'users' => User::count(),
            'stock_units' => (int) Product::sum('stock'),
            // Nilai persediaan = jumlah (stok x harga beli)
            'stock_value' => (int) Product::query()
                ->selectRaw('COALESCE(SUM(stock * purchase_price), 0) as total')
                ->value('total'),
            'low_stock' => Product::lowStock()->count(),
            'out_of_stock' => Product::outOfStock()->count(),
            // Pembelian bulan ini (Admin & Gudang)
            'purchase_month' => $canManageStock
                ? ((int) Purchase::query()->where('purchase_date', '>=', $startOfMonth->toDateString())->sum('total')
                    + (int) RestockRequest::query()
                        ->whereIn('status', [RestockRequest::FINANCE_APPROVED, RestockRequest::RECEIVED])
                        ->where('finance_approved_at', '>=', $startOfMonth)
                        ->sum('total'))
                : 0,
        ];

        // Penjualan yang sudah diverifikasi Keuangan (PAID sampai COMPLETED). Kasir: hanya miliknya sendiri.
        $completedSales = fn () => Sale::query()
            ->recognizedRevenue()
            ->when($isCashier, fn ($query) => $query->where('user_id', $user->id));

        $salesStats = [
            'today_count' => $completedSales()->where('payment_verified_at', '>=', $startOfDay)->count(),
            'today_total' => (int) $completedSales()->where('payment_verified_at', '>=', $startOfDay)->sum('total'),
            'month_count' => $completedSales()->where('payment_verified_at', '>=', $startOfMonth)->count(),
            'month_total' => (int) $completedSales()->where('payment_verified_at', '>=', $startOfMonth)->sum('total'),
            'month_profit' => 0,
        ];

        // Laba kotor bulan ini = omzet (setelah diskon) - harga pokok barang terjual. Hanya Admin.
        if ($user->isAdmin()) {
            $cogs = (int) SaleItem::query()
                ->whereHas('sale', fn ($query) => $query->recognizedRevenue()->where('payment_verified_at', '>=', $startOfMonth))
                ->selectRaw('COALESCE(SUM(cost_price * quantity), 0) as cogs')
                ->value('cogs');

            $salesStats['month_profit'] = $salesStats['month_total'] - $cogs;
        }

        // Produk yang perlu direstok (habis atau menipis), yang paling sedikit di atas
        $restock = Product::active()->with('category')
            ->needsRestock()
            ->orderBy('stock')
            ->orderBy('name')
            ->limit(8)
            ->get();

        // Transaksi terbaru (Admin & Kasir)
        $latestSales = collect();
        if ($user->hasRole(User::ROLE_ADMIN, User::ROLE_KASIR)) {
            $latestSales = Sale::query()
                ->with(['customer', 'user'])
                ->when($isCashier, fn ($query) => $query->where('user_id', $user->id))
                ->orderByDesc('sale_date')
                ->orderByDesc('id')
                ->limit(6)
                ->get();
        }

        // Pergerakan stok terbaru (Admin & Gudang)
        $latestMovements = collect();
        if ($canManageStock) {
            $latestMovements = StockMovement::query()
                ->with(['product', 'user'])
                ->orderByDesc('id')
                ->limit(6)
                ->get();
        }

        // Data grafik (JSON untuk public/assets/js/charts.js)
        $charts = [];

        if ($user->hasRole(User::ROLE_ADMIN, User::ROLE_KASIR)) {
            $series = $reports->dailySales(now()->subDays(13), now(), $isCashier ? $user->id : null);

            $charts['revenue'] = [
                'labels' => $series->map(fn ($row) => substr($row['date'], 8, 2).'/'.substr($row['date'], 5, 2))->values(),
                'values' => $series->pluck('revenue')->values(),
                'format' => 'rupiah',
            ];
        }

        if ($user->isAdmin()) {
            $top = $reports->topProducts($startOfMonth, now(), null, null, 5);

            $charts['top_products'] = [
                'labels' => $top->pluck('name')->values(),
                'values' => $top->pluck('qty')->values(),
                'format' => 'number',
            ];
        }

        if ($canManageStock) {
            $byCategory = $reports->stockByCategory();

            $charts['stock_value'] = [
                'labels' => $byCategory->pluck('name')->values(),
                'values' => $byCategory->pluck('stock_value')->values(),
                'format' => 'rupiah',
            ];
        }

        return view('dashboard', compact('stats', 'salesStats', 'restock', 'latestSales', 'latestMovements', 'charts'));
    }
}
