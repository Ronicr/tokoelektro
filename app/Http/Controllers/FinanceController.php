<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Purchase;
use App\Models\RestockRequest;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceController extends Controller
{
    /**
     * Rekap kas operasional: omzet selesai - HPP - biaya operasional.
     * Nilai pembelian supplier ditampilkan terpisah dan tidak dikurangi lagi dari laba,
     * karena HPP barang terjual sudah dihitung dari sale_items.
     */
    public function report(Request $request): View
    {
        $filters = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $from = $filters['start_date'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['end_date'] ?? today()->toDateString();
        $start = $from.' 00:00:00';
        $end = $to.' 23:59:59';

        $completedSales = fn () => Sale::query()
            ->recognizedRevenue()
            ->whereBetween('sale_date', [$start, $end]);

        $revenue = (int) $completedSales()->sum('total');
        $transactionCount = (int) $completedSales()->count();

        $cogs = (int) SaleItem::query()
            ->whereHas('sale', fn ($query) => $query->recognizedRevenue()->whereBetween('sale_date', [$start, $end]))
            ->selectRaw('COALESCE(SUM(cost_price * quantity), 0) as total')
            ->value('total');

        $expenseQuery = Expense::query()->whereBetween('expense_date', [$from, $to]);
        $expenseTotal = (int) (clone $expenseQuery)->sum('amount');
        $expenses = (clone $expenseQuery)
            ->with('creator')
            ->latest('expense_date')
            ->latest('id')
            ->get();

        $expenseByCategory = (clone $expenseQuery)
            ->selectRaw('category, COUNT(*) as item_count, COALESCE(SUM(amount), 0) as total')
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();

        $legacyPurchaseTotal = (int) Purchase::query()
            ->whereBetween('purchase_date', [$from, $to])
            ->sum('total');

        $restockPaymentTotal = (int) RestockRequest::query()
            ->whereIn('status', [RestockRequest::FINANCE_APPROVED, RestockRequest::RECEIVED])
            ->whereBetween('finance_approved_at', [$start, $end])
            ->sum('total');

        $purchaseTotal = $legacyPurchaseTotal + $restockPaymentTotal;

        $grossProfit = $revenue - $cogs;

        return view('finance.report', [
            'from' => $from,
            'to' => $to,
            'filters' => $filters,
            'summary' => [
                'transactions' => $transactionCount,
                'revenue' => $revenue,
                'cogs' => $cogs,
                'gross_profit' => $grossProfit,
                'expenses' => $expenseTotal,
                'operating_profit' => $grossProfit - $expenseTotal,
                'purchases' => $purchaseTotal,
            ],
            'expenses' => $expenses,
            'expenseByCategory' => $expenseByCategory,
        ]);
    }
}
