<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Login;
use VmEngine\SynAuth\Livewire\Profile\SocialAccounts;
use VmEngine\SynAuth\Livewire\Register;
use VmEngine\SynAuth\Models\SocialAccount;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.features.social_login', true);
    Config::set('synapps.auth.social', [
        'providers' => ['google'],
        'credentials' => ['google' => ['client_id' => 'id', 'client_secret' => 'secret']],
    ]);
    $this->user = User::factory()->create(['password' => Hash::make('secret-pass')]);
});

function socialAccountOf(User $user): SocialAccount
{
    return SocialAccount::create(['user_id' => $user->id, 'provider' => 'google', 'provider_user_id' => 'g-'.$user->id]);
}

it('shows the provider buttons on login and register only when the feature is on', function (string $component) {
    Livewire::test($component)
        ->assertSee(__('synauth::social.continue_with', ['provider' => 'Google']))
        ->assertSee(route('auth.social.redirect', 'google'));

    Config::set('synapps.auth.features.social_login', false);
    Livewire::test($component)->assertDontSee(__('synauth::social.continue_with', ['provider' => 'Google']));
})->with([Login::class, Register::class]);

it('connects only after the current password', function () {
    $this->actingAs($this->user);
    // Livewire's test request has no session store, which the real driver needs for its state
    $driver = Mockery::mock(Provider::class);
    $driver->shouldReceive('redirect')->once()->andReturn(redirect()->away('https://accounts.google.com/o/oauth2/auth'));
    Socialite::shouldReceive('driver')->with('google')->andReturn($driver);

    Livewire::test(SocialAccounts::class)
        ->set('password', 'wrong')
        ->call('connect', 'google')
        ->assertHasErrors('password')
        ->assertNoRedirect();
    expect(session('synauth.social.link'))->toBeNull();

    Livewire::test(SocialAccounts::class)
        ->set('password', 'secret-pass')
        ->call('connect', 'google')
        ->assertHasNoErrors()
        ->assertRedirectContains('accounts.google.com');
    expect(session('synauth.social.link'))->toBe(['user_id' => $this->user->id, 'provider' => 'google']);
});

it('disconnects with the password and a valid token', function () {
    $this->actingAs($this->user);
    $account = socialAccountOf($this->user);

    Livewire::test(SocialAccounts::class)->call('disconnect', $account->delete_token)->assertHasErrors('password');
    expect($account->fresh())->not->toBeNull();

    Livewire::test(SocialAccounts::class)->set('password', 'secret-pass')->call('disconnect', 'forged');
    expect($account->fresh())->not->toBeNull();

    Livewire::test(SocialAccounts::class)->set('password', 'secret-pass')->call('disconnect', $account->delete_token);
    expect($account->fresh())->toBeNull();
});

it('cannot disconnect someone else\'s account', function () {
    $this->actingAs($this->user);
    $other = socialAccountOf(User::factory()->create());

    Livewire::test(SocialAccounts::class)->set('password', 'secret-pass')->call('disconnect', $other->delete_token);

    expect($other->fresh())->not->toBeNull();
});
