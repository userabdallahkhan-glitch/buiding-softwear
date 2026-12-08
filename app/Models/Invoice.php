<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'invoice_no',
        'flat_id',
        'billed_to_user_id',
        'billing_month',
        'due_date',
        'subtotal',
        'late_fee',
        'total',
        'paid',
        'status',
        'late_fee_applied_at',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'late_fee' => 'decimal:2',
            'total' => 'decimal:2',
            'paid' => 'decimal:2',
            'status' => InvoiceStatus::class,
            'late_fee_applied_at' => 'datetime',
        ];
    }

    public function flat(): BelongsTo
    {
        return $this->belongsTo(Flat::class);
    }

    public function billedToUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'billed_to_user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderByDesc('paid_on')->orderByDesc('id');
    }

    public function balanceDue(): float
    {
        return max(0, round((float) $this->total - (float) $this->paid, 2));
    }
}
