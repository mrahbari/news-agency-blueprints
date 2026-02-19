<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Suspicious Activity Logging Middleware
 * Monitors and logs suspicious activities for security analysis
 */
class SuspiciousActivityLoggingMiddleware
{
    /**
     * Track requests per IP for rapid request detection
     *
     * @var array
     */
    protected static array $requestTracker = [];

    /**
     * Suspicious user agents to monitor
     *
     * @var array<string>
     */
    protected array $suspiciousUserAgents = [
        'sqlmap',
        'nikto',
        'nmap',
        'masscan',
        'dirbuster',
        'gobuster',
        'wfuzz',
        'hydra',
        'burp',
        'zap',
        'acunetix',
        'nessus',
        'openvas',
        'w3af',
        'arachni',
        'curl',
        'wget',
        'python-requests',
        'go-http-client',
    ];

    /**
     * Suspicious headers to monitor
     *
     * @var array<string>
     */
    protected array $suspiciousHeaders = [
        'X-Forwarded-For',
        'X-Real-IP',
        'Client-IP',
        'True-Client-IP',
        'X-Client-IP',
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
        // Log suspicious activities before processing
        $this->checkRapidRequests($request);
        $this->checkSuspiciousUserAgent($request);
        $this->checkSuspiciousHeaders($request);
        $this->checkNonExistentEndpoints($request);

        return $next($request);
    }

    /**
     * Check for rapid requests from the same IP
     *
     * @param \Illuminate\Http\Request $request
     * @return void
     */
    protected function checkRapidRequests(Request $request): void
    {
        $ip = $request->ip();
        $currentTime = microtime(true);
        $window = 1; // 1 second window
        $threshold = 50; // 50 requests per second

        if (!isset(self::$requestTracker[$ip])) {
            self::$requestTracker[$ip] = [];
        }

        // Clean old entries
        self::$requestTracker[$ip] = array_filter(
            self::$requestTracker[$ip],
            fn($time) => ($currentTime - $time) < $window
        );

        // Add current request
        self::$requestTracker[$ip][] = $currentTime;

        // Check if threshold exceeded
        if (count(self::$requestTracker[$ip]) > $threshold) {
            Log::warning('Rapid requests detected - potential DDoS', [
                'ip' => $ip,
                'requests_per_second' => count(self::$requestTracker[$ip]),
                'path' => $request->path(),
                'user_agent' => $request->userAgent(),
            ]);

            // Optionally, you could block the IP here
            // or trigger rate limiting
        }
    }

    /**
     * Check for suspicious user agents
     *
     * @param \Illuminate\Http\Request $request
     * @return void
     */
    protected function checkSuspiciousUserAgent(Request $request): void
    {
        $userAgent = strtolower($request->userAgent() ?? '');

        foreach ($this->suspiciousUserAgents as $suspiciousAgent) {
            if (str_contains($userAgent, strtolower($suspiciousAgent))) {
                Log::warning('Suspicious user agent detected', [
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'path' => $request->path(),
                    'matched_pattern' => $suspiciousAgent,
                ]);
                break;
            }
        }
    }

    /**
     * Check for suspicious headers (potential IP spoofing)
     *
     * @param \Illuminate\Http\Request $request
     * @return void
     */
    protected function checkSuspiciousHeaders(Request $request): void
    {
        $realIp = $request->ip();
        $forwardedHeaders = [];

        foreach ($this->suspiciousHeaders as $header) {
            if ($request->headers->has($header)) {
                $forwardedHeaders[$header] = $request->headers->get($header);
            }
        }

        // Log if multiple forwarding headers are present (potential spoofing)
        if (count($forwardedHeaders) > 1) {
            Log::notice('Multiple IP forwarding headers detected', [
                'ip' => $realIp,
                'forwarded_headers' => $forwardedHeaders,
                'path' => $request->path(),
            ]);
        }
    }

    /**
     * Check for access to non-existent endpoints
     *
     * @param \Illuminate\Http\Request $request
     * @return void
     */
    protected function checkNonExistentEndpoints(Request $request): void
    {
        // This will be called after the route is determined
        // We'll use a shutdown function to check if route was found
        app()->terminating(function () use ($request) {
            $response = response();

            if ($response->getStatusCode() === 404) {
                Log::notice('Non-existent endpoint accessed', [
                    'ip' => $request->ip(),
                    'path' => $request->path(),
                    'method' => $request->method(),
                    'user_agent' => $request->userAgent(),
                    'referrer' => $request->headers->get('referer'),
                ]);
            }
        });
    }

    /**
     * Log authentication failures (to be called from auth middleware)
     *
     * @param \Illuminate\Http\Request $request
     * @param string $reason
     * @return void
     */
    public static function logAuthFailure(Request $request, string $reason): void
    {
        Log::warning('Authentication failure', [
            'ip' => $request->ip(),
            'path' => $request->path(),
            'reason' => $reason,
            'user_agent' => $request->userAgent(),
            'email' => $request->input('email', '***'),
        ]);
    }

    /**
     * Log authorization failures (to be called from authorization middleware)
     *
     * @param \Illuminate\Http\Request $request
     * @param string $reason
     * @return void
     */
    public static function logAuthorizationFailure(Request $request, string $reason): void
    {
        Log::warning('Authorization failure', [
            'ip' => $request->ip(),
            'path' => $request->path(),
            'reason' => $reason,
            'user_id' => $request->user()?->id,
            'user_agent' => $request->userAgent(),
        ]);
    }

    /**
     * Log server errors (to be called in exception handler)
     *
     * @param \Illuminate\Http\Request $request
     * @param \Throwable $exception
     * @return void
     */
    public static function logServerError(Request $request, \Throwable $exception): void
    {
        Log::error('Server error', [
            'ip' => $request->ip(),
            'path' => $request->path(),
            'method' => $request->method(),
            'exception' => get_class($exception),
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'user_id' => $request->user()?->id,
        ]);
    }
}
