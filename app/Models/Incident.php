<?php

namespace App\Models;

use App\Enums\EmergencyType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Incident extends Model
{
    use HasFactory;

    protected $fillable = [
        'work_request_id',
        'reported_by',
        'type',
        'location',
        'description',
        'occurred_at',
        'acknowledged_at',
        'acknowledged_by',
        'action_taken',
        'resolved_at',
        'escalated_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => EmergencyType::class,
            'occurred_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'resolved_at' => 'datetime',
            'escalated_at' => 'datetime',
        ];
    }

    public function workRequest(): BelongsTo
    {
        return $this->belongsTo(WorkRequest::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function acknowledger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }
}
