<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\SaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function __construct(private readonly SaleService $sales)
    {
    }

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
            ->when(! $user->isAdmin(), fn ($query) => $query->where('user_id', $user->id))
            ->when($user->isAdmin() && $request->filled('user_id'), fn ($query) => $query->where('user_id', $request->user_id))
            ->when($request->filled('q'), function ($query) use ($request) {
                $like = '%'.$request->input('q').'%';
                $query->where(fn ($where) => $where->where('invoice_no', 'like', $like)
                    ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', $like)));
            })
            ->when($request->filled('start_date'), fn ($query) => $query->whereDate('sale_date', '>=', $request->start_date))
            ->when($request->filled('end_date'), fn ($query) => $query->whereDate('sale_date', '<=', $request->end_date))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->when($request->filled('payment_method'), fn ($query) => $query->where('payment_method', $request->payment_method));

        $summary = [
            'count' => (clone $base)->count(),
            'completed' => (clone $base)->completed()->count(),
            'revenue' => (int) (clone $base)->completed()->sum('total'),
        ];

        $sales = $base
            ->with(['customer', 'cashier'])
            ->withCount('items')
            ->latest('sale_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $cashiers = $user->isAdmin()
            ? User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_KASIR])->orderBy('name')->pluck('name', 'id')
            : collect();

        return view('sales.index', compact('sales', 'summary', 'cashiers'));
    }

    public function create(): View
    {
        $products = Product::query()
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->orderBy('name')
            ->get()
            ->map(fn (Product $product) => [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'brand' => null,
                'price' => (int) round((float) $product->selling_price),
                'stock' => (int) $product->stock,
            ])
            ->values();

        $customers = Customer::orderBy('name')->pluck('name', 'id');

        return view('sales.create', compact('products', 'customers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'payment_method' => ['required', Rule::in(array_keys(Sale::PAYMENT_METHODS))],
            'discount' => ['nullable', 'integer', 'min:0', 'max:999999999'],
            'paid_amount' => ['nullable', 'required_if:payment_method,tunai', 'integer', 'min:0', 'max:9999999999'],
            'notes' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $sale = $this->sales->create($request->user(), $data);

        return redirect()->route('sales.show', $sale)
            ->with('success', "Transaksi {$sale->invoice_no} berhasil disimpan.");
    }

    public function show(Request $request, Sale $sale): View
    {
        $this->authorizeSale($request, $sale);
        $sale->load(['items.product', 'customer', 'cashier', 'canceller']);

        return view('sales.show', compact('sale'));
    }

    public function invoice(Request $request, Sale $sale): View
    {
        $this->authorizeSale($request, $sale);
        $sale->load(['items.product', 'customer', 'cashier']);

        return view('sales.invoice', compact('sale'));
    }

    public function cancel(Request $request, Sale $sale): RedirectResponse
    {
        $data = $request->validate([
            'cancel_reason' => ['required', 'string', 'min:5', 'max:255'],
        ]);

        $this->sales->cancel($sale, $request->user(), $data['cancel_reason']);

        return redirect()->route('sales.show', $sale)
            ->with('success', "Transaksi {$sale->invoice_no} dibatalkan dan stok dikembalikan.");
    }

    private function authorizeSale(Request $request, Sale $sale): void
    {
        abort_unless(
            $request->user()->isAdmin() || (int) $sale->user_id === (int) $request->user()->id,
            403,
            'Anda hanya dapat membuka transaksi milik Anda sendiri.'
        );
    }
}
