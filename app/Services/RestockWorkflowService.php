<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\RestockRequest;
use App\Models\RestockRequestItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RestockWorkflowService
{
    public function __construct(private readonly StockService $stock) {}

    public function create(User $warehouse, array $data): RestockRequest
    {
        abort_unless($warehouse->hasRole(User::ROLE_GUDANG), 403);
        $now = now();
        DocumentNumber::ensure('RST', $now);

        return DB::transaction(function () use ($warehouse, $data, $now) {
            $lines = collect($data['items'])->map(fn ($line) => [
                'product_id' => (int) $line['product_id'],
                'quantity' => (int) $line['quantity'],
                'unit_price' => (int) $line['unit_price'],
            ])->sortBy('product_id')->values();

            if ($lines->pluck('product_id')->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages(['items' => 'Produk yang sama hanya boleh muncul sekali.']);
            }

            $products = Product::query()->whereIn('id', $lines->pluck('product_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $total = 0;
            foreach ($lines as $line) {
                $product = $products->get($line['product_id']);
                if (! $product || $product->approval_status !== 'ACTIVE' || ! $product->is_active) {
                    throw ValidationException::withMessages(['items' => 'Pengajuan hanya dapat berisi produk aktif yang telah disetujui Admin.']);
                }
                if ((int) $product->stock > (int) $product->min_stock) {
                    throw ValidationException::withMessages(['items' => "Produk {$product->name} belum mencapai stok minimum; hanya produk habis/menipis yang dapat diajukan."]);
                }
                $total += $line['quantity'] * $line['unit_price'];
            }

            $request = RestockRequest::create([
                'reference_no' => DocumentNumber::next('RST', $now),
                'supplier_id' => $data['supplier_id'],
                'requested_by' => $warehouse->id,
                'status' => RestockRequest::SUBMITTED_TO_ADMIN,
                'submitted_at' => $now,
                'notes' => $data['notes'] ?? null,
                'total' => $total,
            ]);

            foreach ($lines as $line) {
                $request->items()->create([
                    'product_id' => $line['product_id'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'subtotal' => $line['quantity'] * $line['unit_price'],
                ]);
            }

            $this->log($warehouse, 'restock.submitted', $request, 'Pengajuan restock dikirim ke Admin.');
            return $request->load(['items.product', 'supplier']);
        }, 3);
    }

    public function approveByAdmin(RestockRequest $request, User $admin): RestockRequest
    {
        abort_unless($admin->hasRole(User::ROLE_ADMIN), 403);
        return DB::transaction(function () use ($request, $admin) {
            $locked = RestockRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->expectStatus($locked, RestockRequest::SUBMITTED_TO_ADMIN, 'Admin hanya dapat memutuskan pengajuan yang baru dikirim.');
            $locked->update([
                'status' => RestockRequest::ADMIN_APPROVED,
                'approved_by_admin' => $admin->id,
                'admin_approved_at' => now(),
                'rejection_reason' => null,
            ]);
            $this->log($admin, 'restock.admin_approved', $locked, 'Pengajuan restock disetujui Admin.');
            return $locked;
        });
    }

    public function rejectByAdmin(RestockRequest $request, User $admin, string $reason): RestockRequest
    {
        abort_unless($admin->hasRole(User::ROLE_ADMIN), 403);
        return DB::transaction(function () use ($request, $admin, $reason) {
            $locked = RestockRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->expectStatus($locked, RestockRequest::SUBMITTED_TO_ADMIN, 'Pengajuan ini bukan antrean persetujuan Admin.');
            $locked->update(['status' => RestockRequest::ADMIN_REJECTED, 'rejection_reason' => $reason]);
            $this->log($admin, 'restock.admin_rejected', $locked, 'Pengajuan ditolak Admin: '.$reason);
            return $locked;
        });
    }

    public function approveByFinance(RestockRequest $request, User $finance, string $proofPath): RestockRequest
    {
        abort_unless($finance->hasRole(User::ROLE_KEUANGAN), 403);
        return DB::transaction(function () use ($request, $finance, $proofPath) {
            $locked = RestockRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->expectStatus($locked, RestockRequest::ADMIN_APPROVED, 'Keuangan hanya boleh memproses pengajuan yang sudah ADMIN_APPROVED.');
            $locked->update([
                'status' => RestockRequest::FINANCE_APPROVED,
                'approved_by_finance' => $finance->id,
                'finance_approved_at' => now(),
                'payment_proof_path' => $proofPath,
                'rejection_reason' => null,
            ]);
            $this->log($finance, 'restock.finance_approved', $locked, 'Dana disetujui dan bukti pembayaran supplier diunggah.');
            return $locked;
        });
    }

    public function rejectByFinance(RestockRequest $request, User $finance, string $reason): RestockRequest
    {
        abort_unless($finance->hasRole(User::ROLE_KEUANGAN), 403);
        return DB::transaction(function () use ($request, $finance, $reason) {
            $locked = RestockRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->expectStatus($locked, RestockRequest::ADMIN_APPROVED, 'Keuangan hanya boleh menolak pengajuan ADMIN_APPROVED.');
            $locked->update(['status' => RestockRequest::FINANCE_REJECTED, 'rejection_reason' => $reason]);
            $this->log($finance, 'restock.finance_rejected', $locked, 'Pencairan dana ditolak Keuangan: '.$reason);
            return $locked;
        });
    }

    public function receive(RestockRequest $request, User $warehouse, array $serialInput): RestockRequest
    {
        abort_unless($warehouse->hasRole(User::ROLE_GUDANG), 403);
        return DB::transaction(function () use ($request, $warehouse, $serialInput) {
            $locked = RestockRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->expectStatus($locked, RestockRequest::FINANCE_APPROVED, 'Gudang hanya dapat menerima barang setelah FINANCE_APPROVED.');
            $locked->load('items.product');

            // Periksa seluruh IMEI lebih dahulu agar duplikasi lintas item tidak menjadi SQL error.
            $serialsByItem = $locked->items->mapWithKeys(
                fn (RestockRequestItem $item) => [$item->id => $this->parseSerials($serialInput[$item->id] ?? '')]
            );
            $allSerials = $serialsByItem->flatten()->values();
            if ($allSerials->count() !== $allSerials->unique()->count()) {
                throw ValidationException::withMessages(['serial_numbers' => 'Satu nomor seri tidak boleh dipakai untuk dua unit atau dua produk dalam penerimaan yang sama.']);
            }
            if ($allSerials->isNotEmpty() && ProductSerial::query()->whereIn('serial_number', $allSerials)->exists()) {
                throw ValidationException::withMessages(['serial_numbers' => 'Satu atau lebih nomor seri sudah pernah tercatat pada inventaris.']);
            }

            foreach ($locked->items as $item) {
                $product = Product::query()->whereKey($item->product_id)->lockForUpdate()->firstOrFail();
                $serials = $serialsByItem->get($item->id, []);
                if ($product->tracks_serial && count($serials) !== (int) $item->quantity) {
                    throw ValidationException::withMessages([
                        'serial_numbers' => "Masukkan tepat {$item->quantity} nomor seri untuk {$product->name}.",
                    ]);
                }
                if (! $product->tracks_serial && $serials !== []) {
                    throw ValidationException::withMessages(['serial_numbers' => "Produk {$product->name} tidak memakai nomor seri."]);
                }

                foreach ($serials as $serial) {
                    ProductSerial::create([
                        'product_id' => $product->id,
                        'restock_request_item_id' => $item->id,
                        'serial_number' => $serial,
                        'status' => ProductSerial::AVAILABLE,
                    ]);
                }

                $this->stock->move(
                    $product->id, (int) $item->quantity, StockMovement::TYPE_PURCHASE,
                    $warehouse, $locked, $locked->reference_no,
                    'Penerimaan barang dari pengajuan '.$locked->reference_no
                );
                $product->refresh();
                $product->purchase_price = $item->unit_price;
                $product->save();
            }

            $locked->update([
                'status' => RestockRequest::RECEIVED,
                'received_by' => $warehouse->id,
                'received_at' => now(),
            ]);
            $this->log($warehouse, 'restock.received', $locked, 'Barang diterima dan stok diperbarui.');
            return $locked->fresh(['items.product', 'supplier']);
        }, 3);
    }

    private function expectStatus(RestockRequest $request, string $expected, string $message): void
    {
        if ($request->status !== $expected) {
            throw ValidationException::withMessages(['status' => $message.' Status saat ini: '.$request->status]);
        }
    }

    private function parseSerials(?string $value): array
    {
        if (blank($value)) return [];
        return array_values(array_unique(array_filter(array_map('trim', preg_split('/[,\\r\\n]+/', $value) ?: []))));
    }

    private function log(User $user, string $event, RestockRequest $request, string $description): void
    {
        ActivityLog::create([
            'user_id' => $user->id, 'event' => $event, 'subject_type' => RestockRequest::class,
            'subject_id' => $request->id, 'description' => $description,
        ]);
    }
}