<?php

namespace App\Models;

use App\Enums\RentalListingStatus;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RentalListing extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'flat_id',
        'listed_by',
        'rent_amount',
        'security_deposit',
        'available_from',
        'description',
        'photos',
        'status',
        'is_approved',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'rent_amount' => 'decimal:2',
            'security_deposit' => 'decimal:2',
            'available_from' => 'date',
            'photos' => 'array',
            'status' => RentalListingStatus::class,
            'is_approved' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    public function flat(): BelongsTo
    {
        return $this->belongsTo(Flat::class);
    }

    public function lister(): BelongsTo
    {
        return $this->belongsTo(User::class, 'listed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(RentalEnquiry::class, 'listing_id')->orderByDesc('created_at');
    }
}
