<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'supplier_id', 'sku', 'name', 'brand', 'description',
        'purchase_price', 'selling_price', 'stock', 'min_stock', 'unit', 'warranty_months', 'image_path', 'is_active', 'tracks_serial',
    ];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'stock' => 'integer',
            'reserved_stock' => 'integer',
            'tracks_serial' => 'boolean',
            'min_stock' => 'integer',
            'warranty_months' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function purchaseItems(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function serials(): HasMany
    {
        return $this->hasMany(ProductSerial::class);
    }

    protected function availableStock(): Attribute
    {
        return Attribute::get(fn () => max(0, (int) $this->stock - (int) $this->reserved_stock));
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when(filled($term), function (Builder $q) use ($term) {
            $like = '%'.$term.'%';
            $q->where(function (Builder $nested) use ($like) {
                $nested->where('name', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhere('brand', 'like', $like);
            });
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('approval_status', 'ACTIVE');
    }

    public function scopeNeedsRestock(Builder $query): Builder
    {
        return $query->whereColumn('stock', '<=', 'min_stock');
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock');
    }

    public function scopeOutOfStock(Builder $query): Builder
    {
        return $query->where('stock', '<=', 0);
    }

    public function scopeSafeStock(Builder $query): Builder
    {
        return $query->whereColumn('stock', '>', 'min_stock');
    }

    protected function stockStatus(): Attribute
    {
        return Attribute::get(function () {
            if ((int) $this->stock <= 0) return 'habis';
            return (int) $this->stock <= (int) $this->min_stock ? 'menipis' : 'aman';
        });
    }

    protected function stockBadgeClass(): Attribute
    {
        return Attribute::get(fn () => match ($this->stock_status) {
            'habis' => 'text-bg-danger',
            'menipis' => 'text-bg-warning',
            default => 'text-bg-success',
        });
    }
}
