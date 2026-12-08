<?php

namespace App\Models;

use App\Enums\WorkRequestCategory;
use App\Enums\WorkRequestPriority;
use App\Enums\WorkRequestStatus;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkRequest extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'request_no',
        'raised_by',
        'category',
        'location',
        'description',
        'photo_path',
        'priority',
        'status',
        'assigned_to_user_id',
        'assigned_vendor_id',
        'cost_estimate',
        'actual_cost',
        'transaction_id',
        'completed_at',
        'is_emergency',
    ];

    protected function casts(): array
    {
        return [
            'category' => WorkRequestCategory::class,
            'priority' => WorkRequestPriority::class,
            'status' => WorkRequestStatus::class,
            'cost_estimate' => 'decimal:2',
            'actual_cost' => 'decimal:2',
            'completed_at' => 'datetime',
            'is_emergency' => 'boolean',
        ];
    }

    public function raiser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'raised_by');
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function assignedVendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'assigned_vendor_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(WorkRequestComment::class)->orderBy('created_at');
    }
}
