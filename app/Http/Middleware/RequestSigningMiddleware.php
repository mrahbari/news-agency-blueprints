<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Request Signing Middleware
 * Validates HMAC-SHA256 signed requests to prevent tampering and replay attacks
 */
class RequestSigningMiddleware
{
    /**
     * The URIs that should be excluded from request signing validation
     *
     * @var array<int, string>
     */
    protected array $except = [
        'api/health',
        'api/status',
        'api/login',
        'api/register',
    ];

    /**
     * Handle an incoming request
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Skip validation for excluded routes
        if ($this->inExceptArray($request)) {
            return $next($request);
        }

        // Get signature headers
        $signature = $request->header('X-Signature');
        $timestamp = $request->header('X-Timestamp');
        $nonce = $request->header('X-Nonce');
        $apiKey = $request->header('X-API-Key');

        // Check if required headers are present
        if (!$signature || !$timestamp || !$apiKey) {
            return $this->missingSignatureResponse();
        }

        // Validate timestamp (prevent replay attacks - 5 minute window)
        if (!$this->isValidTimestamp($timestamp)) {
            Log::warning('Request signature validation failed: Invalid timestamp', [
                'ip' => $request->ip(),
                'timestamp' => $timestamp,
                'path' => $request->path(),
            ]);

            return response()->json([
                'error' => 'Invalid timestamp',
                'message' => 'Request timestamp is outside the valid window (5 minutes)',
            ], 401);
        }

        // Validate nonce (prevent replay attacks)
        if (!$this->isValidNonce($nonce, $apiKey)) {
            Log::warning('Request signature validation failed: Invalid or reused nonce', [
                'ip' => $request->ip(),
                'nonce' => $nonce,
                'path' => $request->path(),
            ]);

            return response()->json([
                'error' => 'Invalid nonce',
                'message' => 'Request nonce is invalid or has been used before',
            ], 401);
        }

        // Validate signature
        if (!$this->isValidSignature($request, $signature, $apiKey)) {
            Log::warning('Request signature validation failed: Invalid signature', [
                'ip' => $request->ip(),
                'path' => $request->path(),
            ]);

            return response()->json([
                'error' => 'Invalid signature',
                'message' => 'Request signature verification failed',
            ], 401);
        }

        // Mark request as authenticated via signature
        $request->attributes->set('signature_verified', true);

        return $next($request);
    }

    /**
     * Determine if the request has a valid signature
     *
     * @param \Illuminate\Http\Request $request
     * @param string $signature
     * @param string $apiKey
     * @return bool
     */
    protected function isValidSignature(Request $request, string $signature, string $apiKey): bool
    {
        // Get the API secret from database or config
        $apiSecret = $this->getApiSecret($apiKey);

        if (!$apiSecret) {
            return false;
        }

        // Build the signature base string
        $signatureBase = $this->buildSignatureBase($request);

        // Generate expected signature
        $expectedSignature = hash_hmac('sha256', $signatureBase, $apiSecret);

        // Constant-time comparison to prevent timing attacks
        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Build the signature base string
     *
     * @param \Illuminate\Http\Request $request
     * @return string
     */
    protected function buildSignatureBase(Request $request): string
    {
        $method = strtoupper($request->method());
        $path = $request->decodedPath();
        $timestamp = $request->header('X-Timestamp');
        $nonce = $request->header('X-Nonce');
        $body = $request->getContent();

        // Sort query parameters
        $queryParams = $request->query();
        ksort($queryParams);
        $queryString = http_build_query($queryParams);

        // Build canonical string
        return implode("\n", [
            $method,
            $path,
            $queryString,
            $timestamp,
            $nonce,
            $body ?: '',
        ]);
    }

    /**
     * Validate timestamp is within acceptable window
     *
     * @param string $timestamp
     * @return bool
     */
    protected function isValidTimestamp(string $timestamp): bool
    {
        try {
            $requestTime = (int) $timestamp;
            $currentTime = time();
            $window = 300; // 5 minutes

            return abs($currentTime - $requestTime) <= $window;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Validate nonce hasn't been used before
     *
     * @param string|null $nonce
     * @param string $apiKey
     * @return bool
     */
    protected function isValidNonce(?string $nonce, string $apiKey): bool
    {
        if (!$nonce) {
            return false;
        }

        $cacheKey = "nonce_{$apiKey}_{$nonce}";

        // Check if nonce already exists (replay attack)
        if (Cache::has($cacheKey)) {
            return false;
        }

        // Store nonce for 10 minutes (2x the timestamp window)
        Cache::set($cacheKey, true, 600);

        return true;
    }

    /**
     * Get API secret for the given API key
     *
     * @param string $apiKey
     * @return string|null
     */
    protected function getApiSecret(string $apiKey): ?string
    {
        // In production, this would look up the API key in the database
        // For now, check environment variable or return null
        $storedKey = config('services.api.keys.' . $apiKey);

        if ($storedKey) {
            return $storedKey;
        }

        // Fallback: Check if API key matches a stored pattern
        // This is a simplified example - implement proper API key management
        if (str_starts_with($apiKey, 'pk_')) {
            return config('services.api.default_secret');
        }

        return null;
    }

    /**
     * Determine if the request URI is in the except array
     *
     * @param \Illuminate\Http\Request $request
     * @return bool
     */
    protected function inExceptArray(Request $request): bool
    {
        foreach ($this->except as $except) {
            if ($except !== '/') {
                $except = trim($except, '/');
            }

            if ($request->fullUrlIs($except) || $request->is($except)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get response for missing signature
     *
     * @return \Illuminate\Http\JsonResponse
     */
    protected function missingSignatureResponse(): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'error' => 'Missing signature',
            'message' => 'Request signature headers are required',
            'required_headers' => ['X-Signature', 'X-Timestamp', 'X-Nonce', 'X-API-Key'],
        ], 401);
    }
}
