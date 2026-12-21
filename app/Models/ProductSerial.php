<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductSerial extends Model
{
    public const AVAILABLE = 'AVAILABLE';
    public const RESERVED = 'RESERVED';
    public const SOLD = 'SOLD';
    public const DAMAGED = 'DAMAGED';
    public const LOST = 'LOST';

    protected $fillable = [
        'product_id', 'restock_request_item_id', 'sale_item_id', 'serial_number', 'status',
    ];

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function restockItem(): BelongsTo { return $this->belongsTo(RestockRequestItem::class, 'restock_request_item_id'); }
    public function saleItem(): BelongsTo { return $this->belongsTo(SaleItem::class); }
}