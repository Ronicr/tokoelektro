<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Purchase;
use App\Models\RestockRequest;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceController extends Controller
{
    /**
     * Rekap keuangan: omzet terverifikasi - HPP - biaya operasional.
     * Nilai pembelian supplier ditampilkan terpisah dan tidak dikurangi lagi dari laba,
     * karena HPP barang terjual sudah dihitung dari sale_items.
     */
    /**
     * Prevent spreadsheet formula execution for free-text values in CSV exports.
     */
    private function safeCsvText(?string $value): string
    {
        $value = (string) $value;
        return preg_match('/^[=+@\\-\\t\\r]/u', $value) ? "'".$value : $value;
    }

    public function exportReport(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);
        $from = $filters['start_date'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['end_date'] ?? today()->toDateString();
        $start = $from.' 00:00:00';
        $end = $to.' 23:59:59';

        $sales = Sale::query()->recognizedRevenue()->whereBetween('payment_verified_at', [$start, $end]);
        $revenue = (int) (clone $sales)->sum('total');
        $cogs = (int) SaleItem::query()
            ->whereHas('sale', fn ($query) => $query->recognizedRevenue()->whereBetween('payment_verified_at', [$start, $end]))
            ->selectRaw('COALESCE(SUM(cost_price * quantity), 0) as total')
            ->value('total');

        $expenses = Expense::query()->whereBetween('expense_date', [$from, $to])->get();
        $expenseTotal = (int) $expenses->sum('amount');
        $legacyPurchases = (int) Purchase::query()->whereBetween('purchase_date', [$from, $to])->sum('total');
        $restocks = RestockRequest::query()
            ->whereIn('status', [RestockRequest::FINANCE_APPROVED, RestockRequest::RECEIVED])
            ->whereBetween('finance_approved_at', [$start, $end])
            ->get();
        $purchaseTotal = $legacyPurchases + (int) $restocks->sum('total');
        $grossProfit = $revenue - $cogs;
        $operatingProfit = $grossProfit - $expenseTotal;
        $cashFlowNet = $revenue - $expenseTotal - $purchaseTotal;

        return response()->streamDownload(function () use (
            $from, $to, $revenue, $cogs, $grossProfit, $expenseTotal,
            $operatingProfit, $legacyPurchases, $restocks, $purchaseTotal,
            $cashFlowNet, $expenses
        ) {
            $out = fopen('php://output', 'w');
            fwrite($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, ['Jenis', 'Tanggal/Referensi', 'Kategori/Keterangan', 'Jumlah (IDR)'], ';');
            fputcsv($out, ['Periode', $from.' s.d. '.$to, '', ''], ';');
            fputcsv($out, ['Omzet penjualan terverifikasi', '', 'PAID sampai COMPLETED', $revenue], ';');
            fputcsv($out, ['HPP barang terjual', '', 'Harga pokok unit terjual', $cogs], ';');
            fputcsv($out, ['Laba kotor', '', 'Omzet dikurangi HPP', $grossProfit], ';');
            fputcsv($out, ['Biaya operasional', '', 'Total pencatatan biaya', $expenseTotal], ';');
            foreach ($expenses as $expense) {
                fputcsv($out, ['Detail biaya', $expense->expense_date->format('Y-m-d'), $this->safeCsvText($expense->category.' - '.$expense->description), (int) $expense->amount], ';');
            }
            fputcsv($out, ['Laba operasional', '', 'Laba kotor dikurangi biaya operasional', $operatingProfit], ';');
            fputcsv($out, ['Pembelian lama', '', 'Riwayat sebelum workflow restock', $legacyPurchases], ';');
            foreach ($restocks as $restock) {
                fputcsv($out, ['Pembayaran restock', $restock->reference_no, 'Status '.$restock->status, (int) $restock->total], ';');
            }
            fputcsv($out, ['Total pembelian supplier', '', 'Pembelian lama + restock dibayar', $purchaseTotal], ';');
            fputcsv($out, ['Arus kas bersih indikatif', '', 'Omzet - biaya operasional - pembelian supplier; bukan laporan bank lengkap', $cashFlowNet], ';');
            fclose($out);
        }, 'laporan-keuangan_'.$from.'_'.$to.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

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
            ->whereBetween('payment_verified_at', [$start, $end]);

        $revenue = (int) $completedSales()->sum('total');
        $transactionCount = (int) $completedSales()->count();

        $cogs = (int) SaleItem::query()
            ->whereHas('sale', fn ($query) => $query->recognizedRevenue()->whereBetween('payment_verified_at', [$start, $end]))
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
