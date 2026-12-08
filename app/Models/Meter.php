<?php

namespace App\Models;

use App\Enums\MeterScope;
use App\Enums\MeterType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Meter extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'meter_no',
        'scope',
        'location',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => MeterType::class,
            'scope' => MeterScope::class,
            'is_active' => 'boolean',
        ];
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(MeterAssignment::class)->orderByDesc('start_date');
    }

    public function activeAssignment(): HasOne
    {
        return $this->hasOne(MeterAssignment::class)->whereNull('end_date')->latestOfMany('start_date');
    }

    public function readings(): HasMany
    {
        return $this->hasMany(MeterReading::class)->orderByDesc('reading_date')->orderByDesc('id');
    }

    public function utilityBills(): HasMany
    {
        return $this->hasMany(UtilityBill::class)->orderByDesc('billing_month');
    }
}
