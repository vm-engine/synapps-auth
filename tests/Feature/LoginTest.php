<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Login;
use VmEngine\SynAuth\Models\LoginAttempt;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    // Create a test user
    $this->user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => Hash::make('password123'),
        'two_factor_enabled' => false,
        'failed_login_attempts' => 0,
        'blocked_until' => null,
    ]);
});

test('login page can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
    $response->assertSeeLivewire(Login::class);
});

test('users can authenticate with correct credentials', function () {
    Livewire::test(Login::class)
        ->set('email', 'test@example.com')
        ->set('password', 'password123')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect('/dashboard');

    expect(auth()->check())->toBeTrue();
    expect(auth()->user()->email)->toBe('test@example.com');
});

test('users cannot authenticate with incorrect password', function () {
    Livewire::test(Login::class)
        ->set('email', 'test@example.com')
        ->set('password', 'wrong-password')
        ->call('login')
        ->assertHasNoErrors()
        ->assertSet('errorMessage', 'Invalid credentials.')
        ->assertNotRedirect();

    expect(auth()->check())->toBeFalse();
});

test('users cannot authenticate with non-existent email', function () {
    Livewire::test(Login::class)
        ->set('email', 'nonexistent@example.com')
        ->set('password', 'password123')
        ->call('login')
        ->assertHasNoErrors()
        ->assertSet('errorMessage', 'Invalid credentials.')
        ->assertNotRedirect();

    expect(auth()->check())->toBeFalse();
});

test('email is required for login', function () {
    Livewire::test(Login::class)
        ->set('email', '')
        ->set('password', 'password123')
        ->call('login')
        ->assertHasErrors(['email' => 'required']);
});

test('password is required for login', function () {
    Livewire::test(Login::class)
        ->set('email', 'test@example.com')
        ->set('password', '')
        ->call('login')
        ->assertHasErrors(['password' => 'required']);
});

test('email must be valid email format', function () {
    Livewire::test(Login::class)
        ->set('email', 'not-an-email')
        ->set('password', 'password123')
        ->call('login')
        ->assertHasErrors(['email' => 'email']);
});

test('successful login records login attempt', function () {
    Livewire::test(Login::class)
        ->set('email', 'test@example.com')
        ->set('password', 'password123')
        ->call('login');

    $attempt = LoginAttempt::where('email', 'test@example.com')->first();

    expect($attempt)->not->toBeNull();
    expect($attempt->successful)->toBeTrue();
    expect($attempt->user_id)->toBe($this->user->id);
});

test('failed login records login attempt', function () {
    Livewire::test(Login::class)
        ->set('email', 'test@example.com')
        ->set('password', 'wrong-password')
        ->call('login');

    $attempt = LoginAttempt::where('email', 'test@example.com')->first();

    expect($attempt)->not->toBeNull();
    expect($attempt->successful)->toBeFalse();
    expect($attempt->failure_reason)->toBe('invalid_password');
});

test('successful login logs user activity', function () {
    Livewire::test(Login::class)
        ->set('email', 'test@example.com')
        ->set('password', 'password123')
        ->call('login');

    $activity = UserActivity::where('user_id', $this->user->id)
        ->where('action', 'login')
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->description)->toBe('User logged in successfully');
});

test('failed login increments failed attempts counter', function () {
    Livewire::test(Login::class)
        ->set('email', 'test@example.com')
        ->set('password', 'wrong-password')
        ->call('login');

    $this->user->refresh();

    expect($this->user->failed_login_attempts)->toBe(1);
});

test('successful login resets failed attempts counter', function () {
    $this->user->update(['failed_login_attempts' => 3]);

    Livewire::test(Login::class)
        ->set('email', 'test@example.com')
        ->set('password', 'password123')
        ->call('login');

    $this->user->refresh();

    expect($this->user->failed_login_attempts)->toBe(0);
});

test('account is blocked after max failed attempts', function () {
    config(['synapps.auth.security.max_login_attempts' => 3]);

    // Make 3 failed attempts
    for ($i = 0; $i < 3; $i++) {
        Livewire::test(Login::class)
            ->set('email', 'test@example.com')
            ->set('password', 'wrong-password')
            ->call('login');
    }

    $this->user->refresh();

    expect($this->user->isBlocked())->toBeTrue();
    expect($this->user->blocked_until)->not->toBeNull();
});

test('blocked user cannot login', function () {
    $this->user->block(30);

    Livewire::test(Login::class)
        ->set('email', 'test@example.com')
        ->set('password', 'password123')
        ->call('login')
        ->assertSet('errorMessage', 'Your account has been temporarily blocked due to too many failed login attempts. Please try again later.')
        ->assertNotRedirect();

    expect(auth()->check())->toBeFalse();
});

test('remember me functionality works', function () {
    Livewire::test(Login::class)
        ->set('email', 'test@example.com')
        ->set('password', 'password123')
        ->set('remember', true)
        ->call('login')
        ->assertRedirect();

    expect(auth()->check())->toBeTrue();
    expect(auth()->viaRemember())->toBeTrue();
});

