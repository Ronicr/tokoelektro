<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\PurchaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pembelian / barang masuk dari supplier (gudang & admin). */
class PurchaseController extends Controller
{
    public function __construct(private readonly PurchaseService $purchases)
    {
    }

    public function index(Request $request): View
    {
        $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'supplier_id' => ['nullable', 'integer'],
        ]);

        $base = Purchase::query()
            ->when($request->filled('q'), function ($q) use ($request) {
                $like = '%'.$request->q.'%';
                $q->where(fn ($w) => $w->where('reference_no', 'like', $like)
                    ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', $like)));
            })
            ->when($request->filled('supplier_id'), fn ($q) => $q->where('supplier_id', $request->supplier_id))
            ->when($request->filled('start_date'), fn ($q) => $q->whereDate('purchase_date', '>=', $request->start_date))
            ->when($request->filled('end_date'), fn ($q) => $q->whereDate('purchase_date', '<=', $request->end_date));

        $summary = [
            'count' => (clone $base)->count(),
            'total' => (int) (clone $base)->sum('total'),
        ];

        $purchases = $base
            ->with(['supplier', 'user'])
            ->withCount('items')
            ->latest('purchase_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $suppliers = Supplier::orderBy('name')->pluck('name', 'id');

        return view('purchases.index', compact('purchases', 'summary', 'suppliers'));
    }

    public function create(): View
    {
        $products = Product::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'sku' => $p->sku,
                'name' => $p->name,
                'stock' => $p->stock,
                'cost' => $p->purchase_price,
            ])
            ->values();

        $suppliers = Supplier::orderBy('name')->pluck('name', 'id');

        return view('purchases.create', compact('products', 'suppliers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'purchase_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.purchase_price' => ['required', 'integer', 'min:0', 'max:999999999'],
        ]);
        $data['update_cost'] = $request->boolean('update_cost');

        $purchase = $this->purchases->create($request->user(), $data);

        $redirect = redirect()->route('purchases.show', $purchase)
            ->with('success', "Pembelian {$purchase->reference_no} berhasil dicatat dan stok bertambah.");

        // Peringatan bila harga beli baru melebihi harga jual (margin negatif)
        if ($data['update_cost']) {
            $risky = $purchase->items
                ->filter(fn ($item) => $item->purchase_price > $item->product->selling_price)
                ->map(fn ($item) => $item->product->name);

            if ($risky->isNotEmpty()) {
                $redirect->with('warning', 'Harga beli melebihi harga jual untuk: '.$risky->implode(', ').'. Periksa kembali harga jualnya.');
            }
        }

        return $redirect;
    }

    public function show(Purchase $purchase): View
    {
        $purchase->load(['items.product', 'supplier', 'user']);

        return view('purchases.show', compact('purchase'));
    }
}
