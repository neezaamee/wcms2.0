<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class FeeSchedule extends Model
{
    protected $fillable = [
        'head_type',
        'label',
        'amount',
        'effective_from',
        'is_active',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'effective_from' => 'date',
        'is_active' => 'boolean',
    ];

    /**
     * Resolve the currently active fee for a 1Bill head type, falling back to config/fees.php.
     */
    public static function getActiveAmount(string $headType, ?float $default = null): float
    {
        $fallback = $default ?? (float) config('fees.' . strtolower($headType), 200);

        if (! Schema::hasTable('fee_schedules')) {
            return $fallback;
        }

        $cached = Cache::remember("fee_schedule_{$headType}", 300, function () use ($headType) {
            return static::where('head_type', $headType)
                ->where('is_active', true)
                ->whereDate('effective_from', '<=', today())
                ->orderByDesc('effective_from')
                ->orderByDesc('id')
                ->value('amount');
        });

        return $cached !== null ? (float) $cached : $fallback;
    }

    public static function clearFeeCache(string $headType): void
    {
        Cache::forget("fee_schedule_{$headType}");
    }
}
