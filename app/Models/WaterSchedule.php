<?php

namespace App\Models;

use App\Enums\WaterSource;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WaterSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'source',
        'slot_name',
        'start_time',
        'end_time',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'source' => WaterSource::class,
            'is_active' => 'boolean',
        ];
    }
}
