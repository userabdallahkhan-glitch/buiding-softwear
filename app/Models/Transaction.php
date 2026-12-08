<?php

namespace App\Models;

use App\Enums\TransactionType;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'head_id',
        'vendor_id',
        'payment_id',
        'type',
        'amount',
        'transaction_date',
        'description',
        'reference',
        'attachment_path',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'amount' => 'decimal:2',
            'transaction_date' => 'date',
        ];
    }

    public function head(): BelongsTo
    {
        return $this->belongsTo(IncomeExpenseHead::class, 'head_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
