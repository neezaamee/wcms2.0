<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait HasJurisdiction
{
    /**
     * Per-request memoized jurisdiction context keyed by user ID.
     *
     * @var array<int, array{has_posting: bool, city_id: int|null, province_id: int|null}>
     */
    protected static array $jurisdictionCache = [];

    /**
     * Memoized Schema::hasColumn checks keyed by "table.column".
     *
     * @var array<string, bool>
     */
    protected static array $columnExistsCache = [];

    /**
     * Clear memoized jurisdiction cache (useful after posting updates or in tests).
     */
    public static function clearJurisdictionCache(?int $userId = null): void
    {
        if ($userId !== null) {
            unset(static::$jurisdictionCache[$userId]);
            return;
        }

        static::$jurisdictionCache = [];
        static::$columnExistsCache = [];
    }

    protected static function cachedHasColumn(string $table, string $column): bool
    {
        $key = "{$table}.{$column}";
        if (! array_key_exists($key, static::$columnExistsCache)) {
            static::$columnExistsCache[$key] = Schema::hasColumn($table, $column);
        }

        return static::$columnExistsCache[$key];
    }

    /**
     * Resolve and memoize a user's city/province jurisdiction for the current request.
     *
     * @return array{has_posting: bool, city_id: int|null, province_id: int|null}
     */
    protected static function resolveJurisdictionForUser(int $userId): array
    {
        if (isset(static::$jurisdictionCache[$userId])) {
            return static::$jurisdictionCache[$userId];
        }

        $staffId = DB::table('staff')->where('user_id', $userId)->value('id');
        if (! $staffId) {
            return static::$jurisdictionCache[$userId] = [
                'has_posting' => false,
                'city_id' => null,
                'province_id' => null,
            ];
        }

        $activePosting = DB::table('staff_postings')
            ->where('staff_id', $staffId)
            ->where('status', 'active')
            ->first(['city_id', 'province_id', 'circle_id', 'sector_id', 'medical_center_id', 'dumping_point_id']);

        if (! $activePosting) {
            return static::$jurisdictionCache[$userId] = [
                'has_posting' => false,
                'city_id' => null,
                'province_id' => null,
            ];
        }

        $curatorCityId = $activePosting->city_id ? (int) $activePosting->city_id : null;
        $curatorProvinceId = $activePosting->province_id ? (int) $activePosting->province_id : null;

        if (! $curatorCityId) {
            if ($activePosting->circle_id) {
                $curatorCityId = DB::table('circles')->where('id', $activePosting->circle_id)->value('city_id');
            } elseif ($activePosting->sector_id) {
                $circleId = DB::table('sectors')->where('id', $activePosting->sector_id)->value('circle_id');
                $curatorCityId = $circleId ? DB::table('circles')->where('id', $circleId)->value('city_id') : null;
            } elseif ($activePosting->medical_center_id) {
                $circleId = DB::table('medical_centers')->where('id', $activePosting->medical_center_id)->value('circle_id');
                $curatorCityId = $circleId ? DB::table('circles')->where('id', $circleId)->value('city_id') : null;
            } elseif ($activePosting->dumping_point_id) {
                $circleId = DB::table('dumping_points')->where('id', $activePosting->dumping_point_id)->value('circle_id');
                $curatorCityId = $circleId ? DB::table('circles')->where('id', $circleId)->value('city_id') : null;
            }
        }

        if (! $curatorProvinceId && $curatorCityId) {
            $curatorProvinceId = DB::table('cities')->where('id', $curatorCityId)->value('province_id');
        }

        return static::$jurisdictionCache[$userId] = [
            'has_posting' => true,
            'city_id' => $curatorCityId ? (int) $curatorCityId : null,
            'province_id' => $curatorProvinceId ? (int) $curatorProvinceId : null,
        ];
    }

    /**
     * Boot the trait and add the global scope.
     */
    protected static function bootHasJurisdiction()
    {
        static::addGlobalScope('jurisdiction', function (Builder $builder) {
            if (! Auth::check()) {
                return;
            }

            $user = Auth::user();

            // Super Admins, Admins, and Citizens see global jurisdictions
            if ($user->hasRole(['super_admin', 'admin', 'citizen'])) {
                return;
            }

            $context = static::resolveJurisdictionForUser((int) $user->id);

            if (! $context['has_posting']) {
                $builder->whereRaw('1 = 0');
                return;
            }

            $curatorCityId = $context['city_id'];
            $curatorProvinceId = $context['province_id'];
            $model = $builder->getModel();
            $table = $model->getTable();

            // 1. Direct city_id check (e.g., medical_centers, dumping_points)
            if (static::cachedHasColumn($table, 'city_id') && $curatorCityId) {
                $builder->where($table . '.city_id', $curatorCityId);
                return;
            }

            // 2. Direct province_id check (e.g., cities)
            if (static::cachedHasColumn($table, 'province_id') && $curatorProvinceId) {
                $builder->where($table . '.province_id', $curatorProvinceId);
                return;
            }

            // 3. Indirect check via circle relationship
            if (method_exists($model, 'circle') && $curatorCityId) {
                $builder->whereHas('circle', fn($q) => $q->where('city_id', $curatorCityId));
                return;
            }

            // 4. Indirect check via medicalCenter relationship
            if (method_exists($model, 'medicalCenter') && $curatorCityId) {
                $builder->whereHas('medicalCenter.circle', fn($q) => $q->where('city_id', $curatorCityId));
                return;
            }

            // 5. Indirect check via medicalRequest relationship (Payments/Refunds)
            if (method_exists($model, 'medicalRequest') && $curatorCityId) {
                $builder->whereHas('medicalRequest.medicalCenter.circle', fn($q) => $q->where('city_id', $curatorCityId));
                return;
            }

            // 6. Indirect check via activePosting relationship (Staff model)
            if (method_exists($model, 'activePosting') && $curatorCityId) {
                $builder->whereHas('activePosting', function ($q) use ($curatorCityId) {
                    $q->where(function ($sub) use ($curatorCityId) {
                        $sub->where('city_id', $curatorCityId)
                            ->orWhereHas('circle', fn($c) => $c->where('city_id', $curatorCityId))
                            ->orWhereHas('medicalCenter.circle', fn($mc) => $mc->where('city_id', $curatorCityId))
                            ->orWhereHas('dumpingPoint.circle', fn($dp) => $dp->where('city_id', $curatorCityId));
                    });
                });
                return;
            } elseif (method_exists($model, 'activePosting') && $curatorProvinceId) {
                $builder->whereHas('activePosting', function ($q) use ($curatorProvinceId) {
                    $q->where(function ($sub) use ($curatorProvinceId) {
                        $sub->where('province_id', $curatorProvinceId)
                            ->orWhereHas('city', fn($ct) => $ct->where('province_id', $curatorProvinceId))
                            ->orWhereHas('circle.city', fn($c) => $c->where('province_id', $curatorProvinceId))
                            ->orWhereHas('medicalCenter.circle.city', fn($mc) => $mc->where('province_id', $curatorProvinceId))
                            ->orWhereHas('dumpingPoint.circle.city', fn($dp) => $dp->where('province_id', $curatorProvinceId));
                    });
                });
                return;
            }

            // 7. Direct Province model check
            if ($table === 'provinces' && $curatorProvinceId) {
                $builder->where($table . '.id', $curatorProvinceId);
            }
        });
    }

    /**
     * Scope a query to only include specific jurisdiction manually if needed.
     */
    public function scopeWithoutJurisdiction(Builder $builder)
    {
        return $builder->withoutGlobalScope('jurisdiction');
    }
}
