<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Authentication Settings
    |--------------------------------------------------------------------------
    |
    | These settings control the behavior of the authentication system.
    |
    */

    'redirect_after_login' => env('SYNAUTH_REDIRECT_AFTER_LOGIN', '/dashboard'),
    'redirect_after_logout' => env('SYNAUTH_REDIRECT_AFTER_LOGOUT', '/login'),
    'redirect_after_registration' => env('SYNAUTH_REDIRECT_AFTER_REGISTRATION', '/dashboard'),

    /*
    |--------------------------------------------------------------------------
    | Feature Toggles
    |--------------------------------------------------------------------------
    |
    | Enable or disable specific authentication features.
    |
    */

    'registration_enabled' => env('SYNAUTH_REGISTRATION_ENABLED', true),
    'password_reset_enabled' => env('SYNAUTH_PASSWORD_RESET_ENABLED', true),
    'email_verification_enabled' => env('SYNAUTH_EMAIL_VERIFICATION_ENABLED', false),
    'two_factor_enabled' => env('SYNAUTH_TWO_FACTOR_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Security Settings
    |--------------------------------------------------------------------------
    |
    | Configure security features like login attempt limits and blocking.
    |
    */

    'max_login_attempts' => env('SYNAUTH_MAX_LOGIN_ATTEMPTS', 5),
    'block_duration_minutes' => env('SYNAUTH_BLOCK_DURATION_MINUTES', 30),

    /*
    |--------------------------------------------------------------------------
    | Two-Factor Authentication
    |--------------------------------------------------------------------------
    |
    | Configure two-factor authentication settings.
    |
    */

    'two_factor_code_length' => 6,
    'two_factor_code_expiry_minutes' => 10,
];
