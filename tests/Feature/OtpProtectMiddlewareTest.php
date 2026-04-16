<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.otp_protection.default_remember_minutes', 15);
    Config::set('synapps.auth.otp_protection.token_ttl', 120);
    Config::set('synapps.auth.otp_protection.email_fallback', true);
    Config::set('synapps.auth.otp_protection.challenge_layout', 'guest');
    Config::set('synapps.auth.features.two_factor', false);
    Config::set('synapps.auth.security.require_2fa_for_dev', false);

    $this->user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => Hash::make('password123'),
        'two_factor_enabled' => false,
        'totp_enabled' => false,
    ]);

    // Register test routes
    Route::middleware(['web', 'auth', 'otp-protect'])->get('/test-otp-default', function () {
        return 'protected-content';
    })->name('test.otp.default');

    Route::middleware(['web', 'auth', 'otp-protect:0'])->get('/test-otp-always', function () {
        return 'always-protected';
    })->name('test.otp.always');

    Route::middleware(['web', 'auth', 'otp-protect:30'])->get('/test-otp-30min', function () {
        return 'protected-30min';
    })->name('test.otp.30min');

    Route::middleware(['web', 'auth', 'otp-protect:15,app'])->get('/test-otp-app-layout', function () {
        return 'app-layout-content';
    })->name('test.otp.app');
});

test('unauthenticated user is not affected by otp-protect middleware', function () {
    $response = $this->get('/test-otp-default');

    // Should be redirected to login, not OTP challenge
    $response->assertRedirect();
    $response->assertRedirectContains('login');
});

test('authenticated user without session verification is redirected to OTP challenge', function () {
    $response = $this->actingAs($this->user)->get('/test-otp-default');

    $response->assertRedirect(route('auth.otp-challenge'));
});

test('intended URL is stored in session on redirect', function () {
    $this->actingAs($this->user)->get('/test-otp-default');

    expect(session('otp_protect.intended_url'))->toContain('/test-otp-default');
});

test('remember minutes is stored in session', function () {
    $this->actingAs($this->user)->get('/test-otp-30min');

    expect(session('otp_protect.remember_minutes'))->toBe(30);
});

test('layout is stored in session from middleware parameter', function () {
    $this->actingAs($this->user)->get('/test-otp-app-layout');

    expect(session('otp_protect.layout'))->toBe('app');
});

test('default layout from config is stored when not specified in middleware', function () {
    $this->actingAs($this->user)->get('/test-otp-default');

    expect(session('otp_protect.layout'))->toBe('guest');
});

test('otp-protect:0 always redirects even after verification', function () {
    // Simulate a previous verification by setting session
    $routeHash = md5('/test-otp-always');
    session(['otp_verified_at.'.$routeHash => now()->timestamp]);

    $response = $this->actingAs($this->user)->get('/test-otp-always');

    $response->assertRedirect(route('auth.otp-challenge'));
});

test('user passes through when route is verified within remember window', function () {
    $routeHash = md5('test-otp-30min');
    session(['otp_verified_at.'.$routeHash => now()->timestamp]);

    $response = $this->actingAs($this->user)->get('/test-otp-30min');

    $response->assertOk();
    $response->assertSee('protected-30min');
});

test('different routes have independent verification', function () {
    // Verify one route
    $routeHash = md5('test-otp-default');
    session(['otp_verified_at.'.$routeHash => now()->timestamp]);

    // First route passes
    $response1 = $this->actingAs($this->user)->get('/test-otp-default');
    $response1->assertOk();

    // Second route still requires verification
    $response2 = $this->actingAs($this->user)->get('/test-otp-30min');
    $response2->assertRedirect(route('auth.otp-challenge'));
});

test('default remember minutes from config is used when no parameter', function () {
    Config::set('synapps.auth.otp_protection.default_remember_minutes', 60);

    $this->actingAs($this->user)->get('/test-otp-default');

    expect(session('otp_protect.remember_minutes'))->toBe(60);
});

test('AJAX/Livewire requests get 403 instead of redirect', function () {
    $response = $this->actingAs($this->user)
        ->withHeaders(['X-Livewire' => 'true'])
        ->getJson('/test-otp-default');

    $response->assertStatus(403);
    $response->assertJsonStructure(['message', 'redirect']);
});