test('2fa is required when enabled', function () {
    $this->user->update(['two_factor_enabled' => true, 'two_factor_secret' => '123456']);

    Livewire::test(Login::class)
        ->set('email', 'test@example.com')
        ->set('password', 'password123')
        ->call('login')
        ->assertSet('requires2FA', true)
        ->assertSet('pendingUserId', $this->user->id)
        ->assertNotRedirect();

    expect(auth()->check())->toBeFalse();
});

test('2fa verification with correct code authenticates user', function () {
    $this->user->update(['two_factor_enabled' => true, 'two_factor_secret' => '123456']);

    Livewire::test(Login::class)
        ->set('email', 'test@example.com')
        ->set('password', 'password123')
        ->call('login')
        ->set('twoFactorCode', '123456')
        ->call('verify2FA')
        ->assertRedirect('/dashboard');

    expect(auth()->check())->toBeTrue();
});

test('2fa verification with incorrect code fails', function () {
    $this->user->update(['two_factor_enabled' => true, 'two_factor_secret' => '123456']);

    Livewire::test(Login::class)
        ->set('email', 'test@example.com')
        ->set('password', 'password123')
        ->call('login')
        ->set('twoFactorCode', '999999')
        ->call('verify2FA')
        ->assertSet('errorMessage', 'Invalid verification code.')
        ->assertNotRedirect();

    expect(auth()->check())->toBeFalse();
});

test('2fa can be cancelled', function () {
    $this->user->update(['two_factor_enabled' => true, 'two_factor_secret' => '123456']);

    Livewire::test(Login::class)
        ->set('email', 'test@example.com')
        ->set('password', 'password123')
        ->call('login')
        ->call('cancel2FA')
        ->assertSet('requires2FA', false)
        ->assertSet('pendingUserId', null)
        ->assertSet('twoFactorCode', '');
});

test('password visibility can be toggled', function () {
    Livewire::test(Login::class)
        ->assertSet('showPassword', false)
        ->call('togglePasswordVisibility')
        ->assertSet('showPassword', true)
        ->call('togglePasswordVisibility')
        ->assertSet('showPassword', false);
});

test('authenticated users are redirected from login page', function () {
    auth()->login($this->user);

    Livewire::test(Login::class)
        ->assertRedirect('/dashboard');
});

test('attempts remaining is displayed after failed login', function () {
    config(['synapps.auth.security.max_login_attempts' => 5]);

    Livewire::test(Login::class)
        ->set('email', 'test@example.com')
        ->set('password', 'wrong-password')
        ->call('login')
        ->assertSet('attemptsRemaining', 4);
});

test('password is cleared after failed login', function () {
    Livewire::test(Login::class)
        ->set('email', 'test@example.com')
        ->set('password', 'wrong-password')
        ->call('login')
        ->assertSet('password', '');
});

test('banned user cannot login', function () {
    // Ban the user
    $this->user->update([
        'status' => User::STATUS_BANNED,
        'status_reason' => 'Violated terms of service',
    ]);

    Livewire::test(Login::class)
        ->set('email', 'test@example.com')
        ->set('password', 'password123')
        ->call('login')
        ->assertSet('errorMessage', 'Your account has been banned. Reason: Violated terms of service Please contact support for assistance.');

    expect(auth()->check())->toBeFalse();
});

test('banned user login is checked before password verification', function () {
    // Ban the user
    $this->user->update([
        'status' => User::STATUS_BANNED,
        'status_reason' => 'Security violation',
    ]);

    // Try to login with wrong password - should still get banned message
    Livewire::test(Login::class)
        ->set('email', 'test@example.com')
        ->set('password', 'wrong-password')
        ->call('login')
        ->assertSet('errorMessage', 'Your account has been banned. Reason: Security violation Please contact support for assistance.');

    // Verify no failed login attempts were incremented (since we didn't check password)
    $this->user->refresh();
    expect($this->user->failed_login_attempts)->toBe(0);
});

test('banned user login records failed attempt with correct reason', function () {
    $this->user->update([
        'status' => User::STATUS_BANNED,
        'status_reason' => 'Spam',
    ]);

    Livewire::test(Login::class)
        ->set('email', 'test@example.com')
        ->set('password', 'password123')
        ->call('login');

    $attempt = LoginAttempt::where('email', 'test@example.com')
        ->latest()
        ->first();

    expect($attempt)->not->toBeNull();
    expect($attempt->successful)->toBeFalse();
    expect($attempt->failure_reason)->toBe('account_banned');
});

test('inactive user cannot login', function () {
    $this->user->update(['status' => User::STATUS_INACTIVE]);

    Livewire::test(Login::class)
        ->set('email', 'test@example.com')
        ->set('password', 'password123')
        ->call('login')
        ->assertSet('errorMessage', 'Your account is currently inactive. Please contact support for assistance.');

    expect(auth()->check())->toBeFalse();
});

test('inactive user login records failed attempt with correct reason', function () {
    $this->user->update(['status' => User::STATUS_INACTIVE]);

    Livewire::test(Login::class)
        ->set('email', 'test@example.com')
        ->set('password', 'password123')
        ->call('login');

    $attempt = LoginAttempt::where('email', 'test@example.com')
        ->latest()
        ->first();

    expect($attempt)->not->toBeNull();
    expect($attempt->successful)->toBeFalse();
    expect($attempt->failure_reason)->toBe('account_inactive');
});
