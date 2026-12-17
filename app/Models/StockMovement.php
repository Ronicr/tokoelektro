<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const TYPE_OPENING = 'opening';
    public const TYPE_PURCHASE = 'purchase';
    public const TYPE_SALE = 'sale';
    public const TYPE_SALE_CANCEL = 'sale_cancel';
    public const TYPE_ADJUSTMENT = 'adjustment';

    public const TYPES = [
        self::TYPE_OPENING => 'Saldo Awal',
        self::TYPE_PURCHASE => 'Pembelian',
        self::TYPE_SALE => 'Penjualan',
        self::TYPE_SALE_CANCEL => 'Pembatalan Penjualan',
        self::TYPE_ADJUSTMENT => 'Penyesuaian Stok',
    ];

    protected $fillable = [
        'product_id', 'user_id', 'type', 'quantity', 'stock_before', 'stock_after',
        'reference_type', 'reference_id', 'reference_no', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'stock_before' => 'integer',
            'stock_after' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function typeLabel(): Attribute
    {
        return Attribute::get(fn () => self::TYPES[$this->type] ?? $this->type);
    }

    protected function typeBadgeClass(): Attribute
    {
        return Attribute::get(fn () => match ($this->type) {
            self::TYPE_PURCHASE, self::TYPE_OPENING => 'text-bg-success',
            self::TYPE_SALE => 'text-bg-primary',
            self::TYPE_SALE_CANCEL => 'text-bg-warning',
            default => 'text-bg-secondary',
        });
    }
}
