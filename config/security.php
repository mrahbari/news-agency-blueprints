<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Security Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains security-related configuration options for the
    | application including input validation limits and security headers.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Input Validation
    |--------------------------------------------------------------------------
    |
    | Maximum input length for request validation.
    | Prevents DoS attacks via large input payloads.
    |
    */
    'max_input_length' => env('SECURITY_MAX_INPUT_LENGTH', 10000),

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Default rate limits for different user roles.
    | Requests per minute.
    |
    */
    'rate_limits' => [
        'admin' => env('RATE_LIMIT_ADMIN', 1000),
        'editor' => env('RATE_LIMIT_EDITOR', 500),
        'author' => env('RATE_LIMIT_AUTHOR', 200),
        'subscriber' => env('RATE_LIMIT_SUBSCRIBER', 100),
        'guest' => env('RATE_LIMIT_GUEST', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Request Signing
    |--------------------------------------------------------------------------
    |
    | Configuration for HMAC request signing.
    |
    */
    'request_signing' => [
        'enabled' => env('REQUEST_SIGNING_ENABLED', true),
        'algorithm' => env('REQUEST_SIGNING_ALGORITHM', 'sha256'),
        'timestamp_window' => env('REQUEST_SIGNING_TIMESTAMP_WINDOW', 300), // 5 minutes
    ],

    /*
    |--------------------------------------------------------------------------
    | Security Headers
    |--------------------------------------------------------------------------
    |
    | HTTP security headers to include in responses.
    |
    */
    'headers' => [
        'content_security_policy' => env('CSP_POLICY', "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self' https:; connect-src 'self' https:; frame-ancestors 'none';"),
        'strict_transport_security' => env('HSTS_ENABLED', true) ? 'max-age=31536000; includeSubDomains' : null,
        'x_frame_options' => env('X_FRAME_OPTIONS', 'DENY'),
        'x_content_type_options' => 'nosniff',
        'x_xss_protection' => '1; mode=block',
        'referrer_policy' => env('REFERRER_POLICY', 'strict-origin-when-cross-origin'),
    ],

    /*
    |--------------------------------------------------------------------------
    | API Keys
    |--------------------------------------------------------------------------
    |
    | Store API keys and their secrets here for request signing validation.
    | In production, use a database-backed solution.
    |
    */
    'api' => [
        'keys' => [
            // 'api_key_here' => 'api_secret_here',
        ],
        'default_secret' => env('API_DEFAULT_SECRET'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Suspicious Activity Detection
    |--------------------------------------------------------------------------
    |
    | Thresholds for detecting suspicious activities.
    |
    */
    'suspicious_activity' => [
        'rapid_requests_threshold' => env('RAPID_REQUESTS_THRESHOLD', 50), // per second
        'rapid_requests_window' => env('RAPID_REQUESTS_WINDOW', 1), // seconds
    ],

];
