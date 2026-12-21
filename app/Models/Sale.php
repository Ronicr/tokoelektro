<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    public const STATUS_PENDING_PAYMENT = 'PENDING_PAYMENT';
    public const STATUS_PAID = 'PAID';
    public const STATUS_PACKING = 'PACKING';
    public const STATUS_SHIPPED = 'SHIPPED';
    public const STATUS_COMPLETED = 'COMPLETED';
    public const STATUS_CANCELLED = 'CANCELLED';

    public const STATUSES = [
        self::STATUS_PENDING_PAYMENT => 'Menunggu Pembayaran',
        self::STATUS_PAID => 'Lunas',
        self::STATUS_PACKING => 'Dikemas',
        self::STATUS_SHIPPED => 'Dikirim',
        self::STATUS_COMPLETED => 'Selesai',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    public const PAYMENT_METHODS = [
        'tunai' => 'Tunai',
        'transfer' => 'Transfer Bank',
        'qris' => 'QRIS',
        'debit' => 'Kartu Debit',
    ];

    protected $fillable = [
        'invoice_no', 'user_id', 'customer_id', 'sale_date',
        'subtotal', 'discount', 'total', 'paid_amount', 'change_amount',
        'payment_method', 'status', 'channel', 'cash_tendered_amount', 'notes',
        'cancelled_at', 'cancelled_by', 'cancel_reason', 'payment_proof_path',
        'payment_verified_by', 'payment_verified_at', 'packed_by', 'packed_at',
        'shipped_by', 'shipping_tracking_no', 'shipped_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'sale_date' => 'datetime',
            'cancelled_at' => 'datetime',
            'payment_verified_at' => 'datetime', 'packed_at' => 'datetime',
            'shipped_at' => 'datetime', 'completed_at' => 'datetime',
            'subtotal' => 'integer',
            'discount' => 'integer',
            'total' => 'integer',
            'paid_amount' => 'integer',
            'change_amount' => 'integer',
            'cash_tendered_amount' => 'integer',
        ];
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Alias relasi user untuk kebutuhan rekap laporan. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function paymentVerifier(): BelongsTo { return $this->belongsTo(User::class, 'payment_verified_by'); }
    public function packer(): BelongsTo { return $this->belongsTo(User::class, 'packed_by'); }
    public function shipper(): BelongsTo { return $this->belongsTo(User::class, 'shipped_by'); }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    /**
     * Penjualan sudah tervalidasi penerimaannya oleh Keuangan.
     * Nilai ini dipakai untuk omzet dan arus kas masuk (PAID sampai COMPLETED).
     */
    public function scopeRecognizedRevenue(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::STATUS_PAID,
            self::STATUS_PACKING,
            self::STATUS_SHIPPED,
            self::STATUS_COMPLETED,
        ])->whereNotNull('payment_verified_at');
    }

    public function scopeBetweenDates(Builder $query, CarbonInterface $from, CarbonInterface $to): Builder
    {
        return $query->where('sale_date', '>=', $from->copy()->startOfDay())
            ->where('sale_date', '<=', $to->copy()->endOfDay());
    }

    protected function isCancelled(): Attribute
    {
        return Attribute::get(fn () => $this->status === self::STATUS_CANCELLED);
    }

    protected function paymentLabel(): Attribute
    {
        return Attribute::get(fn () => self::PAYMENT_METHODS[$this->payment_method] ?? ucfirst((string) $this->payment_method));
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn () => self::STATUSES[$this->status] ?? $this->status);
    }

    protected function statusBadgeClass(): Attribute
    {
        return Attribute::get(fn () => match ($this->status) {
            self::STATUS_CANCELLED => 'text-bg-danger',
            self::STATUS_COMPLETED => 'text-bg-success',
            self::STATUS_PAID, self::STATUS_SHIPPED => 'text-bg-primary',
            default => 'text-bg-warning',
        });
    }

    protected function profit(): Attribute
    {
        return Attribute::get(fn () => $this->items->sum(fn (SaleItem $item) => $item->profit) - $this->discount);
    }
}
