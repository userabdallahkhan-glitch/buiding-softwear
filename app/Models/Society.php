<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Society extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'name',
        'reg_no',
        'address',
        'phone',
        'email',
        'logo_path',
        'upi_id',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
        ];
    }

    /**
     * Retrieve the singleton society configuration record.
     */
    public static function current(): ?self
    {
        return static::query()->first();
    }
}
