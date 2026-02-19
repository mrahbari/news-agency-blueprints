<?php

namespace App\Http\Controllers\Api;

use App\Base\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

/**
 * Health Check Controller
 * Provides health check endpoints for monitoring and load balancers
 */
class HealthCheckController extends Controller
{
    /**
     * Basic health check endpoint
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function health(): JsonResponse
    {
        return response()->json([
            'status' => 'healthy',
            'service' => config('app.name', 'News Agency System'),
            'version' => config('app.version', '1.0.0'),
            'environment' => config('app.env', 'production'),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Detailed health check with service dependencies
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function status(): JsonResponse
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'cache' => $this->checkCache(),
            'redis' => $this->checkRedis(),
            'storage' => $this->checkStorage(),
            'queue' => $this->checkQueue(),
        ];

        $overallStatus = $this->getOverallStatus($checks);

        return response()->json([
            'status' => $overallStatus,
            'service' => config('app.name', 'News Agency System'),
            'version' => config('app.version', '1.0.0'),
            'environment' => config('app.env', 'production'),
            'timestamp' => now()->toIso8601String(),
            'checks' => $checks,
        ], $overallStatus === 'healthy' ? 200 : 503);
    }

    /**
     * Database connection check
     *
     * @return array
     */
    protected function checkDatabase(): array
    {
        try {
            $start = microtime(true);
            DB::connection()->getPdo();
            $responseTime = round((microtime(true) - $start) * 1000, 2);

            // Run a simple query to verify connection
            DB::select('SELECT 1');

            return [
                'status' => 'healthy',
                'connection' => config('database.default'),
                'response_time_ms' => $responseTime,
                'host' => config('database.connections.' . config('database.default') . '.host'),
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Cache connection check
     *
     * @return array
     */
    protected function checkCache(): array
    {
        try {
            $start = microtime(true);
            $key = 'health_check_' . uniqid();

            Cache::put($key, true, 10);
            $value = Cache::get($key);
            Cache::forget($key);

            $responseTime = round((microtime(true) - $start) * 1000, 2);

            return [
                'status' => $value ? 'healthy' : 'unhealthy',
                'driver' => config('cache.default'),
                'response_time_ms' => $responseTime,
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Redis connection check
     *
     * @return array
     */
    protected function checkRedis(): array
    {
        try {
            if (!extension_loaded('redis')) {
                return [
                    'status' => 'not_installed',
                    'message' => 'Redis extension not loaded',
                ];
            }

            $start = microtime(true);
            Redis::ping();
            $responseTime = round((microtime(true) - $start) * 1000, 2);

            return [
                'status' => 'healthy',
                'response_time_ms' => $responseTime,
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Storage check
     *
     * @return array
     */
    protected function checkStorage(): array
    {
        try {
            $disk = config('filesystems.default', 'local');
            $start = microtime(true);

            $filename = 'health_check_' . uniqid() . '.tmp';
            Storage::disk($disk)->put($filename, 'health check');
            Storage::disk($disk)->delete($filename);

            $responseTime = round((microtime(true) - $start) * 1000, 2);

            return [
                'status' => 'healthy',
                'disk' => $disk,
                'response_time_ms' => $responseTime,
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Queue check
     *
     * @return array
     */
    protected function checkQueue(): array
    {
        try {
            $driver = config('queue.default');

            return [
                'status' => 'healthy',
                'driver' => $driver,
                'connection' => config('queue.connections.' . $driver . '.connection'),
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get overall status from checks
     *
     * @param array $checks
     * @return string
     */
    protected function getOverallStatus(array $checks): string
    {
        foreach ($checks as $check) {
            if ($check['status'] === 'unhealthy') {
                return 'unhealthy';
            }
        }

        return 'healthy';
    }

    /**
     * Readiness probe for Kubernetes
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function ready(): JsonResponse
    {
        $database = $this->checkDatabase();
        $cache = $this->checkCache();

        $isReady = $database['status'] === 'healthy' &&
                   $cache['status'] === 'healthy';

        return response()->json([
            'status' => $isReady ? 'ready' : 'not_ready',
            'timestamp' => now()->toIso8601String(),
        ], $isReady ? 200 : 503);
    }

    /**
     * Liveness probe for Kubernetes
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function live(): JsonResponse
    {
        return response()->json([
            'status' => 'alive',
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
