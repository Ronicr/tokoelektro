<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Sale;
use App\Models\User;
use App\Services\OrderWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function __construct(private readonly OrderWorkflowService $workflow) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['nullable', Rule::in(array_keys(Sale::STATUSES))],
            'payment_method' => ['nullable', Rule::in(array_keys(Sale::PAYMENT_METHODS))],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $base = Sale::query()
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->when($user->isAdmin() && $request->filled('user_id'), fn ($q) => $q->where('user_id', $request->user_id))
            ->when($request->filled('q'), function ($q) use ($request) {
                $like = '%'.$request->input('q').'%';
                $q->where(fn ($where) => $where->where('invoice_no', 'like', $like)
                    ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', $like)));
            })
            ->when($request->filled('start_date'), fn ($q) => $q->whereDate('sale_date', '>=', $request->start_date))
            ->when($request->filled('end_date'), fn ($q) => $q->whereDate('sale_date', '<=', $request->end_date))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('payment_method'), fn ($q) => $q->where('payment_method', $request->payment_method));

        $summary = [
            'count' => (clone $base)->count(),
            'completed' => (clone $base)->completed()->count(),
            'revenue' => (int) (clone $base)->recognizedRevenue()->sum('total'),
        ];
        $sales = $base->with(['customer', 'cashier'])->withCount('items')
            ->latest('sale_date')->latest('id')->paginate(10)->withQueryString();
        $cashiers = $user->isAdmin()
            ? User::where('role', User::ROLE_KASIR)->orderBy('name')->pluck('name', 'id')
            : collect();

        return view('sales.index', compact('sales', 'summary', 'cashiers'));
    }

    public function create(): View
    {
        $products = Product::active()->whereRaw('(stock - reserved_stock) > 0')
            ->with(['serials' => fn ($q) => $q->where('status', ProductSerial::AVAILABLE)->orderBy('serial_number')])
            ->orderBy('name')->get()
            ->map(fn (Product $p) => [
                'id' => $p->id, 'sku' => $p->sku, 'name' => $p->name,
                'brand' => $p->brand, 'price' => (int) round((float) $p->selling_price),
                'stock' => (int) $p->stock, 'available_stock' => (int) $p->available_stock,
                'tracks_serial' => (bool) $p->tracks_serial,
                'available_serials' => $p->serials->pluck('serial_number')->values(),
            ])->values();
        $customers = Customer::orderBy('name')->pluck('name', 'id');
        return view('sales.create', compact('products', 'customers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $channel = $request->input('channel', 'POS');
        $allowedMethods = $channel === 'ONLINE'
            ? ['transfer', 'qris', 'debit']
            : array_keys(Sale::PAYMENT_METHODS);

        $data = $request->validate([
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'channel' => ['required', Rule::in(['POS', 'ONLINE'])],
            'payment_method' => ['required', Rule::in($allowedMethods)],
            'discount' => ['nullable', 'integer', 'min:0', 'max:999999999'],
            'paid_amount' => ['nullable', 'required_if:payment_method,tunai', 'integer', 'min:0', 'max:9999999999'],
            'payment_proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.serial_numbers' => ['nullable', 'string', 'max:20000'],
        ]);

        if ($request->hasFile('payment_proof')) {
            $data['payment_proof_path'] = $request->file('payment_proof')->store('sale-payment-proofs');
        }

        try {
            $sale = $this->workflow->create($request->user(), $data);
        } catch (\\Throwable $exception) {
            if (! empty($data['payment_proof_path'])) {
                Storage::delete($data['payment_proof_path']);
            }
            throw $exception;
        }

        $message = $channel === 'POS'
            ? "Transaksi {$sale->invoice_no} selesai. Pembayaran diterima dan dicatat oleh Kasir."
            : "Pesanan online {$sale->invoice_no} dibuat. Kasir mengonfirmasi setelah dana dipastikan diterima Keuangan.";

        return redirect()->route('sales.show', $sale)->with('success', $message);
    }

    public function confirmPayment(Request $request, Sale $sale): RedirectResponse
    {
        $this->authorizeSale($request, $sale);
        $this->workflow->confirmPayment($sale, $request->user());

        $message = $sale->channel === 'POS'
            ? "Pembayaran {$sale->invoice_no} dikonfirmasi dan transaksi diselesaikan."
            : "Pembayaran {$sale->invoice_no} dikonfirmasi Kasir. Pesanan kini dapat diproses Gudang.";

        return redirect()->route('sales.show', $sale)->with('success', $message);
    }

    public function paymentProof(Request $request, Sale $sale)
    {
        $this->authorizeSale($request, $sale);
        abort_unless($sale->payment_proof_path && Storage::exists($sale->payment_proof_path), 404);

        return Storage::download($sale->payment_proof_path);
    }

    public function show(Request $request, Sale $sale): View
    {
        $this->authorizeSale($request, $sale);
        $sale->load(['items.product', 'items.serials', 'customer', 'cashier', 'canceller', 'paymentVerifier', 'packer', 'shipper']);
        return view('sales.show', compact('sale'));
    }

    public function invoice(Request $request, Sale $sale): View
    {
        $this->authorizeSale($request, $sale);
        $sale->load(['items.product', 'items.serials', 'customer', 'cashier']);
        return view('sales.invoice', compact('sale'));
    }

    public function cancel(Request $request, Sale $sale): RedirectResponse
    {
        $data = $request->validate(['cancel_reason' => ['required', 'string', 'min:5', 'max:255']]);
        $this->workflow->cancel($sale, $request->user(), $data['cancel_reason']);
        return redirect()->route('sales.show', $sale)->with('success', "Pesanan {$sale->invoice_no} dibatalkan sesuai prosedur.");
    }

    private function authorizeSale(Request $request, Sale $sale): void
    {
        abort_unless($request->user()->isAdmin() || (int) $sale->user_id === (int) $request->user()->id, 403,
            'Anda hanya dapat membuka transaksi milik Anda sendiri.');
    }
}