<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use VmEngine\SynAuth\Http\Controllers\Api\AuthController;
use VmEngine\SynAuth\Http\Controllers\Api\DeviceController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| These routes are loaded by the SynAuthServiceProvider within a group
| which contains the "api" middleware group and the module's prefix.
|
| API Version: v1
| Prefix: /api/v1
|
*/

// API v1 routes
Route::prefix('v1')->group(function () {

    // Public authentication routes (no auth required)
    Route::prefix('auth')->group(function () {
        // Login (initial authentication)
        Route::post('/login', [AuthController::class, 'login'])
            ->name('api.auth.login')
            ->middleware('throttle:api-login');

        // Verify 2FA code
        Route::post('/verify-2fa', [AuthController::class, 'verify2FA'])
            ->name('api.auth.verify-2fa');

        // Refresh access token
        Route::post('/refresh', [AuthController::class, 'refresh'])
            ->name('api.auth.refresh');
    });

    // Protected routes (require authentication)
    Route::middleware(['auth:sanctum', 'api.auth', 'api.token.expiry', 'throttle:api'])
        ->group(function () {

            // Authentication management routes
            Route::prefix('auth')->group(function () {
                // Logout (revoke current or specific device tokens)
                Route::post('/logout', [AuthController::class, 'logout'])
                    ->name('api.auth.logout');

                // Revoke all tokens
                Route::post('/revoke-all', [AuthController::class, 'revokeAll'])
                    ->name('api.auth.revoke-all');

                // Get current user
                Route::get('/me', [AuthController::class, 'me'])
                    ->name('api.auth.me');
            });

            // Device management routes
            Route::prefix('devices')->group(function () {
                // List all user devices
                Route::get('/', [DeviceController::class, 'index'])
                    ->name('api.devices.index');

                // Revoke specific device
                Route::delete('/{deviceId}', [DeviceController::class, 'revoke'])
                    ->name('api.devices.revoke');
            });
        });
});
