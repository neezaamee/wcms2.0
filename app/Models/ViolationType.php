<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ViolationType extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'title',
        'vehicle_type',
        'fine_amount',
        'is_active',
    ];

    protected $casts = [
        'fine_amount' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
