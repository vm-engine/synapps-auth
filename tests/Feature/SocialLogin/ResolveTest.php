<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Laravel\Socialite\Two\User as SocialiteUser;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\SocialAccount;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\SocialLoginService;

uses(RefreshDatabase::class);

function socialProfile(array $raw = [], ?string $email = 'jane@example.com', string $id = 'g-1'): SocialiteUser
{
    return (new SocialiteUser)
        ->setRaw($raw + ['email_verified' => true])
        ->map(['id' => $id, 'name' => 'Jane Doe', 'email' => $email]);
}

beforeEach(function () {
    Config::set('synapps.auth.features.social_login', true);
    Config::set('synapps.auth.features.registration', true);
    Config::set('synapps.auth.login_credential', 'email');
    Config::set('synapps.auth.social', [
        'providers' => ['google', 'github', 'facebook'],
        'credentials' => [
            'google' => ['client_id' => 'id', 'client_secret' => 'secret'],
            'github' => ['client_id' => 'id', 'client_secret' => null],
            'facebook' => ['client_id' => 'id', 'client_secret' => 'secret'],
        ],
    ]);
    Role::factory()->create(['slug' => 'user', 'name' => 'User']);
    $this->service = app(SocialLoginService::class);
});

it('offers only selected providers that have both credentials', function () {
    expect(array_keys($this->service->providers()))->toBe(['google', 'facebook']);

    Config::set('synapps.auth.features.social_login', false);
    expect($this->service->providers())->toBe([]);
});

it('trusts an email only when the provider proves it', function (string $provider, array $raw, ?string $expected) {
    expect($this->service->verifiedEmail($provider, socialProfile($raw, 'Jane@Example.com')))->toBe($expected);
})->with([
    'google verified' => ['google', ['email_verified' => true], 'jane@example.com'],
    'google unverified' => ['google', ['email_verified' => false], null],
    'string false' => ['linkedin', ['email_verified' => 'false'], null],
    'numeric zero' => ['slack', ['email_verified' => 0], null],
    'gitlab confirmed' => ['gitlab', ['confirmed_at' => '2020-01-01'], 'jane@example.com'],
    'gitlab unconfirmed' => ['gitlab', ['confirmed_at' => null], null],
    'github' => ['github', [], 'jane@example.com'],
    'facebook never' => ['facebook', ['email_verified' => true], null],
]);

it('creates a verified account with the user role and no password expiry', function () {
    $result = $this->service->resolve('google', socialProfile());

    $user = $result['user'];
    expect($result['error'])->toBeNull()
        ->and($user->email)->toBe('jane@example.com')
        ->and($user->name)->toBe('Jane Doe')
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->fresh()->password_changed_at)->toBeNull()
        ->and($user->roles->pluck('slug')->all())->toBe(['user'])
        ->and(SocialAccount::where('user_id', $user->id)->value('provider_user_id'))->toBe('g-1');
});

it('gives a new account a free username in username mode', function () {
    Config::set('synapps.auth.login_credential', 'both');
    User::factory()->create(['username' => 'jane']);

    $user = $this->service->resolve('google', socialProfile())['user'];

    expect($user->username)->toBe('jane1');
});

it('signs a linked account in again, whatever the email now says', function () {
    $user = User::factory()->create();
    SocialAccount::create(['user_id' => $user->id, 'provider' => 'google', 'provider_user_id' => 'g-1']);

    expect($this->service->resolve('google', socialProfile(['email_verified' => false]))['user']->is($user))->toBeTrue();
});

it('links a verified local account with the same email', function () {
    $user = User::factory()->create(['email' => 'Jane@example.com', 'email_verified_at' => now()]);

    expect($this->service->resolve('google', socialProfile())['user']->is($user))->toBeTrue()
        ->and(SocialAccount::where('user_id', $user->id)->exists())->toBeTrue()
        ->and(User::count())->toBe(1);
});

it('does not link an unverified local account, which someone else could have pre-registered', function () {
    User::factory()->create(['email' => 'jane@example.com', 'email_verified_at' => null]);

    $result = $this->service->resolve('google', socialProfile());

    expect($result)->toBe(['user' => null, 'error' => 'link_required'])
        ->and(SocialAccount::count())->toBe(0);
});

it('does not link a second identity of the same provider by email', function () {
    $user = User::factory()->create(['email' => 'jane@example.com', 'email_verified_at' => now()]);
    SocialAccount::create(['user_id' => $user->id, 'provider' => 'google', 'provider_user_id' => 'other']);

    expect($this->service->resolve('google', socialProfile())['error'])->toBe('link_required');
});

it('refuses an unverified email', function () {
    expect($this->service->resolve('google', socialProfile(['email_verified' => false]))['error'])->toBe('email_unverified')
        ->and(User::count())->toBe(0);
});

it('creates nothing when registration is off', function () {
    Config::set('synapps.auth.features.registration', false);

    expect($this->service->resolve('google', socialProfile())['error'])->toBe('no_account')
        ->and(User::count())->toBe(0);
});

it('refuses a deleted account and an API user', function (string $case) {
    $user = User::factory()->create(['email' => 'jane@example.com', 'email_verified_at' => now(), 'is_api_user' => $case === 'api']);
    SocialAccount::create(['user_id' => $user->id, 'provider' => 'google', 'provider_user_id' => 'g-1']);
    if ($case === 'deleted') {
        $user->delete();
    }

    expect($this->service->resolve('google', socialProfile()))->toBe(['user' => null, 'error' => 'refused'])
        ->and(User::count())->toBe($case === 'api' ? 1 : 0);
})->with(['deleted', 'api']);

it('will not link an identity that belongs to someone else', function () {
    [$owner, $other] = User::factory()->count(2)->create();

    expect($this->service->link($owner, 'google', socialProfile()))->toBeTrue()
        ->and($this->service->link($owner, 'google', socialProfile()))->toBeTrue()
        ->and($this->service->link($other, 'google', socialProfile()))->toBeFalse()
        ->and($this->service->link($owner, 'google', socialProfile([], 'jane@example.com', 'g-2')))->toBeFalse();
});
