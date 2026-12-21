<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductApprovalService
{
    public function approve(Product $product, User $admin): Product
    {
        abort_unless($admin->hasRole(User::ROLE_ADMIN), 403);
        return DB::transaction(function () use ($product, $admin) {
            $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $this->expectPending($locked);
            $locked->forceFill([
                'approval_status' => 'ACTIVE', 'is_active' => true,
                'approved_by' => $admin->id, 'approved_at' => now(), 'rejection_reason' => null,
            ])->save();
            $this->log($admin, $locked, 'product.approved', 'Produk disetujui dan ditampilkan di katalog.');
            return $locked;
        });
    }

    public function reject(Product $product, User $admin, string $reason): Product
    {
        abort_unless($admin->hasRole(User::ROLE_ADMIN), 403);
        return DB::transaction(function () use ($product, $admin, $reason) {
            $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $this->expectPending($locked);
            $locked->forceFill([
                'approval_status' => 'REJECTED', 'is_active' => false,
                'approved_by' => $admin->id, 'approved_at' => now(), 'rejection_reason' => $reason,
            ])->save();
            $this->log($admin, $locked, 'product.rejected', 'Produk ditolak: '.$reason);
            return $locked;
        });
    }

    private function expectPending(Product $product): void
    {
        if ($product->approval_status !== 'PENDING_ADMIN') {
            throw ValidationException::withMessages(['approval' => 'Hanya produk PENDING_ADMIN yang dapat diputuskan.']);
        }
    }

    private function log(User $admin, Product $product, string $event, string $description): void
    {
        ActivityLog::create([
            'user_id' => $admin->id, 'event' => $event, 'subject_type' => Product::class,
            'subject_id' => $product->id, 'description' => $description,
        ]);
    }
}