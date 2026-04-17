<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | API Authentication Configuration
    |--------------------------------------------------------------------------
    |
    | These settings control the behavior of API authentication for mobile
    | applications and third-party integrations.
    |
    */

    'api' => [
        // Enable/disable API authentication
        'enabled' => env('SYNAPPS_AUTH_API_ENABLED', true),

        // API route prefix
        'prefix' => env('SYNAPPS_AUTH_API_PREFIX', 'api/v1'),

        // Token configuration
        'tokens' => [
            // Access token lifetime (in hours)
            'access_token_lifetime' => env('SYNAPPS_AUTH_ACCESS_TOKEN_LIFETIME', 24),

            // Refresh token lifetime (in days)
            'refresh_token_lifetime' => env('SYNAPPS_AUTH_REFRESH_TOKEN_LIFETIME', 30),

            // Temporary token lifetime for 2FA (in minutes)
            'temp_token_lifetime' => env('SYNAPPS_AUTH_TEMP_TOKEN_LIFETIME', 10),

            // Rotate refresh tokens on each refresh request
            'rotate_refresh_tokens' => env('SYNAPPS_AUTH_ROTATE_REFRESH_TOKENS', false),

            // Revoke old tokens when logging in from same device
            'revoke_old_tokens_on_login' => env('SYNAPPS_AUTH_REVOKE_OLD_TOKENS_ON_LOGIN', true),
        ],

        // Request signing configuration (api.signed middleware)
        'signing' => [
            // Maximum clock-skew tolerance for X-Timestamp header, in seconds
            'tolerance_seconds' => env('SYNAPPS_AUTH_SIGNING_TOLERANCE', 300),
        ],

        // Rate limiting configuration
        'rate_limiting' => [
            // Enable rate limiting
            'enabled' => env('SYNAPPS_AUTH_RATE_LIMITING_ENABLED', true),

            // Login attempts per minute
            'login_attempts' => env('SYNAPPS_AUTH_LOGIN_ATTEMPTS', 5),

            // Login rate limit decay (in minutes)
            'login_decay_minutes' => env('SYNAPPS_AUTH_LOGIN_DECAY_MINUTES', 1),

            // General API requests per minute
            'api_requests' => env('SYNAPPS_AUTH_API_REQUESTS', 60),

            // API rate limit decay (in minutes)
            'api_decay_minutes' => env('SYNAPPS_AUTH_API_DECAY_MINUTES', 1),
        ],

        // Device management
        'device_management' => [
            // Track user devices
            'track_devices' => env('SYNAPPS_AUTH_TRACK_DEVICES', true),

            // Maximum devices per user (null = unlimited)
            'max_devices_per_user' => env('SYNAPPS_AUTH_MAX_DEVICES_PER_USER', null),

            // Auto-cleanup inactive devices after X days (null = disabled)
            'cleanup_inactive_days' => env('SYNAPPS_AUTH_CLEANUP_INACTIVE_DAYS', null),
        ],
    ],
];
