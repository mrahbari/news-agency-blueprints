<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Media Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains configuration options for media file handling
    | including upload limits, allowed types, and processing options.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Maximum File Size
    |--------------------------------------------------------------------------
    |
    | The maximum file size in bytes for uploaded media files.
    | Default: 10MB (10 * 1024 * 1024)
    |
    */
    'max_size' => env('MEDIA_MAX_SIZE', 10 * 1024 * 1024),

    /*
    |--------------------------------------------------------------------------
    | Allowed MIME Types
    |--------------------------------------------------------------------------
    |
    | The allowed MIME types for media uploads.
    | Can be overridden per request.
    |
    */
    'allowed_types' => [
        // Images
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'image/svg+xml',

        // Videos
        'video/mp4',
        'video/mpeg',
        'video/quicktime',

        // Documents
        'application/pdf',
    ],

    /*
    |--------------------------------------------------------------------------
    | Image Processing
    |--------------------------------------------------------------------------
    |
    | Configuration for image processing options.
    |
    */
    'image' => [
        'quality' => env('IMAGE_QUALITY', 85),
        'thumbnail_sizes' => [
            ['width' => 150, 'height' => 150, 'name' => 'thumb'],
            ['width' => 300, 'height' => 300, 'name' => 'small'],
            ['width' => 600, 'height' => 600, 'name' => 'medium'],
        ],
        'watermark' => [
            'enabled' => env('IMAGE_WATERMARK_ENABLED', false),
            'path' => env('IMAGE_WATERMARK_PATH', 'watermarks/logo.png'),
            'position' => env('IMAGE_WATERMARK_POSITION', 'bottom-right'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Storage Configuration
    |--------------------------------------------------------------------------
    |
    | Default disk for media storage and CDN configuration.
    |
    */
    'default_disk' => env('MEDIA_DISK', 'local'),
    'cdn_domain' => env('MEDIA_CDN_DOMAIN'),

    /*
    |--------------------------------------------------------------------------
    | Processing Queue
    |--------------------------------------------------------------------------
    |
    | Queue configuration for media processing jobs.
    |
    */
    'queue' => [
        'connection' => env('MEDIA_QUEUE_CONNECTION', 'redis'),
        'queue' => env('MEDIA_QUEUE_NAME', 'media_processing'),
    ],

];
