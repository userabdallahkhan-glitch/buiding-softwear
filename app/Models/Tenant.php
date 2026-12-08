<?php

namespace App\Models;

use App\Enums\TenantStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'flat_id',
        'lease_start',
        'lease_end',
        'rent_amount',
        'security_deposit',
        'occupants_count',
        'police_verified',
        'police_verification_path',
        'id_proof_path',
        'status',
        'moved_out_at',
    ];

    protected function casts(): array
    {
        return [
            'lease_start' => 'date',
            'lease_end' => 'date',
            'moved_out_at' => 'date',
            'rent_amount' => 'decimal:2',
            'security_deposit' => 'decimal:2',
            'occupants_count' => 'integer',
            'police_verified' => 'boolean',
            'status' => TenantStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function flat(): BelongsTo
    {
        return $this->belongsTo(Flat::class);
    }
}
