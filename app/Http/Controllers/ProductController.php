<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\ProductApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private readonly ProductApprovalService $approvals) {}

    public function index(Request $request): View
    {
        $products = Product::with(['category', 'supplier'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = $request->input('search');
                $query->where(fn ($q) => $q->where('sku', 'like', "%{$term}%")
                    ->orWhere('name', 'like', "%{$term}%")
                    ->orWhere('brand', 'like', "%{$term}%"));
            })
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->input('category_id')))
            ->when($request->filled('approval_status'), fn ($q) => $q->where('approval_status', $request->input('approval_status')))
            ->when($request->input('stock_status') === 'habis', fn ($q) => $q->where('stock', '<=', 0))
            ->when($request->input('stock_status') === 'menipis', fn ($q) => $q->whereColumn('stock', '<=', 'min_stock'))
            ->orderByRaw("CASE approval_status WHEN 'PENDING_ADMIN' THEN 0 WHEN 'REJECTED' THEN 1 ELSE 2 END")
            ->orderBy('name')->paginate(10)->withQueryString();

        $categories = Category::orderBy('name')->get();
        return view('products.index', compact('products', 'categories'));
    }

    public function create(): View
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        return view('products.create', compact('categories', 'suppliers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules() + [
            'tracks_serial' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $image = $data['image'] ?? null;
        unset($data['image']);
        $data['stock'] = 0;
        $data['reserved_stock'] = 0;
        $data['is_active'] = false;
        $data['tracks_serial'] = $request->boolean('tracks_serial');
        if ($image) $data['image_path'] = $image->store('products', 'public');

        $product = Product::create($data);
        $product->forceFill([
            'approval_status' => 'PENDING_ADMIN',
            'submitted_by' => $request->user()->id,
        ])->save();

        return redirect()->route('products.index')
            ->with('success', 'Produk dikirim ke antrean persetujuan Admin. Produk belum dapat dijual.');
    }

    public function show(Product $product): View
    {
        $product->load(['category', 'supplier', 'serials']);
        return view('products.show', compact('product'));
    }

    public function edit(Product $product): View
    {
        abort_unless(auth()->user()->hasRole('gudang'), 403);
        $categories = Category::orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();
        return view('products.edit', compact('product', 'categories', 'suppliers'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        abort_unless($request->user()->hasRole('gudang'), 403);
        $data = $request->validate($this->rules($product) + [
            'tracks_serial' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['sometimes', 'boolean'],
        ]);

        if ($request->boolean('tracks_serial') !== (bool) $product->tracks_serial
            && ((int) $product->stock > 0 || $product->serials()->exists())) {
            return back()->withErrors([
                'tracks_serial' => 'Pengaturan pelacakan IMEI tidak dapat diubah setelah stok/nomor seri pernah dicatat. Ajukan penyesuaian data melalui administrator.',
            ])->withInput();
        }

        $image = $data['image'] ?? null;
        $removeImage = $request->boolean('remove_image');
        unset($data['image'], $data['remove_image']);
        $oldImage = $product->image_path;
        if ($image) $data['image_path'] = $image->store('products', 'public');
        elseif ($removeImage) $data['image_path'] = null;

        $product->fill($data);
        $product->tracks_serial = $request->boolean('tracks_serial');
        // Perubahan data master harus diperiksa ulang oleh Admin.
        $product->approval_status = 'PENDING_ADMIN';
        $product->is_active = false;
        $product->submitted_by = $request->user()->id;
        $product->approved_by = null;
        $product->approved_at = null;
        $product->rejection_reason = null;
        $product->save();

        if (($image || $removeImage) && $oldImage) Storage::disk('public')->delete($oldImage);

        return redirect()->route('products.index')
            ->with('success', 'Perubahan produk dikirim kembali untuk persetujuan Admin.');
    }

    public function approve(Request $request, Product $product): RedirectResponse
    {
        $this->approvals->approve($product, $request->user());
        return back()->with('success', 'Produk disetujui dan diaktifkan.');
    }

    public function reject(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'min:5', 'max:500']]);
        $this->approvals->reject($product, $request->user(), $data['rejection_reason']);
        return back()->with('success', 'Produk ditolak. Gudang dapat memperbaiki dan mengajukannya kembali.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        abort_unless(auth()->user()->hasRole('gudang'), 403);
        if ($product->saleItems()->exists() || $product->purchaseItems()->exists()
            || $product->stockMovements()->exists() || $product->serials()->exists()) {
            return back()->with('error', 'Produk memiliki riwayat stok/transaksi. Ajukan penonaktifan melalui Admin.');
        }
        if ($product->image_path) Storage::disk('public')->delete($product->image_path);
        $product->delete();
        return redirect()->route('products.index')->with('success', 'Produk berhasil dihapus.');
    }

    private function rules(?Product $product = null): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'sku' => ['required', 'string', 'max:50', Rule::unique('products', 'sku')->ignore($product?->id)],
            'name' => ['required', 'string', 'max:150'],
            'brand' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:20'],
            'warranty_months' => ['required', 'integer', 'min:0', 'max:120'],
        ];
    }
}