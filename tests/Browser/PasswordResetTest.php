<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use VmEngine\SynAuth\Models\PasswordResetToken;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Notifications\ResetPassword as ResetPasswordNotification;

use function Pest\Laravel\visit;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    // Create a test user
    $this->user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => Hash::make('OldPassword123!'),
    ]);
});

test('user can navigate to forgot password page from login', function () {
    visit('/login')
        ->assertSee('Login')
        ->click('Forgot your password?')
        ->assertUrlIs('/password/reset')
        ->assertSee('Forgot Password');
});

test('user can request password reset link', function () {
    Notification::fake();

    visit('/password/reset')
        ->assertSee('Forgot Password')
        ->type('email', 'test@example.com')
        ->click('Send Reset Link')
        ->waitForText('If an account exists with that email')
        ->assertSee('If an account exists with that email, you will receive a password reset link shortly.');

    Notification::assertSentTo($this->user, ResetPasswordNotification::class);
});

test('user sees validation error for invalid email format', function () {
    visit('/password/reset')
        ->type('email', 'invalid-email')
        ->click('Send Reset Link')
        ->waitForText('The email field must be a valid email address')
        ->assertSee('The email field must be a valid email address');
});

test('user can reset password with valid token', function () {
    // Create a reset token
    $token = \Illuminate\Support\Str::random(64);
    PasswordResetToken::create([
        'email' => 'test@example.com',
        'token' => Hash::make($token),
        'created_at' => now(),
    ]);

    $resetUrl = route('auth.password.reset', [
        'token' => $token,
        'email' => 'test@example.com',
    ]);

    visit($resetUrl)
        ->assertSee('Reset Password')
        ->assertSee('test@example.com')
        ->type('password', 'NewPassword123!')
        ->type('passwordConfirmation', 'NewPassword123!')
        ->click('Reset Password')
        ->waitForUrl('/login')
        ->assertUrlIs('/login')
        ->assertSee('Your password has been reset successfully');

    // Verify password was updated
    $this->user->refresh();
    expect(Hash::check('NewPassword123!', $this->user->password))->toBeTrue();
});

test('user sees error with invalid token', function () {
    $resetUrl = route('auth.password.reset', [
        'token' => 'invalid-token',
        'email' => 'test@example.com',
    ]);

    visit($resetUrl)
        ->assertSee('Invalid or Expired Link')
        ->assertSee('This password reset link is invalid or has expired');
});

test('user sees error with expired token', function () {
    // Create an expired token
    $token = \Illuminate\Support\Str::random(64);
    PasswordResetToken::create([
        'email' => 'test@example.com',
        'token' => Hash::make($token),
        'created_at' => now()->subMinutes(61),
    ]);

    $resetUrl = route('auth.password.reset', [
        'token' => $token,
        'email' => 'test@example.com',
    ]);

    visit($resetUrl)
        ->assertSee('Invalid or Expired Link');
});

test('user sees validation error for weak password', function () {
    $token = \Illuminate\Support\Str::random(64);
    PasswordResetToken::create([
        'email' => 'test@example.com',
        'token' => Hash::make($token),
        'created_at' => now(),
    ]);

    $resetUrl = route('auth.password.reset', [
        'token' => $token,
        'email' => 'test@example.com',
    ]);

    visit($resetUrl)
        ->type('password', 'weak')
        ->type('passwordConfirmation', 'weak')
        ->click('Reset Password')
        ->waitForText('The password field must be at least 8 characters')
        ->assertSee('The password field must be at least 8 characters');
});

test('user sees validation error for mismatched password confirmation', function () {
    $token = \Illuminate\Support\Str::random(64);
    PasswordResetToken::create([
        'email' => 'test@example.com',
        'token' => Hash::make($token),
        'created_at' => now(),
    ]);

    $resetUrl = route('auth.password.reset', [
        'token' => $token,
        'email' => 'test@example.com',
    ]);

    visit($resetUrl)
        ->type('password', 'NewPassword123!')
        ->type('passwordConfirmation', 'DifferentPassword123!')
        ->click('Reset Password')
        ->waitForText('Password confirmation does not match')
        ->assertSee('Password confirmation does not match');
});

test('user can navigate back to login from forgot password page', function () {
    visit('/password/reset')
        ->assertSee('Forgot Password')
        ->click('Back to Login')
        ->assertUrlIs('/login')
        ->assertSee('Login');
});

test('user can navigate back to login from reset password page with invalid token', function () {
    $resetUrl = route('auth.password.reset', [
        'token' => 'invalid-token',
        'email' => 'test@example.com',
    ]);

    visit($resetUrl)
        ->assertSee('Invalid or Expired Link')
        ->click('Back to Login')
        ->assertUrlIs('/login');
});

test('user can request new reset link from invalid token page', function () {
    $resetUrl = route('auth.password.reset', [
        'token' => 'invalid-token',
        'email' => 'test@example.com',
    ]);

    visit($resetUrl)
        ->assertSee('Invalid or Expired Link')
        ->click('Request New Link')
        ->assertUrlIs('/password/reset')
        ->assertSee('Forgot Password');
});

test('password reset form shows loading state when submitting', function () {
    $token = \Illuminate\Support\Str::random(64);
    PasswordResetToken::create([
        'email' => 'test@example.com',
        'token' => Hash::make($token),
        'created_at' => now(),
    ]);

    $resetUrl = route('auth.password.reset', [
        'token' => $token,
        'email' => 'test@example.com',
    ]);

    visit($resetUrl)
        ->type('password', 'NewPassword123!')
        ->type('passwordConfirmation', 'NewPassword123!')
        ->click('Reset Password')
        ->assertSee('Resetting'); // Loading state text
});

test('forgot password form shows loading state when submitting', function () {
    Notification::fake();

    visit('/password/reset')
        ->type('email', 'test@example.com')
        ->click('Send Reset Link')
        ->assertSee('Sending'); // Loading state text
});
