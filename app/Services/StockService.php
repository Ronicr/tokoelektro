<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\RestockRequest;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use LogicException;

/** Pintu terpusat untuk perubahan stok dan pencatatan kartu stok. */
class StockService
{
    public function move(
        int|Product $product,
        int $quantity,
        string $type,
        int|User $user,
        ?Model $reference = null,
        ?string $referenceNo = null,
        ?string $notes = null,
    ): StockMovement {
        if (DB::transactionLevel() < 1) {
            throw new LogicException('StockService::move() wajib dipanggil di dalam DB::transaction().');
        }

        if ($quantity === 0) {
            throw new LogicException('Jumlah pergerakan stok tidak boleh nol.');
        }

        $productId = $product instanceof Product ? $product->getKey() : $product;
        $userId = $user instanceof User ? $user->getKey() : $user;
        $locked = Product::query()->whereKey($productId)->lockForUpdate()->firstOrFail();
        $before = (int) $locked->stock;
        $after = $before + $quantity;

        if ($after < 0) {
            throw new InsufficientStockException($locked->name, $before, abs($quantity));
        }

        $locked->stock = $after;
        $locked->save();

        if ($product instanceof Product) {
            $product->stock = $after;
        }

        $referenceType = match (true) {
            $reference instanceof Sale => 'sale',
            $reference instanceof Purchase => 'purchase',
            $reference instanceof RestockRequest => 'restock',
            default => null,
        };

        return StockMovement::create([
            'product_id' => $productId,
            'user_id' => $userId,
            'type' => $type,
            'quantity' => $quantity,
            'stock_before' => $before,
            'stock_after' => $after,
            'reference_type' => $referenceType,
            'reference_id' => $reference?->getKey(),
            'reference_no' => $referenceNo,
            'notes' => $notes,
        ]);
    }
}
