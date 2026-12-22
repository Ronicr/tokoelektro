<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestockRequest extends Model
{
    public const SUBMITTED_TO_ADMIN = 'SUBMITTED_TO_ADMIN';
    public const ADMIN_APPROVED = 'ADMIN_APPROVED';
    public const ADMIN_REJECTED = 'ADMIN_REJECTED';
    public const FINANCE_APPROVED = 'FINANCE_APPROVED';
    public const FINANCE_REJECTED = 'FINANCE_REJECTED';
    public const RECEIVED = 'RECEIVED';

    public const STATUSES = [
        self::SUBMITTED_TO_ADMIN, self::ADMIN_APPROVED, self::ADMIN_REJECTED,
        self::FINANCE_APPROVED, self::FINANCE_REJECTED, self::RECEIVED,
    ];

    protected $fillable = [
        'reference_no', 'supplier_id', 'requested_by', 'status', 'submitted_at',
        'approved_by_admin', 'admin_approved_at', 'approved_by_finance',
        'finance_approved_at', 'payment_proof_path', 'received_by', 'received_at',
        'rejection_reason', 'notes', 'total',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'admin_approved_at' => 'datetime',
            'finance_approved_at' => 'datetime',
            'received_at' => 'datetime',
            'total' => 'integer',
        ];
    }

    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'requested_by'); }
    public function adminApprover(): BelongsTo { return $this->belongsTo(User::class, 'approved_by_admin'); }
    public function financeApprover(): BelongsTo { return $this->belongsTo(User::class, 'approved_by_finance'); }
    public function receiver(): BelongsTo { return $this->belongsTo(User::class, 'received_by'); }
    public function items(): HasMany { return $this->hasMany(RestockRequestItem::class); }
}