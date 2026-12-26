<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\AbstractUser;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Throwable;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\SocialAccount;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Notifications\SocialAccountChanged;

/**
 * Social sign-in through Laravel Socialite (auth.json features.social_login, social.*).
 */
class SocialLoginService
{
    /**
     * Supported providers. `driver` is Socialite's name. `verified` says how the provider proves the
     * email belongs to the account: a raw profile field, `true` when Socialite only ever returns a
     * verified address, or null when it can't be trusted (connect from the profile page only).
     */
    public const array PROVIDERS = [
        'google' => ['label' => 'Google', 'driver' => 'google', 'verified' => 'email_verified'],
        // Socialite's GitHub driver replaces the email with the primary *verified* one, or null
        'github' => ['label' => 'GitHub', 'driver' => 'github', 'verified' => true],
        'gitlab' => ['label' => 'GitLab', 'driver' => 'gitlab', 'verified' => 'confirmed_at'],
        'linkedin' => ['label' => 'LinkedIn', 'driver' => 'linkedin-openid', 'verified' => 'email_verified'],
        'slack' => ['label' => 'Slack', 'driver' => 'slack-openid', 'verified' => 'email_verified'],
        'facebook' => ['label' => 'Facebook', 'driver' => 'facebook', 'verified' => null],
        'x' => ['label' => 'X', 'driver' => 'x', 'verified' => null],
        'bitbucket' => ['label' => 'Bitbucket', 'driver' => 'bitbucket', 'verified' => null],
    ];

