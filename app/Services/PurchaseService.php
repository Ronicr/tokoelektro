<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Proses bisnis utama #2: pembelian / barang masuk dari supplier.
 * Satu transaksi database: purchases, purchase_items, products (stok & harga beli), stock_movements.
 */
class PurchaseService
{
    public function __construct(private readonly StockService $stock)
    {
    }

    /**
     * @param  array{supplier_id:int, purchase_date:string, notes?:?string, update_cost?:bool, items:array<int,array{product_id:int,quantity:int,purchase_price:int}>}  $data
     */
    public function create(User $officer, array $data): Purchase
    {
        $date = Carbon::parse($data['purchase_date']);
        DocumentNumber::ensure('PO', $date); // di luar transaksi

        return DB::transaction(function () use ($officer, $data, $date) {
            // Urut berdasarkan id produk agar urutan penguncian konsisten (hindari deadlock)
            $lines = collect($data['items'])
                ->map(fn (array $i) => [
                    'product_id' => (int) $i['product_id'],
                    'quantity' => (int) $i['quantity'],
                    'purchase_price' => (int) $i['purchase_price'],
                ])
                ->sortBy('product_id')
                ->values();

            // ATURAN PENGUNCIAN (sama dengan SaleService): produk (urut id) -> nomor dokumen -> tulis data.
            // Produk dikunci DULU sebelum menulis purchase_items. INSERT purchase_items memicu pengecekan
            // foreign key (kunci S pada baris produk); bila kunci X baru diminta sesudahnya, dua transaksi
            // dapat saling menunggu ("deadlock upgrade kunci"). Dengan mengunci di awal, hal itu mustahil.
            Product::query()
                ->whereIn('id', $lines->pluck('product_id')->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $total = (int) $lines->sum(fn (array $l) => $l['quantity'] * $l['purchase_price']);

            $purchase = Purchase::create([
                'reference_no' => DocumentNumber::next('PO', $date),
                'supplier_id' => $data['supplier_id'],
                'user_id' => $officer->id,
                'purchase_date' => $date->toDateString(),
                'total' => $total,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($lines as $line) {
                $purchase->items()->create([
                    'product_id' => $line['product_id'],
                    'quantity' => $line['quantity'],
                    'purchase_price' => $line['purchase_price'],
                    'subtotal' => $line['quantity'] * $line['purchase_price'],
                ]);

                $this->stock->move(
                    $line['product_id'],
                    $line['quantity'],
                    StockMovement::TYPE_PURCHASE,
                    $officer,
                    $purchase,
                    $purchase->reference_no,
                    'Pembelian '.$purchase->reference_no,
                );

                // Metode "harga beli terakhir": HPP produk mengikuti harga pembelian terbaru
                if (! empty($data['update_cost'])) {
                    Product::query()->whereKey($line['product_id'])->update(['purchase_price' => $line['purchase_price']]);
                }
            }

            return $purchase->load(['items.product', 'supplier']);
        }, 3);
    }
}
