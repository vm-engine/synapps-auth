<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Facades;

use Illuminate\Support\Facades\Facade;
use VmEngine\SynAuth\Services\AuthService;

/**
 * @method static array<string, mixed> login(array $credentials)
 * @method static void logout()
 * @method static bool attempt(array $credentials, bool $remember = false)
 * @method static \VmEngine\SynAuth\Models\User|null user()
 * @method static bool check()
 * @method static bool sendPasswordResetLink(string $email)
 * @method static bool resetPassword(array $data)
 * @method static void logActivity(?int $userId, string $action, string $description, string $feature = 'authentication', string $module = 'auth', ?array $before = null, ?array $after = null)
 *
 * @see AuthService
 */
class SynAuth extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return 'synauth';
    }
}
