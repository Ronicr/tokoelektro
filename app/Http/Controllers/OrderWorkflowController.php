<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Services\OrderWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderWorkflowController extends Controller
{
    public function __construct(private readonly OrderWorkflowService $workflow) {}

    public function paymentQueue(): View
    {
        $sales = Sale::query()->with(['customer', 'cashier', 'items.product'])
            ->where('status', Sale::STATUS_PENDING_PAYMENT)->latest('sale_date')->paginate(15);
        return view('finance.payments', compact('sales'));
    }

    public function verifyPayment(Request $request, Sale $sale): RedirectResponse
    {
        $this->workflow->verifyPayment($sale, $request->user());
        return back()->with('success', "Pembayaran {$sale->invoice_no} diverifikasi. Gudang kini dapat memproses pesanan.");
    }

    public function shipmentQueue(): View
    {
        $sales = Sale::query()->with(['customer', 'cashier', 'items.product'])
            ->whereIn('status', [Sale::STATUS_PAID, Sale::STATUS_PACKING, Sale::STATUS_SHIPPED])
            ->latest('sale_date')->paginate(15);
        return view('warehouse.shipments', compact('sales'));
    }

    public function pack(Request $request, Sale $sale): RedirectResponse
    {
        $this->workflow->pack($sale, $request->user());
        return back()->with('success', "Pesanan {$sale->invoice_no} masuk tahap PACKING.");
    }

    public function ship(Request $request, Sale $sale): RedirectResponse
    {
        $data = $request->validate(['shipping_tracking_no' => ['required', 'string', 'min:4', 'max:100']]);
        $this->workflow->ship($sale, $request->user(), $data['shipping_tracking_no']);
        return back()->with('success', "Pesanan {$sale->invoice_no} ditandai SHIPPED.");
    }

    public function complete(Request $request, Sale $sale): RedirectResponse
    {
        $this->workflow->complete($sale, $request->user());
        return back()->with('success', "Pesanan {$sale->invoice_no} selesai.");
    }
}