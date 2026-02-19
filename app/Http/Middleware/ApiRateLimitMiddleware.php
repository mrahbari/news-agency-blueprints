<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Str;

/**
 * API Rate Limiting Middleware
 * Implements rate limiting for API endpoints
 */
class ApiRateLimitMiddleware
{
    /**
     * Handle an incoming request for rate limiting
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure $next
     * @param string|null $guard
     * @return mixed
     */
    public function handle(Request $request, Closure $next, $guard = null)
    {
        // Skip rate limiting for certain routes
        if ($this->shouldPassThrough($request)) {
            return $next($request);
        }
        
        // Get the rate limiter key based on the request
        $key = $this->getRateLimiterKey($request);
        
        // Define rate limits based on user role or API key
        $limit = $this->getRateLimitForRequest($request);
        
        // Attempt to consume a rate limit slot
        if (RateLimiter::tooManyAttempts($key, $limit->maxAttempts)) {
            return $this->buildResponse($key, $limit);
        }
        
        RateLimiter::hit($key, $limit->decayMinutes * 60);
        
        $response = $next($request);
        
        // Add rate limit headers to response
        $response->headers->add([
            'X-RateLimit-Limit' => $limit->maxAttempts,
            'X-RateLimit-Remaining' => max(0, RateLimiter::availableIn($key)),
            'X-RateLimit-Reset' => now()->addSeconds(RateLimiter::availableIn($key))->timestamp,
        ]);
        
        return $response;
    }
    
    /**
     * Determine if the request should pass through without rate limiting
     *
     * @param \Illuminate\Http\Request $request
     * @return bool
     */
    protected function shouldPassThrough(Request $request): bool
    {
        $patterns = [
            'api/health',
            'api/status',
            'api/login',
            'api/register',
        ];
        
        foreach ($patterns as $pattern) {
            if ($request->is($pattern)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Get the rate limiter key for the request
     *
     * @param \Illuminate\Http\Request $request
     * @return string
     */
    protected function getRateLimiterKey(Request $request): string
    {
        // Use API key if present, otherwise use IP address
        $apiKey = $request->header('X-API-Key');
        
        if ($apiKey) {
            return 'api_key_' . sha1($apiKey);
        }
        
        // Use tenant and IP combination for tenant-specific rate limiting
        $tenantId = tenant() ? tenant()->id : 'public';
        $ipAddress = $request->ip();
        
        return "tenant_{$tenantId}_ip_" . sha1($ipAddress);
    }
    
    /**
     * Get the rate limit for the request based on user role or API key
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Cache\RateLimiting\Limit
     */
    protected function getRateLimitForRequest(Request $request): Limit
    {
        // Check if request has an authenticated user
        if ($request->user()) {
            $user = $request->user();
            
            // Different rate limits based on user role
            switch ($user->role) {
                case 'admin':
                    return Limit::perMinute(1000);
                case 'editor':
                    return Limit::perMinute(500);
                case 'author':
                    return Limit::perMinute(200);
                case 'subscriber':
                default:
                    return Limit::perMinute(100);
            }
        }
        
        // Check for API key
        $apiKey = $request->header('X-API-Key');
        if ($apiKey) {
            // Look up API key in database to determine rate limit
            // This would typically be implemented with an API key model
            // For now, returning a default limit
            return Limit::perMinute(500);
        }
        
        // Default rate limit for unauthenticated requests
        return Limit::perMinute(60);
    }
    
    /**
     * Build the response when rate limit is exceeded
     *
     * @param string $key
     * @param \Illuminate\Cache\RateLimiting\Limit $limit
     * @return \Illuminate\Http\JsonResponse
     */
    protected function buildResponse(string $key, Limit $limit)
    {
        return response()->json([
            'error' => 'Too Many Requests',
            'message' => 'You have exceeded the rate limit. Please try again later.',
            'retry_after' => RateLimiter::availableIn($key),
        ], 429);
    }
}