<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Menyimpan penjualan, item, perubahan stok, dan invoice dalam satu transaksi. */
class SaleService
{
    public function __construct(private readonly StockService $stock)
    {
    }

    public function create(User $cashier, array $data): Sale
    {
        $now = now();
        DocumentNumber::ensure('INV', $now);

        return DB::transaction(function () use ($cashier, $data, $now) {
            $lines = $this->mergeLines($data['items']);

            $products = Product::query()
                ->whereIn('id', array_keys($lines))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $errors = [];
            $subtotal = 0;
            $built = [];

            foreach ($lines as $productId => $quantity) {
                $product = $products->get($productId);

                if (! $product) {
                    $errors[] = 'Ada produk yang tidak ditemukan. Muat ulang halaman lalu coba lagi.';
                } elseif (! $product->is_active) {
                    $errors[] = "Produk {$product->name} sedang nonaktif dan tidak dapat dijual.";
                } elseif ((int) $product->stock < $quantity) {
                    $errors[] = "Stok {$product->name} tidak cukup (tersedia {$product->stock}, diminta {$quantity}).";
                } else {
                    // Harga dibulatkan ke Rupiah utuh karena nilai transaksi disimpan sebagai integer.
                    $price = (int) round((float) $product->selling_price);
                    $costPrice = (int) round((float) $product->purchase_price);
                    $lineSubtotal = $price * $quantity;
                    $subtotal += $lineSubtotal;
                    $built[] = [$product, $quantity, $price, $costPrice, $lineSubtotal];
                }
            }

            if ($errors) {
                throw ValidationException::withMessages(['items' => $errors]);
            }

            $discount = (int) ($data['discount'] ?? 0);
            if ($discount > $subtotal) {
                throw ValidationException::withMessages(['discount' => 'Diskon tidak boleh melebihi subtotal belanja.']);
            }

            $total = $subtotal - $discount;
            $method = $data['payment_method'];

            if ($method === 'tunai') {
                $paid = (int) ($data['paid_amount'] ?? 0);
                if ($paid < $total) {
                    throw ValidationException::withMessages(['paid_amount' => 'Jumlah bayar kurang dari total belanja.']);
                }
                $change = $paid - $total;
            } else {
                $paid = $total;
                $change = 0;
            }

            $sale = Sale::create([
                'invoice_no' => DocumentNumber::next('INV', $now),
                'user_id' => $cashier->id,
                'customer_id' => $data['customer_id'] ?? null,
                'sale_date' => $now,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'paid_amount' => $paid,
                'change_amount' => $change,
                'payment_method' => $method,
                'status' => Sale::STATUS_COMPLETED,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($built as [$product, $quantity, $price, $costPrice, $lineSubtotal]) {
                $sale->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'price' => $price,
                    'cost_price' => $costPrice,
                    'subtotal' => $lineSubtotal,
                ]);

                $this->stock->move(
                    $product->id,
                    -$quantity,
                    StockMovement::TYPE_SALE,
                    $cashier,
                    $sale,
                    $sale->invoice_no,
                    'Penjualan '.$sale->invoice_no,
                );
            }

            return $sale->load(['items.product', 'customer', 'cashier']);
        }, 3);
    }

    public function cancel(Sale $sale, User $admin, string $reason): Sale
    {
        return DB::transaction(function () use ($sale, $admin, $reason) {
            $locked = Sale::query()->whereKey($sale->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === Sale::STATUS_CANCELLED) {
                throw ValidationException::withMessages([
                    'cancel_reason' => 'Transaksi ini sudah dibatalkan sebelumnya.',
                ]);
            }

            foreach ($locked->items()->orderBy('product_id')->get() as $item) {
                $this->stock->move(
                    $item->product_id,
                    $item->quantity,
                    StockMovement::TYPE_SALE_CANCEL,
                    $admin,
                    $locked,
                    $locked->invoice_no,
                    'Pembatalan '.$locked->invoice_no.': '.$reason,
                );
            }

            $locked->update([
                'status' => Sale::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => $admin->id,
                'cancel_reason' => $reason,
            ]);

            return $locked;
        }, 3);
    }

    private function mergeLines(array $items): array
    {
        $merged = [];

        foreach ($items as $item) {
            $id = (int) $item['product_id'];
            $merged[$id] = ($merged[$id] ?? 0) + (int) $item['quantity'];
        }

        ksort($merged);

        return $merged;
    }
}
