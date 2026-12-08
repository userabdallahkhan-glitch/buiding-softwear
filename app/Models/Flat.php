<?php

namespace App\Models;

use App\Enums\BillTo;
use App\Enums\OccupancyStatus;
use App\Enums\TenantStatus;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

class Flat extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('dashboard.flat_stats'));
        static::deleted(fn () => Cache::forget('dashboard.flat_stats'));
    }

    protected $fillable = [
        'block_id',
        'floor',
        'flat_no',
        'area_sqft',
        'bhk',
        'occupancy_status',
        'bill_to',
    ];

    protected function casts(): array
    {
        return [
            'occupancy_status' => OccupancyStatus::class,
            'bill_to' => BillTo::class,
            'floor' => 'integer',
            'area_sqft' => 'integer',
        ];
    }

    public function block(): BelongsTo
    {
        return $this->belongsTo(Block::class);
    }

    public function owners(): HasMany
    {
        return $this->hasMany(Owner::class)->orderByDesc('ownership_start');
    }

    public function currentOwner(): HasOne
    {
        return $this->hasOne(Owner::class)->whereNull('ownership_end')->latestOfMany('ownership_start');
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class)->orderByDesc('lease_start');
    }

    public function activeTenant(): HasOne
    {
        return $this->hasOne(Tenant::class)->where('status', TenantStatus::Active->value)->latestOfMany('lease_start');
    }

    public function householdMembers(): HasMany
    {
        return $this->hasMany(HouseholdMember::class)->orderBy('name');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->orderByDesc('billing_month');
    }
}
