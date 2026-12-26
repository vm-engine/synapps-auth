<?php

declare(strict_types=1);

use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Two\User as SocialiteUser;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Profile\SocialAccounts;
use VmEngine\SynAuth\Models\SocialAccount;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Notifications\SocialAccountChanged;
use VmEngine\SynAuth\Services\SocialLoginService;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.features.registration', true);
    Config::set('synapps.auth.login_credential', 'email');
    Notification::fake();
    $this->identity = (new SocialiteUser)->setRaw(['email_verified' => true])
        ->map(['id' => 'g-1', 'name' => 'Jane', 'email' => 'jane@example.com']);
});

/** The one notice sent to the user, after checking it says connected or disconnected. */
function assertSocialNotice(User $user, bool $connected): void
{
    Notification::assertSentToTimes($user, SocialAccountChanged::class, 1);
    Notification::assertSentTo($user, SocialAccountChanged::class, function (SocialAccountChanged $notice) use ($user, $connected) {
        $mail = $notice->toMail($user);
        $key = $connected ? 'connected' : 'disconnected';

        return $notice->connected === $connected
            && $mail->subject === __("synauth::social.mail.{$key}.subject", ['app' => config('synapps.apps.app_name', config('app.name'))])
            && $mail->actionUrl === route('auth.profile.security')
            && str_contains(implode(' ', $mail->introLines), 'Google');
    });
}

it('emails the user once when a provider is connected', function () {
    $user = User::factory()->create();

    app(SocialLoginService::class)->link($user, 'google', $this->identity);
    app(SocialLoginService::class)->link($user, 'google', $this->identity);

    assertSocialNotice($user, true);
});

it('emails the user when signing in links the account by email', function () {
    $user = User::factory()->create(['email' => 'jane@example.com', 'email_verified_at' => now()]);

    app(SocialLoginService::class)->resolve('google', $this->identity);

    assertSocialNotice($user, true);
});

it('sends nothing for an account that social sign-up has just created', function () {
    app(SocialLoginService::class)->resolve('google', $this->identity);

    Notification::assertNothingSent();
});

it('emails the user when a provider is disconnected', function () {
    $user = User::factory()->create(['password' => Hash::make('secret-pass')]);
    $account = SocialAccount::create(['user_id' => $user->id, 'provider' => 'google', 'provider_user_id' => 'g-1']);

    Livewire::actingAs($user)->test(SocialAccounts::class)
        ->set('password', 'secret-pass')
        ->call('disconnect', $account->delete_token);

    assertSocialNotice($user, false);
});

it('connects even when the mail cannot be sent', function () {
    $user = User::factory()->create();
    Notification::swap(Mockery::mock(Dispatcher::class, function ($mock) {
        $mock->shouldReceive('send')->andThrow(new RuntimeException('smtp down'));
    }));

    expect(app(SocialLoginService::class)->link($user, 'google', $this->identity))->toBeTrue()
        ->and(SocialAccount::where('user_id', $user->id)->exists())->toBeTrue();
});
