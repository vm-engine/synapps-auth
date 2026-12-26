<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Profile;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;
use VmEngine\SynAuth\Models\SocialAccount;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\AuthService;
use VmEngine\SynAuth\Services\SocialLoginService;

/**
 * Connect and disconnect social providers on the security page. Both ask for the current password:
 * a connected provider is another way into the account.
 *
 * @property-read Collection<int, SocialAccount> $accounts
 */
class SocialAccounts extends Component
{
    public string $password = '';

    /**
     * Providers that can be connected, plus any still connected after being switched off.
     *
     * @return array<string, array{label: string, account: SocialAccount|null}>
     */
    #[Computed]
    public function providers(): array
    {
        $keys = array_merge(array_keys(app(SocialLoginService::class)->providers()), $this->accounts->pluck('provider')->all());

        return collect($keys)->unique()
            ->mapWithKeys(fn (string $key): array => [$key => [
                'label' => SocialLoginService::PROVIDERS[$key]['label'] ?? $key,
                'account' => $this->accounts->firstWhere('provider', $key),
            ]])
            ->all();
    }

    /**
     * @return Collection<int, SocialAccount>
     */
    #[Computed]
    public function accounts(): Collection
    {
        return SocialAccount::query()->where('user_id', Auth::id())->get();
    }

    public function connect(string $provider): void
    {
        $social = app(SocialLoginService::class);
        abort_unless(array_key_exists($provider, $social->providers()), 404);

        $this->confirmPassword();

        session()->put('synauth.social.link', ['user_id' => Auth::id(), 'provider' => $provider]);

        $this->redirect($social->driver($provider)->redirect()->getTargetUrl());
    }

    public function disconnect(string $token): void
    {
        $this->confirmPassword();

        $id = SocialAccount::validateDeleteToken($token);
        $account = $id === false ? null : $this->accounts->find((int) $id);

        if ($account === null) {
            $this->notify('danger', __('synauth::social.profile.invalid_token'));

            return;
        }

        $label = SocialLoginService::PROVIDERS[$account->provider]['label'] ?? $account->provider;
        $account->delete();

        app(AuthService::class)->logActivity((int) Auth::id(), 'social.unlinked', $label.' account disconnected', 'auth.profile', 'auth');

        /** @var User $user */
        $user = Auth::user();
        app(SocialLoginService::class)->sendNotice($user, $label, connected: false);

        unset($this->accounts, $this->providers);
        $this->reset('password');
        $this->dispatch('synapse-confirmed');
        $this->notify('success', __('synauth::social.profile.unlinked', ['provider' => $label]));
    }

    public function render(): View
    {
        return view('synauth::livewire.profile.social-accounts');
    }

    /**
     * @throws ValidationException
     */
    private function confirmPassword(): void
    {
        $key = 'synauth-social-password:'.Auth::id();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['password' => __('synauth::social.profile.throttled', ['seconds' => RateLimiter::availableIn($key)])]);
        }

        /** @var User $user */
        $user = Auth::user();

        if (! Hash::check($this->password, $user->password)) {
            RateLimiter::hit($key, 60);
            // the confirm dialog would otherwise sit on top of the field's error
            $this->dispatch('synapse-confirmed');

            throw ValidationException::withMessages(['password' => __('synauth::social.profile.wrong_password')]);
        }

        RateLimiter::clear($key);
    }

    private function notify(string $variant, string $message): void
    {
        $this->dispatch('notify', ['variant' => $variant, 'title' => __('synauth::social.profile.heading'), 'message' => $message]);
    }
}