    /**
     * The providers offered to users: feature on, selected, and both credentials set.
     *
     * @return array<string, array{label: string, driver: string, verified: string|bool|null}>
     */
    public function providers(): array
    {
        if (! config('synapps.auth.features.social_login', false)) {
            return [];
        }

        return array_filter(
            self::PROVIDERS,
            fn (string $key): bool => in_array($key, (array) config('synapps.auth.social.providers', []), true)
                && filled(config("synapps.auth.social.credentials.{$key}.client_id"))
                && filled(config("synapps.auth.social.credentials.{$key}.client_secret")),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * The Socialite driver for an offered provider, configured from auth.json.
     */
    public function driver(string $provider): Provider
    {
        $driver = self::PROVIDERS[$provider]['driver'];

        config(["services.{$driver}" => [
            'client_id' => config("synapps.auth.social.credentials.{$provider}.client_id"),
            'client_secret' => config("synapps.auth.social.credentials.{$provider}.client_secret"),
            'redirect' => route('auth.social.callback', $provider),
        ]]);

        return Socialite::driver($driver);
    }

    /**
     * The lower-cased email, only if the provider proves the account owns it.
     */
    public function verifiedEmail(string $provider, SocialiteUser $social): ?string
    {
        $proof = self::PROVIDERS[$provider]['verified'] ?? null;
        $email = $social->getEmail();

        if ($proof === null || blank($email)) {
            return null;
        }

        if (is_string($proof)) {
            $value = $social instanceof AbstractUser ? ($social->getRaw()[$proof] ?? null) : null;
            // a flag (true / "true") or a confirmation timestamp; never the string "false"
            if (blank($value) || in_array($value, [false, 0, '0', 'false'], true)) {
                return null;
            }
        }

        return Str::lower((string) $email);
    }

    /**
     * The user a provider identity signs in as, linking or creating the account when allowed.
     *
     * @return array{user: User|null, error: string|null}
     */
    public function resolve(string $provider, SocialiteUser $social): array
    {
        $account = SocialAccount::query()
            ->where('provider', $provider)
            ->where('provider_user_id', (string) $social->getId())
            ->first();

        if ($account) {
            // null when the user is soft-deleted
            $user = $account->user()->first();

            return $user && ! $user->isApiUser() ? $this->found($user) : $this->failed('refused');
        }

        $email = $this->verifiedEmail($provider, $social);

        if ($email === null) {
            return $this->failed('email_unverified');
        }

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if ($user) {
            if ($user->isApiUser()) {
                return $this->failed('refused');
            }

            // An unverified local account may have been registered by someone who doesn't own the
            // address; linking it would leave their password working on the real owner's account.
            if (! $user->hasVerifiedEmail() || ! $this->link($user, $provider, $social)) {
                return $this->failed('link_required');
            }

            return $this->found($user);
        }

        if (! config('synapps.auth.features.registration', true)) {
            return $this->failed('no_account');
        }

        return $this->found($this->createUser($provider, $social, $email));
    }

    /**
     * Connect a provider identity to a user. False when the identity is someone else's, or the
     * user already has a different one from this provider. $notify is off only for an account
     * social sign-up has just created, which has nothing to be warned about.
     */
    public function link(User $user, string $provider, SocialiteUser $social, bool $notify = true): bool
    {
        $providerUserId = (string) $social->getId();

        $existing = SocialAccount::query()
            ->where('provider', $provider)
            ->where(fn ($query) => $query->where('provider_user_id', $providerUserId)->orWhere('user_id', $user->id))
            ->get();

        if ($existing->isNotEmpty()) {
            return $existing->count() === 1
                && $existing[0]->user_id === $user->id
                && $existing[0]->provider_user_id === $providerUserId;
        }

        SocialAccount::create(['user_id' => $user->id, 'provider' => $provider, 'provider_user_id' => $providerUserId]);

        app(AuthService::class)->logActivity($user->id, 'social.linked', self::PROVIDERS[$provider]['label'].' account connected');

        if ($notify) {
            $this->sendNotice($user, self::PROVIDERS[$provider]['label'], connected: true);
        }

        return true;
    }

    /**
     * Email the user; a mail failure is reported but never undoes the change.
     */
    public function sendNotice(User $user, string $providerLabel, bool $connected): void
    {
        try {
            $user->notify(new SocialAccountChanged($providerLabel, $connected, request()->ip(), request()->userAgent()));
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function createUser(string $provider, SocialiteUser $social, string $email): User
    {
        return DB::transaction(function () use ($provider, $social, $email): User {
            $data = [
                'name' => Str::limit($social->getName() ?: Str::before($email, '@'), 250, ''),
                'email' => $email,
                // never shown to anyone: "forgot password" is how this user gets one
                'password' => Hash::make(Str::random(64)),
            ];

            if (in_array(config('synapps.auth.login_credential', 'email'), ['username', 'both'], true)) {
                $data['username'] = $this->freeUsername(Str::before($email, '@'));
            }

            $user = User::create($data);
            // password_changed_at stays empty, so password expiry never applies to a random password
            $user->forceFill(['email_verified_at' => now(), 'password_changed_at' => null])->saveQuietly();

            if ($role = Role::where('slug', 'user')->first()) {
                $user->roles()->attach($role);
            }

            app(AuthService::class)->logActivity($user->id, 'register', 'User registered through '.self::PROVIDERS[$provider]['label']);
            $this->link($user, $provider, $social, notify: false);

            return $user;
        });
    }

    private function freeUsername(string $from): string
    {
        $max = (int) config('synapps.auth.username.max_length', 20);
        $min = (int) config('synapps.auth.username.min_length', 3);
        $pattern = '/'.str_replace('/', '\/', (string) config('synapps.auth.username.pattern', '^[a-zA-Z0-9._-]+$')).'/';

        $base = (string) preg_replace('/[^a-z0-9._-]+/', '', Str::lower($from));

        // ponytail: a custom pattern the email can't satisfy falls back to "user" + digits
        if (strlen($base) < $min || preg_match($pattern, substr($base, 0, $max)) !== 1) {
            $base = 'user';
        }

        $username = substr($base, 0, $max);

        for ($suffix = 1; User::withTrashed()->byUsername($username)->exists(); $suffix++) {
            $username = substr($base, 0, $max - strlen((string) $suffix)).$suffix;
        }

        return $username;
    }

    /**
     * @return array{user: User, error: null}
     */
    private function found(User $user): array
    {
        return ['user' => $user, 'error' => null];
    }

    /**
     * @return array{user: null, error: string}
     */
    private function failed(string $error): array
    {
        return ['user' => null, 'error' => $error];
    }
}
