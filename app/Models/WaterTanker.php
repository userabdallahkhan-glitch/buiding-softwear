<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaterTanker extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_id',
        'quantity_litres',
        'cost',
        'ordered_on',
        'transaction_id',
        'recorded_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity_litres' => 'integer',
            'cost' => 'decimal:2',
            'ordered_on' => 'date',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
