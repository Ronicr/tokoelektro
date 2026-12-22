<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * POS: transaksi selesai saat Kasir menerima pembayaran. ONLINE: PENDING_PAYMENT -> PAID -> PACKING -> SHIPPED -> COMPLETED.
 * Stok fisik dikurangi saat Kasir mengonfirmasi pembayaran; sebelum itu unit direservasi.
 */
class OrderWorkflowService
{
    public function __construct(private readonly StockService $stock) {}

    public function create(User $cashier, array $data): Sale
    {
        abort_unless($cashier->hasRole(User::ROLE_KASIR), 403);
        $now = now();
        DocumentNumber::ensure('INV', $now);

        return DB::transaction(function () use ($cashier, $data, $now) {
            $lines = collect($data['items'])->map(function (array $item) {
                return [
                    'product_id' => (int) $item['product_id'],
                    'quantity' => (int) $item['quantity'],
                    'serial_numbers' => $this->parseSerials($item['serial_numbers'] ?? ''),
                ];
            })->sortBy('product_id')->values();

            if ($lines->pluck('product_id')->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages(['items' => 'Produk yang sama hanya boleh muncul satu kali.']);
            }

            $products = Product::query()->whereIn('id', $lines->pluck('product_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $subtotal = 0;
            $built = [];
            foreach ($lines as $line) {
                $product = $products->get($line['product_id']);
                if (! $product || ! $product->is_active || $product->approval_status !== 'ACTIVE') {
                    throw ValidationException::withMessages(['items' => 'Produk tidak ditemukan atau belum disetujui Admin.']);
                }

                $available = (int) $product->stock - (int) $product->reserved_stock;
                if ($available < $line['quantity']) {
                    throw ValidationException::withMessages(['items' => "Stok tersedia {$product->name} hanya {$available} unit."]);
                }

                $serials = $line['serial_numbers'];
                if ($product->tracks_serial) {
                    if (count($serials) !== $line['quantity']) {
                        throw ValidationException::withMessages(['items' => "Masukkan tepat {$line['quantity']} nomor seri untuk {$product->name}, pisahkan dengan koma."]);
                    }
                    $availableSerials = ProductSerial::query()
                        ->where('product_id', $product->id)
                        ->whereIn('serial_number', $serials)
                        ->where('status', ProductSerial::AVAILABLE)
                        ->lockForUpdate()->get();
                    if ($availableSerials->count() !== count($serials)) {
                        throw ValidationException::withMessages(['items' => "Nomor seri {$product->name} tidak ditemukan, sudah terjual, atau sedang dipesan."]);
                    }
                } elseif ($serials !== []) {
                    throw ValidationException::withMessages(['items' => "Produk {$product->name} tidak menggunakan pelacakan nomor seri."]);
                }

                $price = (int) round((float) $product->selling_price);
                $cost = (int) round((float) $product->purchase_price);
                $subtotal += $price * $line['quantity'];
                $built[] = [$product, $line['quantity'], $price, $cost, $serials];
            }

            $discount = (int) ($data['discount'] ?? 0);
            if ($discount < 0 || $discount > $subtotal) {
                throw ValidationException::withMessages(['discount' => 'Diskon tidak boleh melebihi subtotal.']);
            }

            $grandTotal = $subtotal - $discount;
            $cashReceived = 0;
            $change = 0;
            if (($data['payment_method'] ?? null) === 'tunai') {
                $cashReceived = (int) ($data['paid_amount'] ?? 0);
                if ($cashReceived < $grandTotal) {
                    throw ValidationException::withMessages(['paid_amount' => 'Uang tunai yang dicatat tidak boleh kurang dari total transaksi.']);
                }
                $change = $cashReceived - $grandTotal;
            }

            $sale = Sale::create([
                'invoice_no' => DocumentNumber::next('INV', $now),
                'user_id' => $cashier->id,
                'customer_id' => $data['customer_id'] ?? null,
                'sale_date' => $now,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $grandTotal,
                'paid_amount' => 0,
                'change_amount' => 0,
                'cash_tendered_amount' => $cashReceived,
                'payment_method' => $data['payment_method'],
                'channel' => $data['channel'] ?? 'POS',
                'status' => Sale::STATUS_PENDING_PAYMENT,
                'payment_proof_path' => $data['payment_proof_path'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($built as [$product, $quantity, $price, $cost, $serials]) {
                $item = $sale->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'price' => $price,
                    'cost_price' => $cost,
                    'subtotal' => $price * $quantity,
                ]);
                $product->reserved_stock = (int) $product->reserved_stock + $quantity;
                $product->save();

                if ($serials !== []) {
                    ProductSerial::query()->where('product_id', $product->id)
                        ->whereIn('serial_number', $serials)
                        ->update(['status' => ProductSerial::RESERVED, 'sale_item_id' => $item->id]);
                }
            }

            $this->log($cashier, 'order.created', $sale, 'Pesanan dibuat dan stok direservasi.');

            // POS selesai saat Kasir menerima pembayaran; pesanan online menunggu konfirmasi Kasir.
            if ($sale->channel === 'POS') {
                return $this->confirmPayment($sale, $cashier);
            }

            return $sale->load(['items.product', 'customer', 'cashier']);
        }, 3);
    }

    /**
     * Kasir mengonfirmasi pembayaran pelanggan setelah memastikan dana diterima.
     * POS langsung selesai; pesanan ONLINE diteruskan ke Gudang setelah dikonfirmasi.
     */
    public function confirmPayment(Sale $sale, User $cashier): Sale
    {
        abort_unless($cashier->hasRole(User::ROLE_KASIR), 403);

        return DB::transaction(function () use ($sale, $cashier) {
            $locked = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();
            abort_unless((int) $locked->user_id === (int) $cashier->id, 403);
            $this->expectStatus($locked, Sale::STATUS_PENDING_PAYMENT, 'Hanya pesanan yang menunggu pembayaran yang dapat dikonfirmasi.');

            $nextStatus = $locked->channel === 'POS'
                ? Sale::STATUS_COMPLETED
                : Sale::STATUS_PAID;

            foreach ($locked->items()->orderBy('product_id')->get() as $item) {
                $product = Product::query()->whereKey($item->product_id)->lockForUpdate()->firstOrFail();
                if ((int) $product->reserved_stock < (int) $item->quantity || (int) $product->stock < (int) $item->quantity) {
                    throw ValidationException::withMessages(['payment' => "Reservasi atau stok fisik {$product->name} tidak mencukupi."]);
                }

                $product->reserved_stock -= (int) $item->quantity;
                $product->save();

                $this->stock->move(
                    $product->id,
                    -(int) $item->quantity,
                    StockMovement::TYPE_SALE,
                    $cashier,
                    $locked,
                    $locked->invoice_no,
                    'Pembayaran dikonfirmasi Kasir untuk '.$locked->invoice_no
                );

                if ($product->tracks_serial) {
                    $reservedSerials = ProductSerial::query()
                        ->where('sale_item_id', $item->id)
                        ->where('status', ProductSerial::RESERVED)
                        ->lockForUpdate()
                        ->get();

                    if ($reservedSerials->count() !== (int) $item->quantity) {
                        throw ValidationException::withMessages(['payment' => "Jumlah serial reservasi {$product->name} tidak cocok dengan jumlah unit pesanan."]);
                    }

                    $reservedSerials->each(fn (ProductSerial $serial) => $serial->update(['status' => ProductSerial::SOLD]));
                }
            }

            $confirmedAt = now();
            $locked->update([
                'status' => $nextStatus,
                'paid_amount' => $locked->total,
                'change_amount' => max(0, (int) $locked->cash_tendered_amount - (int) $locked->total),
                // Kolom lama dipertahankan agar riwayat dan laporan historis tetap kompatibel.
                'payment_verified_by' => $cashier->id,
                'payment_verified_at' => $confirmedAt,
                'completed_at' => $nextStatus === Sale::STATUS_COMPLETED ? $confirmedAt : null,
            ]);

            $this->log($cashier, 'order.payment_confirmed', $locked, 'Pembayaran dikonfirmasi Kasir setelah dana diterima.');
            return $locked->fresh(['items.product']);
        }, 3);
    }

    public function pack(Sale $sale, User $warehouse): Sale
    {
        abort_unless($warehouse->hasRole(User::ROLE_GUDANG), 403);
        return DB::transaction(function () use ($sale, $warehouse) {
            $locked = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();
            $this->expectStatus($locked, Sale::STATUS_PAID, 'Gudang hanya boleh mengemas pesanan yang sudah PAID.');
            $locked->update(['status' => Sale::STATUS_PACKING, 'packed_by' => $warehouse->id, 'packed_at' => now()]);
            $this->log($warehouse, 'order.packed', $locked, 'Pesanan mulai dikemas Gudang.');
            return $locked;
        });
    }

    public function ship(Sale $sale, User $warehouse, string $trackingNo): Sale
    {
        abort_unless($warehouse->hasRole(User::ROLE_GUDANG), 403);
        return DB::transaction(function () use ($sale, $warehouse, $trackingNo) {
            $locked = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();
            $this->expectStatus($locked, Sale::STATUS_PACKING, 'Pesanan harus berstatus PACKING sebelum dikirim.');
            $locked->update([
                'status' => Sale::STATUS_SHIPPED,
                'shipping_tracking_no' => $trackingNo,
                'shipped_by' => $warehouse->id,
                'shipped_at' => now(),
            ]);
            $this->log($warehouse, 'order.shipped', $locked, 'Pesanan dikirim dengan resi '.$trackingNo.'.');
            return $locked;
        });
    }

    public function complete(Sale $sale, User $warehouse): Sale
    {
        abort_unless($warehouse->hasRole(User::ROLE_GUDANG), 403);
        return DB::transaction(function () use ($sale, $warehouse) {
            $locked = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();
            $this->expectStatus($locked, Sale::STATUS_SHIPPED, 'Hanya pesanan SHIPPED yang dapat diselesaikan.');
            $locked->update(['status' => Sale::STATUS_COMPLETED, 'completed_at' => now()]);
            $this->log($warehouse, 'order.completed', $locked, 'Pesanan dinyatakan selesai.');
            return $locked;
        });
    }

    public function cancel(Sale $sale, User $admin, string $reason): Sale
    {
        abort_unless($admin->hasRole(User::ROLE_ADMIN), 403);
        return DB::transaction(function () use ($sale, $admin, $reason) {
            $locked = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === Sale::STATUS_CANCELLED) {
                throw ValidationException::withMessages(['cancel_reason' => 'Pesanan sudah dibatalkan.']);
            }
            if ($locked->status !== Sale::STATUS_PENDING_PAYMENT) {
                throw ValidationException::withMessages([
                    'cancel_reason' => 'Pembatalan langsung hanya tersedia sebelum pembayaran diverifikasi. Pesanan yang sudah PAID harus melalui proses retur/refund Keuangan agar kas dan stok tetap akurat.',
                ]);
            }

            foreach ($locked->items()->orderBy('product_id')->get() as $item) {
                $product = Product::query()->whereKey($item->product_id)->lockForUpdate()->firstOrFail();
                if ((int) $product->reserved_stock < (int) $item->quantity) {
                    throw ValidationException::withMessages(['cancel_reason' => 'Reservasi stok tidak konsisten; minta pemeriksaan administrator.']);
                }
                $product->reserved_stock -= (int) $item->quantity;
                $product->save();

                ProductSerial::query()->where('sale_item_id', $item->id)
                    ->where('status', ProductSerial::RESERVED)
                    ->update(['status' => ProductSerial::AVAILABLE, 'sale_item_id' => null]);
            }

            $locked->update([
                'status' => Sale::STATUS_CANCELLED, 'cancelled_at' => now(),
                'cancelled_by' => $admin->id, 'cancel_reason' => $reason,
            ]);
            $this->log($admin, 'order.cancelled', $locked, 'Pesanan dibatalkan: '.$reason);
            return $locked;
        }, 3);
    }

    private function expectStatus(Sale $sale, string $expected, string $message): void
    {
        if ($sale->status !== $expected) {
            throw ValidationException::withMessages(['status' => $message.' Status saat ini: '.$sale->status]);
        }
    }

    private function parseSerials(?string $value): array
    {
        if (blank($value)) return [];
        return array_values(array_unique(array_filter(array_map('trim', preg_split('/[,\\r\\n]+/', $value) ?: []))));
    }

    private function log(User $user, string $event, Sale $sale, string $description): void
    {
        ActivityLog::create([
            'user_id' => $user->id, 'event' => $event, 'subject_type' => Sale::class,
            'subject_id' => $sale->id, 'description' => $description,
        ]);
    }
}