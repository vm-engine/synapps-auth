<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Hash;
use VmEngine\SynAuth\Models\LoginAttempt;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Services\AuthService;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->authService = new AuthService();
    $this->user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => Hash::make('password123'),
        'two_factor_enabled' => false,
        'failed_login_attempts' => 0,
        'blocked_until' => null,
    ]);
});

test('login returns success with valid credentials', function () {
    $result = $this->authService->login('test@example.com', 'password123');

    expect($result['success'])->toBeTrue();
    expect($result['message'])->toBe('Login successful.');
    expect($result['user']->email)->toBe('test@example.com');
});

test('login returns error with invalid password', function () {
    $result = $this->authService->login('test@example.com', 'wrong-password');

    expect($result['success'])->toBeFalse();
    expect($result['error'])->toBe('invalid_credentials');
});

test('login returns error for non-existent user', function () {
    $result = $this->authService->login('nonexistent@example.com', 'password123');

    expect($result['success'])->toBeFalse();
    expect($result['error'])->toBe('invalid_credentials');
});

test('login returns 2fa required when enabled', function () {
    $this->user->update(['two_factor_enabled' => true, 'two_factor_secret' => '123456']);

    $result = $this->authService->login('test@example.com', 'password123');

    expect($result['success'])->toBeFalse();
    expect($result['requires_2fa'])->toBeTrue();
    expect($result['user_id'])->toBe($this->user->id);
});

test('login records successful attempt', function () {
    $this->authService->login('test@example.com', 'password123');

    $attempt = LoginAttempt::where('email', 'test@example.com')->first();

    expect($attempt->successful)->toBeTrue();
    expect($attempt->user_id)->toBe($this->user->id);
});

test('login records failed attempt', function () {
    $this->authService->login('test@example.com', 'wrong-password');

    $attempt = LoginAttempt::where('email', 'test@example.com')->first();

    expect($attempt->successful)->toBeFalse();
    expect($attempt->failure_reason)->toBe('invalid_password');
});

test('login logs user activity on success', function () {
    $this->authService->login('test@example.com', 'password123');

    $activity = UserActivity::where('user_id', $this->user->id)
        ->where('action', 'login')
        ->first();

    expect($activity)->not->toBeNull();
});

test('failed login increments attempt counter', function () {
    $this->authService->login('test@example.com', 'wrong-password');

    $this->user->refresh();

    expect($this->user->failed_login_attempts)->toBe(1);
});

test('successful login resets attempt counter', function () {
    $this->user->update(['failed_login_attempts' => 3]);

    $this->authService->login('test@example.com', 'password123');

    $this->user->refresh();

    expect($this->user->failed_login_attempts)->toBe(0);
});

test('account blocks after max attempts', function () {
    config(['synapps.auth.security.max_login_attempts' => 3]);

    for ($i = 0; $i < 3; $i++) {
        $this->authService->login('test@example.com', 'wrong-password');
    }

    $this->user->refresh();

    expect($this->user->isBlocked())->toBeTrue();
});

test('blocked account returns error', function () {
    $this->user->block(30);

    $result = $this->authService->login('test@example.com', 'password123');

    expect($result['success'])->toBeFalse();
    expect($result['error'])->toBe('account_blocked');
});

test('verify2FA with correct code succeeds', function () {
    $this->user->update(['two_factor_enabled' => true, 'two_factor_secret' => '123456']);

    $result = $this->authService->verify2FA($this->user->id, '123456');

    expect($result['success'])->toBeTrue();
});

test('verify2FA with incorrect code fails', function () {
    $this->user->update(['two_factor_enabled' => true, 'two_factor_secret' => '123456']);

    $result = $this->authService->verify2FA($this->user->id, '999999');

    expect($result['success'])->toBeFalse();
    expect($result['error'])->toBe('invalid_2fa_code');
});

test('verify2FA returns error if 2fa not enabled', function () {
    $result = $this->authService->verify2FA($this->user->id, '123456');

    expect($result['success'])->toBeFalse();
    expect($result['error'])->toBe('2fa_not_enabled');
});

test('verify2FA returns error for non-existent user', function () {
    $result = $this->authService->verify2FA(99999, '123456');

    expect($result['success'])->toBeFalse();
    expect($result['error'])->toBe('user_not_found');
});

test('logout invalidates session', function () {
    auth()->login($this->user);

    expect(auth()->check())->toBeTrue();

    $this->authService->logout();

    expect(auth()->check())->toBeFalse();
});

test('logout logs activity', function () {
    auth()->login($this->user);

    $this->authService->logout();

    $activity = UserActivity::where('user_id', $this->user->id)
        ->where('action', 'logout')
        ->first();

    expect($activity)->not->toBeNull();
});

test('remember me option is respected', function () {
    $result = $this->authService->login('test@example.com', 'password123', true);

    expect($result['success'])->toBeTrue();
    expect(auth()->viaRemember())->toBeTrue();
});
