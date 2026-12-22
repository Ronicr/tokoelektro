<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestockRequestItem extends Model
{
    protected $fillable = ['restock_request_id', 'product_id', 'quantity', 'unit_price', 'subtotal'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'unit_price' => 'integer', 'subtotal' => 'integer'];
    }

    public function request(): BelongsTo { return $this->belongsTo(RestockRequest::class, 'restock_request_id'); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function serials(): HasMany { return $this->hasMany(ProductSerial::class); }
}