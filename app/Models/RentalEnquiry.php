<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalEnquiry extends Model
{
    use HasFactory;

    protected $fillable = [
        'listing_id',
        'submitted_by',
        'name',
        'email',
        'phone',
        'message',
        'status',
        'converted_tenant_id',
    ];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(RentalListing::class, 'listing_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function convertedTenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'converted_tenant_id');
    }
}
