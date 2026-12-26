<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\RedirectResponse as ProviderRedirect;
use Throwable;
use VmEngine\SynAuth\Enums\LoginFailureReason;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\AuthService;
use VmEngine\SynAuth\Services\SocialLoginService;
use VmEngine\SynAuth\Traits\ResolvesAfterLoginRedirect;

class SocialLoginController
{
    use ResolvesAfterLoginRedirect;

    public function __construct(private SocialLoginService $social, private AuthService $auth) {}

    public function redirect(string $provider): ProviderRedirect
    {
        $this->abortUnlessOffered($provider);

        return $this->social->driver($provider)->redirect();
    }

    /**
     * One callback for both uses: signing in (guests) and connecting from the profile page.
     */
    public function callback(string $provider): RedirectResponse
    {
        $this->abortUnlessOffered($provider);

        // Set by the profile page after a password check; without it a signed-in visit links nothing
        $intent = session()->pull('synauth.social.link');
        $linking = Auth::check() && $intent === ['user_id' => Auth::id(), 'provider' => $provider];

        if (Auth::check() && ! $linking) {
            return redirect()->to($this->resolveAfterLoginRedirectUrl());
        }

        try {
            $identity = $this->social->driver($provider)->user();
        } catch (Throwable $exception) {
            Log::debug('Social sign-in failed', ['provider' => $provider, 'reason' => $exception->getMessage()]);

            return $linking
                ? redirect()->route('auth.profile.security')->with('error', __('synauth::social.errors.failed'))
                : $this->backToLogin(__('synauth::social.errors.failed'));
        }

        $label = SocialLoginService::PROVIDERS[$provider]['label'];

        if ($linking) {
            /** @var User $user */
            $user = Auth::user();

            return $this->social->link($user, $provider, $identity)
                ? redirect()->route('auth.profile.security')->with('success', __('synauth::social.profile.linked', ['provider' => $label]))
                : redirect()->route('auth.profile.security')->with('error', __('synauth::social.profile.taken', ['provider' => $label]));
        }

        ['user' => $user, 'error' => $error] = $this->social->resolve($provider, $identity);

        if ($user === null) {
            if (filled($identity->getEmail())) {
                $this->auth->recordFailedAttempt((string) $identity->getEmail(), LoginFailureReason::SocialLoginRefused->value);
            }

            return $this->backToLogin(__('synauth::social.errors.'.$error));
        }

        $result = $this->auth->loginWithSocial($user);

        if ($result['success']) {
            return redirect()->to($this->resolveAfterLoginRedirectUrl())->with('success', $result['message']);
        }

        if (! empty($result['requires_verification'])) {
            return redirect()->route('auth.verification.notice')->with('info', $result['message']);
        }

        if (! empty($result['requires_2fa'])) {
            session()->put('synauth.social.2fa', ['user_id' => $result['user_id'], 'method' => $result['two_factor_method']]);

            return redirect()->route('auth.login');
        }

        return $this->backToLogin((string) $result['message']);
    }

    private function abortUnlessOffered(string $provider): void
    {
        abort_unless(array_key_exists($provider, $this->social->providers()), 404);
    }

    private function backToLogin(string $message): RedirectResponse
    {
        session()->put('synauth.social.error', $message);

        return redirect()->route('auth.login');
    }
}
