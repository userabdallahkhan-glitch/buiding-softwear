<?php

namespace App\Models;

use App\Enums\ChargeCalcType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChargeType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'calc_type',
        'amount',
        'bhk_rates',
        'is_recurring',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'calc_type' => ChargeCalcType::class,
            'amount' => 'decimal:2',
            'bhk_rates' => 'array',
            'is_recurring' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Resolve the charge amount for a given flat based on calc_type (by_bhk or fixed).
     */
    public function resolveAmountForFlat(Flat $flat): string
    {
        if ($this->calc_type === ChargeCalcType::ByBhk) {
            $rates = $this->bhk_rates ?? [];
            $rate = $rates[$flat->bhk] ?? $this->amount ?? 0;

            return number_format((float) $rate, 2, '.', '');
        }

        return number_format((float) $this->amount, 2, '.', '');
    }
}
