<?php

namespace App\\Http\\Controllers;

use App\\Models\\Expense;
use App\\Models\\Purchase;
use App\\Models\\RestockRequest;
use App\\Models\\Sale;
use Illuminate\\Http\\Request;
use Illuminate\\View\\View;
use Symfony\\Component\\HttpFoundation\\StreamedResponse;

class FinanceController extends Controller
{
    private function safeCsvText(?string $value): string
    {
        $value = (string) $value;
        return preg_match('/^[=+@\\-\\t\\r]/u', $value) ? "'".$value : $value;
    }

    /**
     * Laporan Keuangan: penerimaan online agregat, pembayaran supplier, dan biaya.
     * Rincian/monitoring transaksi penjualan hanya tersedia untuk Admin.
     */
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

        $onlineReceipts = (int) Sale::query()
            ->recognizedRevenue()
            ->where('channel', 'ONLINE')
            ->whereBetween('payment_verified_at', [$start, $end])
            ->sum('total');

        $expenses = Expense::query()->whereBetween('expense_date', [$from, $to])->get();
        $expenseTotal = (int) $expenses->sum('amount');

        $legacyPurchases = (int) Purchase::query()
            ->whereBetween('purchase_date', [$from, $to])
            ->sum('total');

        $restocks = RestockRequest::query()
            ->with('supplier')
            ->whereIn('status', [RestockRequest::FINANCE_APPROVED, RestockRequest::RECEIVED])
            ->whereBetween('finance_approved_at', [$start, $end])
            ->get();

        $purchaseTotal = $legacyPurchases + (int) $restocks->sum('total');
        $netOnlineFlow = $onlineReceipts - $expenseTotal - $purchaseTotal;

        return response()->streamDownload(function () use (
            $from, $to, $onlineReceipts, $expenses, $expenseTotal,
            $legacyPurchases, $restocks, $purchaseTotal, $netOnlineFlow
        ) {
            $out = fopen('php://output', 'w');
            fwrite($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, ['Jenis', 'Tanggal/Referensi', 'Keterangan', 'Jumlah (IDR)'], ';');
            fputcsv($out, ['Periode', $from.' s.d. '.$to, 'Laporan dana bagian Keuangan', ''], ';');
            fputcsv($out, ['Penerimaan dana online', '', 'Agregat pembayaran online yang dikonfirmasi Kasir', $onlineReceipts], ';');

            foreach ($expenses as $expense) {
                fputcsv($out, [
                    'Biaya operasional',
                    $expense->expense_date->format('Y-m-d'),
                    $this->safeCsvText($expense->category.' - '.$expense->description),
                    (int) $expense->amount,
                ], ';');
            }

            fputcsv($out, ['Pembelian lama', '', 'Riwayat pembelian sebelum workflow restock', $legacyPurchases], ';');
            foreach ($restocks as $restock) {
                fputcsv($out, [
                    'Pembayaran supplier',
                    $restock->reference_no,
                    $this->safeCsvText(($restock->supplier?->name ?? 'Supplier'). ' - '.$restock->status),
                    (int) $restock->total,
                ], ';');
            }
            fputcsv($out, ['Total pembayaran supplier', '', 'Pembelian lama + restock yang disetujui pembayarannya', $purchaseTotal], ';');
            fputcsv($out, ['Arus dana online bersih indikatif', '', 'Penerimaan online - biaya - pembayaran supplier; belum termasuk setoran tunai POS', $netOnlineFlow], ';');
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

        $onlineReceipts = (int) Sale::query()
            ->recognizedRevenue()
            ->where('channel', 'ONLINE')
            ->whereBetween('payment_verified_at', [$start, $end])
            ->sum('total');

        $expenseQuery = Expense::query()->whereBetween('expense_date', [$from, $to]);
        $expenseTotal = (int) (clone $expenseQuery)->sum('amount');
        $expenses = (clone $expenseQuery)->with('creator')->latest('expense_date')->latest('id')->get();
        $expenseByCategory = (clone $expenseQuery)
            ->selectRaw('category, COUNT(*) as item_count, COALESCE(SUM(amount), 0) as total')
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();

        $legacyPurchaseTotal = (int) Purchase::query()
            ->whereBetween('purchase_date', [$from, $to])
            ->sum('total');

        $restocks = RestockRequest::query()
            ->with('supplier')
            ->whereIn('status', [RestockRequest::FINANCE_APPROVED, RestockRequest::RECEIVED])
            ->whereBetween('finance_approved_at', [$start, $end])
            ->latest('finance_approved_at')
            ->get();

        $purchaseTotal = $legacyPurchaseTotal + (int) $restocks->sum('total');

        return view('finance.report', [
            'from' => $from,
            'to' => $to,
            'filters' => $filters,
            'summary' => [
                'online_receipts' => $onlineReceipts,
                'expenses' => $expenseTotal,
                'purchases' => $purchaseTotal,
                'net_online_flow' => $onlineReceipts - $expenseTotal - $purchaseTotal,
            ],
            'expenses' => $expenses,
            'expenseByCategory' => $expenseByCategory,
            'restocks' => $restocks,
            'legacyPurchaseTotal' => $legacyPurchaseTotal,
        ]);
    }
}
