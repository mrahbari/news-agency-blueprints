<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Security Validation Middleware
 * Validates requests for common security vulnerabilities (XSS, SQL injection, etc.)
 */
class SecurityValidationMiddleware
{
    /**
     * The URIs that should be excluded from security validation
     *
     * @var array<int, string>
     */
    protected array $except = [
        'api/health',
        'api/status',
    ];

    /**
     * SQL injection patterns to detect
     *
     * @var array<string>
     */
    protected array $sqlInjectionPatterns = [
        '/(\bSELECT\b.*\bFROM\b)/i',
        '/(\bINSERT\b.*\bINTO\b)/i',
        '/(\bUPDATE\b.*\bSET\b)/i',
        '/(\bDELETE\b.*\bFROM\b)/i',
        '/(\bDROP\b.*\b(TABLE|DATABASE)\b)/i',
        '/(\bUNION\b.*\bSELECT\b)/i',
        '/(\bOR\b.*=.*)/i',
        '/(\bAND\b.*=.*)/i',
        '/(--)/',
        '/(;)/',
        '/(\bEXEC\b)/i',
        '/(\bEXECUTE\b)/i',
        '/(xp_)/i',
        '/(sp_)/i',
        '/(\'|\")/',
        '/(\bOR\b.*1.*=.*)/i',
    ];

    /**
     * XSS patterns to detect
     *
     * @var array<string>
     */
    protected array $xssPatterns = [
        '/<script.*?>.*?<\/script>/is',
        '/javascript:/i',
        '/on\w+\s*=/i',
        '/<iframe.*?>/is',
        '/<object.*?>/is',
        '/<embed.*?>/is',
        '/<link.*?>/is',
        '/<img.*?onerror/i',
        '/<svg.*?onload/i',
        '/expression\s*\(/i',
        '/url\s*\(/i',
        '/vbscript:/i',
    ];

    /**
     * Path traversal patterns
     *
     * @var array<string>
     */
    protected array $pathTraversalPatterns = [
        '/\.\.\//',
        '/\.\.\\\\/',
        '/%2e%2e%2f/i',
        '/%2e%2e\//i',
        '/\.\.%2f/i',
        '/%252e%252e%252f/i',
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

        // Get all input data
        $input = $request->all();

        // Check for SQL injection
        if ($this->containsSqlInjection($input)) {
            Log::warning('Potential SQL injection detected', [
                'ip' => $request->ip(),
                'path' => $request->path(),
                'user_agent' => $request->userAgent(),
                'input' => $this->sanitizeForLogging($input),
            ]);

            return response()->json([
                'error' => 'Invalid input',
                'message' => 'Your request contains potentially malicious content',
            ], 400);
        }

        // Check for XSS
        if ($this->containsXss($input)) {
            Log::warning('Potential XSS attack detected', [
                'ip' => $request->ip(),
                'path' => $request->path(),
                'user_agent' => $request->userAgent(),
                'input' => $this->sanitizeForLogging($input),
            ]);

            return response()->json([
                'error' => 'Invalid input',
                'message' => 'Your request contains potentially malicious content',
            ], 400);
        }

        // Check for path traversal
        if ($this->containsPathTraversal($request->path())) {
            Log::warning('Potential path traversal attack detected', [
                'ip' => $request->ip(),
                'path' => $request->path(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'error' => 'Invalid input',
                'message' => 'Your request contains potentially malicious content',
            ], 400);
        }

        // Validate input lengths
        if ($this->hasExcessiveInputLength($input)) {
            Log::warning('Excessive input length detected', [
                'ip' => $request->ip(),
                'path' => $request->path(),
            ]);

            return response()->json([
                'error' => 'Invalid input',
                'message' => 'Input exceeds maximum allowed length',
            ], 400);
        }

        return $next($request);
    }

    /**
     * Check if input contains SQL injection patterns
     *
     * @param array $input
     * @return bool
     */
    protected function containsSqlInjection(array $input): bool
    {
        return $this->checkPatterns($input, $this->sqlInjectionPatterns);
    }

    /**
     * Check if input contains XSS patterns
     *
     * @param array $input
     * @return bool
     */
    protected function containsXss(array $input): bool
    {
        return $this->checkPatterns($input, $this->xssPatterns);
    }

    /**
     * Check if input contains path traversal patterns
     *
     * @param string $path
     * @return bool
     */
    protected function containsPathTraversal(string $path): bool
    {
        foreach ($this->pathTraversalPatterns as $pattern) {
            if (preg_match($pattern, $path)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check input against patterns
     *
     * @param array $input
     * @param array $patterns
     * @return bool
     */
    protected function checkPatterns(array $input, array $patterns): bool
    {
        foreach ($input as $key => $value) {
            if (is_array($value)) {
                if ($this->checkPatterns($value, $patterns)) {
                    return true;
                }
                continue;
            }

            $stringValue = (string) $value;

            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $stringValue)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Check if input has excessive length
     *
     * @param array $input
     * @return bool
     */
    protected function hasExcessiveInputLength(array $input): bool
    {
        $maxLength = config('security.max_input_length', 10000);

        foreach ($input as $value) {
            if (is_string($value) && strlen($value) > $maxLength) {
                return true;
            }

            if (is_array($value)) {
                foreach ($value as $nestedValue) {
                    if (is_string($nestedValue) && strlen($nestedValue) > $maxLength) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * Sanitize input for logging (remove sensitive data)
     *
     * @param array $input
     * @return array
     */
    protected function sanitizeForLogging(array $input): array
    {
        $sensitive = ['password', 'token', 'api_key', 'secret', 'credit_card', 'ssn'];

        foreach ($input as $key => $value) {
            foreach ($sensitive as $sensitiveKey) {
                if (stripos($key, $sensitiveKey) !== false) {
                    $input[$key] = '***REDACTED***';
                }
            }

            if (is_array($value)) {
                $input[$key] = $this->sanitizeForLogging($value);
            }
        }

        return array_slice($input, 0, 10); // Limit to first 10 fields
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
}
