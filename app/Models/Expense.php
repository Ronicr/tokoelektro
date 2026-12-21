<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    public const CATEGORIES = [
        'Listrik dan air',
        'Internet dan telepon',
        'Transportasi',
        'Gaji dan tunjangan',
        'Sewa dan pemeliharaan',
        'Perlengkapan toko',
        'Pemasaran',
        'Lainnya',
    ];

    public const PAYMENT_METHODS = [
        'tunai' => 'Tunai',
        'transfer' => 'Transfer bank',
        'qris' => 'QRIS',
        'debit' => 'Kartu debit',
    ];

    protected $fillable = [
        'description',
        'category',
        'amount',
        'expense_date',
        'payment_method',
        'reference_no',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'amount' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
