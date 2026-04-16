<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\OtpProtectionService;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.otp_protection.default_remember_minutes', 15);
    Config::set('synapps.auth.otp_protection.token_ttl', 120);
    Config::set('synapps.auth.otp_protection.email_fallback', true);
    Config::set('synapps.auth.otp_protection.challenge_layout', 'guest');

    $this->user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => Hash::make('password123'),
        'two_factor_enabled' => false,
        'totp_enabled' => false,
    ]);

    $this->service = app(OtpProtectionService::class);
});

// ============================================
// getUserOtpMethod
// ============================================

test('getUserOtpMethod returns email for user without 2FA when fallback enabled', function () {
    expect($this->service->getUserOtpMethod($this->user))->toBe('email');
});

test('getUserOtpMethod returns none for user without 2FA when fallback disabled', function () {
    Config::set('synapps.auth.otp_protection.email_fallback', false);

    expect($this->service->getUserOtpMethod($this->user))->toBe('none');
});

test('getUserOtpMethod returns totp for user with TOTP enabled', function () {
    $this->user->update([
        'totp_enabled' => true,
        'totp_secret' => Crypt::encryptString('TESTSECRET'),
    ]);

    expect($this->service->getUserOtpMethod($this->user))->toBe('totp');
});

test('getUserOtpMethod returns email for user with email 2FA enabled', function () {
    $this->user->update(['two_factor_enabled' => true]);

    expect($this->service->getUserOtpMethod($this->user))->toBe('email');
});

// ============================================
// isRouteVerified / markRouteVerified
// ============================================

test('isRouteVerified returns false when no session data', function () {
    $request = Request::create('/sensitive-page');
    $request->setRouteResolver(fn () => new \Illuminate\Routing\Route('GET', '/sensitive-page', []));

    expect($this->service->isRouteVerified($request, 15))->toBeFalse();
});

test('isRouteVerified returns true within remember window', function () {
    $request = Request::create('/sensitive-page');
    $request->setRouteResolver(fn () => new \Illuminate\Routing\Route('GET', '/sensitive-page', []));

    $this->service->markRouteVerified($request);

    expect($this->service->isRouteVerified($request, 15))->toBeTrue();
});

test('isRouteVerified returns false when remember minutes is 0', function () {
    $request = Request::create('/sensitive-page');
    $request->setRouteResolver(fn () => new \Illuminate\Routing\Route('GET', '/sensitive-page', []));

    $this->service->markRouteVerified($request);

    expect($this->service->isRouteVerified($request, 0))->toBeFalse();
});

test('different routes have independent verification', function () {
    $request1 = Request::create('/page-one');
    $request1->setRouteResolver(fn () => new \Illuminate\Routing\Route('GET', '/page-one', []));

    $request2 = Request::create('/page-two');
    $request2->setRouteResolver(fn () => new \Illuminate\Routing\Route('GET', '/page-two', []));

    $this->service->markRouteVerified($request1);

    expect($this->service->isRouteVerified($request1, 15))->toBeTrue();
    expect($this->service->isRouteVerified($request2, 15))->toBeFalse();
});

// ============================================
// generateActionToken / validateActionToken
// ============================================

test('generateActionToken creates a valid encrypted token', function () {
    $token = $this->service->generateActionToken($this->user, 'test-purpose');

    expect($token)->toBeString()->not->toBeEmpty();

    // Should be decryptable
    $raw = Crypt::decryptString($token);
    expect($raw)->toHaveLength(64);
});

test('validateActionToken returns data for valid token', function () {
    $token = $this->service->generateActionToken($this->user, 'test-purpose');

    $result = $this->service->validateActionToken($token, $this->user->id);

    expect($result)->toBeArray();
    expect($result['user_id'])->toBe($this->user->id);
    expect($result['purpose'])->toBe('test-purpose');
    expect($result['created_at'])->toBeInt();
});

test('validateActionToken is single-use', function () {
    $token = $this->service->generateActionToken($this->user, 'test-purpose');

    // First use succeeds
    $result = $this->service->validateActionToken($token, $this->user->id);
    expect($result)->toBeArray();

    // Second use fails
    $result2 = $this->service->validateActionToken($token, $this->user->id);
    expect($result2)->toBeFalse();
});

test('validateActionToken returns false for expired token', function () {
    Config::set('synapps.auth.otp_protection.token_ttl', 1); // 1 second

    $token = $this->service->generateActionToken($this->user, 'test-purpose');

    // Wait for expiry
    sleep(2);

    $result = $this->service->validateActionToken($token, $this->user->id);
    expect($result)->toBeFalse();
});

test('validateActionToken returns false for wrong user', function () {
    $token = $this->service->generateActionToken($this->user, 'test-purpose');

    $result = $this->service->validateActionToken($token, 999);
    expect($result)->toBeFalse();
});

test('validateActionToken returns false for tampered token', function () {
    $result = $this->service->validateActionToken('tampered-token', $this->user->id);
    expect($result)->toBeFalse();
});

test('validateActionToken works without user ID check', function () {
    $token = $this->service->generateActionToken($this->user, 'test-purpose');

    $result = $this->service->validateActionToken($token);

    expect($result)->toBeArray();
    expect($result['user_id'])->toBe($this->user->id);
});

// ============================================
// Config defaults
// ============================================

test('getDefaultRememberMinutes returns config value', function () {
    Config::set('synapps.auth.otp_protection.default_remember_minutes', 30);

    expect($this->service->getDefaultRememberMinutes())->toBe(30);
});

test('getDefaultChallengeLayout returns config value', function () {
    Config::set('synapps.auth.otp_protection.challenge_layout', 'app');

    expect($this->service->getDefaultChallengeLayout())->toBe('app');
});
