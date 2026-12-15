<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class HealthController extends Controller
{
    /**
     * Structured health check endpoint for uptime monitoring and ops diagnostics.
     * GET /api/v2/health
     */
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => false,
            'cache' => false,
            'storage' => false,
        ];

        try {
            DB::select('SELECT 1');
            $checks['database'] = true;
        } catch (\Throwable $e) {
            $checks['database'] = false;
        }

        try {
            $key = 'wcms_health_ping_' . uniqid();
            Cache::put($key, 'pong', 5);
            $checks['cache'] = Cache::get($key) === 'pong';
            Cache::forget($key);
        } catch (\Throwable $e) {
            $checks['cache'] = false;
        }

        try {
            $checks['storage'] = is_writable(storage_path('app'));
        } catch (\Throwable $e) {
            $checks['storage'] = false;
        }

        $healthy = ! in_array(false, $checks, true);

        return response()->json([
            'status' => $healthy ? 'ok' : 'degraded',
            'app' => 'WCMS 2.0',
            'timezone' => config('app.timezone'),
            'timestamp' => now()->toIso8601String(),
            'checks' => $checks,
        ], $healthy ? 200 : 503);
    }
}
