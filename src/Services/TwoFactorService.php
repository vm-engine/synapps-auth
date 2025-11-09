<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Notifications\SendOtpCode;

class TwoFactorService
{
    /**
     * Enable two-factor authentication for user.
     */
    public function enable(User $user): array
    {
        // Check if 2FA feature is enabled in config
        if (! config('synapps.auth.features.two_factor', true)) {
            return [
                'success' => false,
                'message' => 'Two-factor authentication is not enabled on this system.',
                'error' => '2fa_disabled',
            ];
        }

        // Check if already enabled
        if ($user->two_factor_enabled) {
            return [
                'success' => false,
                'message' => 'Two-factor authentication is already enabled.',
                'error' => '2fa_already_enabled',
            ];
        }

        // Generate verification OTP to confirm email
        $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $otpExpiry = config('synapps.auth.security.otp_expiry_minutes', 10);

        // Store OTP for verification
        $user->update([
            'two_factor_secret' => $otpCode,
            'two_factor_verified_at' => now()->addMinutes($otpExpiry),
        ]);

        // Send verification code
        $user->notify(new SendOtpCode($otpCode, $otpExpiry));

        // Log activity
        app(ActivityLogService::class)->log(
            user: $user,
            action: '2fa_enable_requested',
            module: 'auth',
            feature: '2fa',
            description: 'Two-factor authentication enable requested'
        );

        return [
            'success' => true,
            'message' => 'A verification code has been sent to your email. Please enter it to enable two-factor authentication.',
            'requires_verification' => true,
        ];
    }

    /**
     * Verify OTP and complete 2FA enablement.
     */
    public function verifyAndEnable(User $user, string $code): array
    {
        // Check if OTP exists
        if (empty($user->two_factor_secret)) {
            return [
                'success' => false,
                'message' => 'No verification code found. Please request a new code.',
                'error' => 'no_code',
            ];
        }

        // Check if OTP expired
        if ($user->two_factor_verified_at && $user->two_factor_verified_at->isPast()) {
            $user->clearOtp();

            return [
                'success' => false,
                'message' => 'Verification code has expired. Please request a new code.',
                'error' => 'code_expired',
            ];
        }

        // Verify code
        if ($user->two_factor_secret !== $code) {
            return [
                'success' => false,
                'message' => 'Invalid verification code. Please try again.',
                'error' => 'invalid_code',
            ];
        }

        // Enable 2FA
        $user->update([
            'two_factor_enabled' => true,
            'two_factor_secret' => null,
            'two_factor_verified_at' => null,
        ]);

        // Log activity
        app(ActivityLogService::class)->log(
            user: $user,
            action: '2fa_enabled',
            module: 'auth',
            feature: '2fa',
            description: 'Two-factor authentication enabled successfully'
        );

        return [
            'success' => true,
            'message' => 'Two-factor authentication has been enabled successfully.',
        ];
    }

    /**
     * Disable two-factor authentication for user.
     */
    public function disable(User $user, string $password): array
    {
        // Dev role users cannot disable 2FA if required by config
        if ($user->isDev() && config('synapps.auth.security.require_otp_for_dev', true)) {
            return [
                'success' => false,
                'message' => 'Two-factor authentication is required for administrator accounts and cannot be disabled.',
                'error' => '2fa_required_for_dev',
            ];
        }

        // Check if 2FA is enabled
        if (! $user->two_factor_enabled) {
            return [
                'success' => false,
                'message' => 'Two-factor authentication is not enabled.',
                'error' => '2fa_not_enabled',
            ];
        }

        // Verify password for security
        if (! \Illuminate\Support\Facades\Hash::check($password, $user->password)) {
            return [
                'success' => false,
                'message' => 'Invalid password. Please try again.',
                'error' => 'invalid_password',
            ];
        }

        // Disable 2FA
        $user->update([
            'two_factor_enabled' => false,
            'two_factor_secret' => null,
            'two_factor_verified_at' => null,
        ]);

        // Log activity
        app(ActivityLogService::class)->log(
            user: $user,
            action: '2fa_disabled',
            module: 'auth',
            feature: '2fa',
            description: 'Two-factor authentication disabled'
        );

        return [
            'success' => true,
            'message' => 'Two-factor authentication has been disabled successfully.',
        ];
    }

    /**
     * Check if user can enable/disable 2FA.
     */
    public function canManage(User $user): bool
    {
        // 2FA feature must be enabled in config
        if (! config('synapps.auth.features.two_factor', true)) {
            return false;
        }

        return true;
    }

    /**
     * Check if user can disable 2FA.
     */
    public function canDisable(User $user): bool
    {
        // Dev role users cannot disable if required by config
        if ($user->isDev() && config('synapps.auth.security.require_otp_for_dev', true)) {
            return false;
        }

        return true;
    }

    /**
     * Generate and send OTP to user's email.
     * This is a generic method for password changes, 2FA operations, etc.
     */
    public function generateAndSendOTP(string $email): array
    {
        // Find user by email
        $user = User::where('email', $email)->first();

        if (! $user) {
            return [
                'success' => false,
                'message' => 'User not found.',
                'error' => 'user_not_found',
            ];
        }

        // Generate OTP
        $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $otpExpiry = config('synapps.auth.security.otp_expiry_minutes', 10);

        // Store OTP temporarily
        $user->update([
            'two_factor_secret' => $otpCode,
            'two_factor_verified_at' => now()->addMinutes($otpExpiry),
        ]);

        // Send OTP via email
        $user->notify(new SendOtpCode($otpCode, $otpExpiry));

        return [
            'success' => true,
            'message' => 'A verification code has been sent to your email.',
        ];
    }

    /**
     * Verify OTP code.
     */
    public function verifyOTP(string $email, string $code): bool
    {
        // Find user by email
        $user = User::where('email', $email)->first();

        if (! $user) {
            return false;
        }

        // Check if OTP exists
        if (empty($user->two_factor_secret)) {
            return false;
        }

        // Check if OTP expired
        if ($user->two_factor_verified_at && $user->two_factor_verified_at->isPast()) {
            // Clear expired OTP
            $user->update([
                'two_factor_secret' => null,
                'two_factor_verified_at' => null,
            ]);

            return false;
        }

        // Verify code
        if ($user->two_factor_secret !== $code) {
            return false;
        }

        // Clear OTP after successful verification
        $user->update([
            'two_factor_secret' => null,
            'two_factor_verified_at' => null,
        ]);

        return true;
    }
}
