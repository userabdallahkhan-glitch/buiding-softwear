<?php

namespace App\Models;

use App\Enums\WaterSource;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaterLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'source',
        'tank_name',
        'tank_level',
        'pump_on',
        'pump_off',
        'operator_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'source' => WaterSource::class,
            'tank_level' => 'integer',
            'pump_on' => 'datetime',
            'pump_off' => 'datetime',
        ];
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }
}
