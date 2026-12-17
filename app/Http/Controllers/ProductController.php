<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function __construct(private readonly StockService $stock)
    {
    }

    public function index(Request $request)
    {
        $products = Product::with(['category', 'supplier'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = $request->input('search');
                $query->where(function ($subquery) use ($term) {
                    $subquery->where('sku', 'like', "%{$term}%")
                        ->orWhere('name', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('category_id'), fn ($query) => $query->where('category_id', $request->input('category_id')))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $categories = Category::orderBy('name')->get();

        return view('products.index', compact('products', 'categories'));
    }

    public function create()
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();

        return view('products.create', compact('categories', 'suppliers'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'sku' => ['required', 'string', 'max:50', 'unique:products,sku'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:20'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $initialStock = (int) $data['stock'];
        $data['stock'] = 0;
        $data['is_active'] = $request->boolean('is_active', true);

        $product = DB::transaction(function () use ($data, $initialStock, $request) {
            $product = Product::create($data);

            if ($initialStock > 0) {
                $this->stock->move(
                    $product,
                    $initialStock,
                    StockMovement::TYPE_OPENING,
                    $request->user(),
                    null,
                    null,
                    'Saldo awal saat produk dibuat.'
                );
            }

            return $product;
        });

        return redirect()->route('products.index')
            ->with('success', 'Produk berhasil ditambahkan. Stok awal dicatat pada kartu stok.');
    }

    public function show(Product $product)
    {
        $product->load(['category', 'supplier']);

        return view('products.show', compact('product'));
    }

    public function edit(Product $product)
    {
        $categories = Category::orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();

        return view('products.edit', compact('product', 'categories', 'suppliers'));
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'sku' => [
                'required',
                'string',
                'max:50',
                Rule::unique('products', 'sku')->ignore($product->id),
            ],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:20'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $targetStock = (int) $data['stock'];
        unset($data['stock']);
        $data['is_active'] = $request->boolean('is_active');

        DB::transaction(function () use ($product, $data, $targetStock, $request) {
            $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $locked->update($data);

            $difference = $targetStock - (int) $locked->stock;

            if ($difference !== 0) {
                $this->stock->move(
                    $locked,
                    $difference,
                    StockMovement::TYPE_ADJUSTMENT,
                    $request->user(),
                    null,
                    null,
                    'Penyesuaian saldo melalui formulir edit produk.'
                );
            }
        });

        return redirect()->route('products.index')
            ->with('success', 'Produk berhasil diperbarui. Perubahan stok dicatat pada kartu stok.');
    }

    public function destroy(Product $product)
    {
        if ($product->saleItems()->exists()) {
            return back()->with('error', 'Produk tidak dapat dihapus karena sudah digunakan dalam transaksi penjualan.');
        }

        if ($product->stockMovements()->exists()) {
            return back()->with('error', 'Produk memiliki riwayat pergerakan stok sehingga tidak dapat dihapus. Nonaktifkan produk sebagai gantinya.');
        }

        $product->delete();

        return redirect()->route('products.index')
            ->with('success', 'Produk berhasil dihapus.');
    }
}
