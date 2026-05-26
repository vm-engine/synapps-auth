<?php

declare(strict_types=1);

use VmEngine\SynAuth\Models\ApiToken;
use VmEngine\SynAuth\Models\User;

/**
 * Create an API User with a TYPE_CLIENT token for use in login gate tests.
 * Call this in beforeEach of any test file that calls POST /api/auth/login.
 *
 * @return string The plain-text client token value for use as X-App-Token header
 */
function makeClientToken(): string
{
    $apiUser = User::factory()->create([
        'is_api_user' => true,
        'email_verified_at' => now(),
        'two_factor_enabled' => false,
    ]);

    $newToken = $apiUser->createToken('test-client-token');
    $plain = $newToken->plainTextToken;

    $newToken->accessToken->update([
        'type' => ApiToken::TYPE_CLIENT,
        'expires_at' => null,
        'allowed_ips' => null,
    ]);

    return $plain;
}
