<?php

namespace App\Models;

use App\Enums\UtilitySplitMethod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UtilityBill extends Model
{
    use HasFactory;

    protected $fillable = [
        'meter_id',
        'bill_no',
        'billing_month',
        'amount',
        'due_date',
        'status',
        'split_method',
        'allocated_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_date' => 'date',
            'split_method' => UtilitySplitMethod::class,
            'allocated_at' => 'datetime',
        ];
    }

    public function meter(): BelongsTo
    {
        return $this->belongsTo(Meter::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(BillAllocation::class);
    }
}
