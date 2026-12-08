<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillAllocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'utility_bill_id',
        'flat_id',
        'units_used',
        'amount',
        'invoice_id',
    ];

    protected function casts(): array
    {
        return [
            'units_used' => 'decimal:2',
            'amount' => 'decimal:2',
        ];
    }

    public function utilityBill(): BelongsTo
    {
        return $this->belongsTo(UtilityBill::class);
    }

    public function flat(): BelongsTo
    {
        return $this->belongsTo(Flat::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
