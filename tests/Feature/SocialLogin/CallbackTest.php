<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Login;
use VmEngine\SynAuth\Models\BlockedIp;
use VmEngine\SynAuth\Models\LoginAttempt;
use VmEngine\SynAuth\Models\SocialAccount;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Notifications\SendOtpCode;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.features.social_login', true);
    Config::set('synapps.auth.features.email_verification', false);
    Config::set('synapps.auth.security.require_2fa_for_dev', false);
    Config::set('synapps.auth.social', [
        'providers' => ['google'],
        'credentials' => ['google' => ['client_id' => 'id', 'client_secret' => 'secret']],
    ]);
    $this->user = User::factory()->create(['email' => 'jane@example.com', 'email_verified_at' => now()]);
});

/** Makes Socialite answer the callback with this identity, or throw. */
function providerReturns(?Throwable $exception = null, string $email = 'jane@example.com'): void
{
    $driver = Mockery::mock(Provider::class);
    $expectation = $driver->shouldReceive('user');

    $exception
        ? $expectation->andThrow($exception)
        : $expectation->andReturn((new SocialiteUser)->setRaw(['email_verified' => true])->map(['id' => 'g-1', 'name' => 'Jane', 'email' => $email]));

    Socialite::shouldReceive('driver')->with('google')->andReturn($driver);
}

it('sends the visitor to the provider with this app\'s callback', function () {
    $response = $this->get(route('auth.social.redirect', 'google'));

    $response->assertRedirectContains('accounts.google.com')
        ->assertRedirectContains(urlencode(route('auth.social.callback', 'google')));
});

it('is not there for a provider or a feature that is off', function (string $route) {
    $this->get(route($route, 'github'))->assertNotFound();

    Config::set('synapps.auth.features.social_login', false);
    $this->get(route($route, 'google'))->assertNotFound();
})->with(['auth.social.redirect', 'auth.social.callback']);

it('signs in a matching user and records the attempt', function () {
    providerReturns();

    $this->get(route('auth.social.callback', 'google'))->assertRedirect();

    expect(Auth::id())->toBe($this->user->id)
        ->and(LoginAttempt::where('user_id', $this->user->id)->exists())->toBeTrue()
        ->and(SocialAccount::where('user_id', $this->user->id)->exists())->toBeTrue();
});

it('asks for the second factor on the login page before signing in', function () {
    Notification::fake();
    $this->user->forceFill(['two_factor_enabled' => true])->save();
    providerReturns();

    $this->get(route('auth.social.callback', 'google'))->assertRedirect(route('auth.login'));
    expect(Auth::check())->toBeFalse();

    $code = '';
    Notification::assertSentTo($this->user, SendOtpCode::class, function (SendOtpCode $notification) use (&$code) {
        $code = $notification->code;

        return true;
    });

    Livewire::test(Login::class)
        ->assertSet('requires2FA', true)
        ->assertSet('twoFactorMethod', 'email')
        ->set('twoFactorCode', $code)
        ->call('verify2FA');

    expect(Auth::id())->toBe($this->user->id);
});

it('applies the account and IP checks', function (string $case) {
    match ($case) {
        'banned' => $this->user->forceFill(['status' => User::STATUS_BANNED])->save(),
        'inactive' => $this->user->forceFill(['status' => User::STATUS_INACTIVE])->save(),
        'locked' => $this->user->forceFill(['blocked_until' => now()->addHour()])->save(),
        'ip' => BlockedIp::create(['ip_address' => '127.0.0.1', 'blocked_until' => now()->addHour()]),
    };
    Config::set('synapps.auth.security.ip_block_enabled', true);
    providerReturns();

    $this->get(route('auth.social.callback', 'google'))->assertRedirect(route('auth.login'));

    expect(Auth::check())->toBeFalse()
        ->and(session('synauth.social.error'))->not->toBeEmpty();
})->with(['banned', 'inactive', 'locked', 'ip']);

it('returns to login with a message when consent is cancelled or the state is stale', function () {
    providerReturns(new InvalidStateException);

    $this->get(route('auth.social.callback', 'google'))->assertRedirect(route('auth.login'));

    Livewire::test(Login::class)->assertSet('errorMessage', __('synauth::social.errors.failed'));
});

it('records a refused identity as a failed attempt', function () {
    $this->user->forceFill(['email_verified_at' => null])->save();
    providerReturns();

    $this->get(route('auth.social.callback', 'google'))->assertRedirect(route('auth.login'));

    expect(session('synauth.social.error'))->toBe(__('synauth::social.errors.link_required'))
        ->and(LoginAttempt::where('failure_reason', 'social_login_refused')->exists())->toBeTrue();
});

it('links only when the signed-in user asked to from the profile page', function (bool $asked) {
    $this->actingAs($this->user);
    providerReturns(null, 'someone-else@example.com');
    $session = $asked ? ['synauth.social.link' => ['user_id' => $this->user->id, 'provider' => 'google']] : [];

    $this->withSession($session)->get(route('auth.social.callback', 'google'))->assertRedirect();

    expect(SocialAccount::where('user_id', $this->user->id)->exists())->toBe($asked);
})->with([true, false]);
