<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Manajemen stok: ringkasan, penyesuaian (stok opname), dan kartu stok. */
class StockController extends Controller
{
    public function __construct(private readonly StockService $stock)
    {
    }

    /** Ringkasan stok seluruh produk. */
    public function index(Request $request): View
    {
        $base = Product::query()
            ->search($request->q)
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->category_id))
            ->when($request->stock_status === 'habis', fn ($q) => $q->outOfStock())
            ->when($request->stock_status === 'menipis', fn ($q) => $q->lowStock())
            ->when($request->stock_status === 'aman', fn ($q) => $q->safeStock());

        $summary = [
            'units' => (int) (clone $base)->sum('stock'),
            'value' => (int) (clone $base)->selectRaw('COALESCE(SUM(stock * purchase_price), 0) as total')->value('total'),
        ];

        $products = $base->with('category')->orderBy('name')->paginate(10)->withQueryString();
        $categories = Category::orderBy('name')->pluck('name', 'id');

        return view('stock.index', compact('products', 'categories', 'summary'));
    }

    /** Form penyesuaian stok (hasil stok opname / barang rusak / hilang). */
    public function create(Request $request): View
    {
        $products = Product::orderBy('name')->get(['id', 'sku', 'name', 'stock', 'tracks_serial']);

        return view('stock.adjust', [
            'products' => $products,
            'selected' => $request->integer('product_id') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(
            [
                'product_id' => ['required', 'integer', 'exists:products,id'],
                'new_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
                'notes' => ['required', 'string', 'min:5', 'max:255'],
                'serial_numbers' => ['nullable', 'string', 'max:20000'],
                'serial_disposition' => ['nullable', Rule::in([ProductSerial::DAMAGED, ProductSerial::LOST])],
            ],
            [],
            ['notes' => 'alasan penyesuaian', 'new_stock' => 'stok fisik']
        );

        $diff = DB::transaction(function () use ($data, $request) {
            $product = Product::query()->whereKey($data['product_id'])->lockForUpdate()->firstOrFail();
            $diff = (int) $data['new_stock'] - $product->stock;

            if ($diff > 0) {
                throw ValidationException::withMessages([
                    'new_stock' => 'Penambahan stok hanya boleh dilakukan melalui penerimaan restock berstatus FINANCE_APPROVED.',
                ]);
            }

            if ($diff < 0 && ((int) $product->stock + $diff) < (int) $product->reserved_stock) {
                throw ValidationException::withMessages([
                    'new_stock' => 'Penyesuaian tidak boleh mengurangi stok di bawah jumlah unit yang sedang direservasi untuk pesanan.',
                ]);
            }

            $serialNumbers = blank($data['serial_numbers'] ?? null)
                ? []
                : array_values(array_unique(array_filter(array_map('trim', preg_split('/[,\\r\\n]+/', $data['serial_numbers']) ?: []))));

            if ($product->tracks_serial) {
                if ($diff >= 0) {
                    throw ValidationException::withMessages(['new_stock' => 'Untuk produk ber-IMEI, stok hanya boleh berkurang melalui pencatatan nomor seri yang rusak atau hilang.']);
                }
                if (count($serialNumbers) !== abs($diff)) {
                    throw ValidationException::withMessages(['serial_numbers' => 'Masukkan tepat '.abs($diff).' nomor seri yang akan dikeluarkan dari stok.']);
                }
                $disposition = $data['serial_disposition'] ?? null;
                if (! in_array($disposition, [ProductSerial::DAMAGED, ProductSerial::LOST], true)) {
                    throw ValidationException::withMessages(['serial_disposition' => 'Pilih status rusak atau hilang.']);
                }
                $serialRows = ProductSerial::query()
                    ->where('product_id', $product->id)
                    ->whereIn('serial_number', $serialNumbers)
                    ->where('status', ProductSerial::AVAILABLE)
                    ->lockForUpdate()->get();
                if ($serialRows->count() !== count($serialNumbers)) {
                    throw ValidationException::withMessages(['serial_numbers' => 'Sebagian nomor seri tidak tersedia, bukan milik produk ini, atau sudah dipesan/terjual.']);
                }
                $serialRows->each(fn (ProductSerial $serial) => $serial->update(['status' => $disposition]));
            } elseif ($serialNumbers !== [] || filled($data['serial_disposition'] ?? null)) {
                throw ValidationException::withMessages(['serial_numbers' => 'Nomor seri hanya dapat dicatat untuk produk yang menggunakan pelacakan IMEI.']);
            }

            if ($diff === 0) {
                throw ValidationException::withMessages([
                    'new_stock' => 'Stok fisik sama dengan stok di sistem, tidak ada yang perlu disesuaikan.',
                ]);
            }

            $this->stock->move($product, $diff, StockMovement::TYPE_ADJUSTMENT, $request->user(), null, null, $data['notes']);

            return $diff;
        }, 3); // 3x percobaan otomatis bila terjadi deadlock

        return redirect()->route('stock.movements', ['product_id' => $data['product_id']])
            ->with('success', 'Stok fisik berhasil dikurangi dan dicatat pada kartu stok ('.$diff.' unit).');
    }

    /** Riwayat pergerakan stok (kartu stok), bisa difilter per produk. */
    public function movements(Request $request): View
    {
        $request->validate([
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'type' => ['nullable', Rule::in(array_keys(StockMovement::TYPES))],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $movements = StockMovement::query()
            ->with(['product:id,sku,name', 'user:id,name'])
            ->when($request->filled('product_id'), fn ($q) => $q->where('product_id', $request->product_id))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->when($request->filled('start_date'), fn ($q) => $q->whereDate('created_at', '>=', $request->start_date))
            ->when($request->filled('end_date'), fn ($q) => $q->whereDate('created_at', '<=', $request->end_date))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $productOptions = Product::orderBy('name')->get(['id', 'sku', 'name'])
            ->mapWithKeys(fn ($p) => [$p->id => $p->sku.' - '.$p->name]);

        $product = $request->filled('product_id') ? Product::find($request->product_id) : null;

        return view('stock.movements', compact('movements', 'productOptions', 'product'));
    }
}
