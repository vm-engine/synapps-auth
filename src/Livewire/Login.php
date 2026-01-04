<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use VmEngine\SynAuth\Rules\RecaptchaRule;
use VmEngine\SynAuth\Services\AuthService;
use VmEngine\SynAuth\Services\RecaptchaService;

#[Layout('synauth::layouts.guest')]
class Login extends Component
{
    public string $credential = '';

    public string $password = '';

    public bool $remember = false;

    public bool $requires2FA = false;

    public ?int $pendingUserId = null;

    public string $twoFactorCode = '';

    public ?string $errorMessage = null;

    public ?int $attemptsRemaining = null;

    public ?string $resendMessage = null;

    public string $recaptchaToken = '';

    public function mount(): void
    {
        // Redirect if already authenticated
        if (auth()->check()) {
            $this->redirectRoute(backend_route(config('synapps.auth.routes.after_login'), nameOnly: true), navigate: true);
        }
    }

    /**
     * Attempt to log the user in.
     */
    public function login(AuthService $authService, RecaptchaService $recaptchaService): void
    {
        $mode = config('synapps.auth.login_credential', 'email');

        $rules = [
            'credential' => $this->getCredentialValidationRules($mode),
            'password' => ['required', 'string'],
        ];

        // Add reCAPTCHA validation if enabled
        $isRecaptchaEnabled = $recaptchaService->isEnabledForPage('login');
        if ($isRecaptchaEnabled) {
            $rules['recaptchaToken'] = [
                'required',
                new RecaptchaRule($recaptchaService, 'login'),
            ];
        }

        try {
            $this->validate($rules);
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Reset reCAPTCHA widget on validation failure (token was consumed by validation)
            if ($isRecaptchaEnabled) {
                $this->recaptchaToken = '';
                $this->dispatch('reset-recaptcha-login');
            }

            throw $e;
        }

        $this->errorMessage = null;
        $this->attemptsRemaining = null;

        $result = $authService->login($this->credential, $this->password, $this->remember);

        if ($result['success']) {
            session()->flash('success', $result['message']);
            $this->redirectRoute(backend_route(config('synapps.auth.routes.after_login'), nameOnly: true), navigate: true);

            return;
        }

        // Handle email verification requirement
        if (isset($result['requires_verification']) && $result['requires_verification']) {
            session()->flash('info', $result['message']);
            $this->redirectRoute('auth.verification.notice', navigate: true);

            return;
        }

        // Handle 2FA requirement - reset reCAPTCHA as token was consumed
        if (isset($result['requires_2fa']) && $result['requires_2fa']) {
            $this->requires2FA = true;
            $this->pendingUserId = $result['user_id'];

            // Reset reCAPTCHA since we're staying on page
            if ($isRecaptchaEnabled) {
                $this->recaptchaToken = '';
                $this->dispatch('reset-recaptcha-login');
            }

            return;
        }

        // Handle errors - reCAPTCHA token was consumed during validation, need new one
        $this->errorMessage = $result['message'];

        if (isset($result['attempts_remaining'])) {
            $this->attemptsRemaining = $result['attempts_remaining'];
        }

        // Clear password and reset reCAPTCHA (token was consumed)
        $this->password = '';
        $this->recaptchaToken = '';
        if ($isRecaptchaEnabled) {
            $this->dispatch('reset-recaptcha-login');
        }
    }

    /**
     * Verify 2FA code and complete login.
     */
    public function verify2FA(AuthService $authService): void
    {
        $this->validate([
            'twoFactorCode' => ['required', 'string', 'size:6'],
        ]);

        $this->errorMessage = null;

        $result = $authService->verify2FA($this->pendingUserId, $this->twoFactorCode, $this->remember);

        if ($result['success']) {
            session()->flash('success', $result['message']);
            $this->redirectRoute(backend_route(config('synapps.auth.routes.after_login'), nameOnly: true), navigate: true);

            return;
        }

        $this->errorMessage = $result['message'];
        $this->twoFactorCode = '';
    }

    /**
     * Resend OTP code.
     */
    public function resendOtp(AuthService $authService): void
    {
        $this->errorMessage = null;
        $this->resendMessage = null;

        if (! $this->pendingUserId) {
            $this->errorMessage = 'Session expired. Please log in again.';

            return;
        }

        $result = $authService->resendOtp($this->pendingUserId);

        if ($result['success']) {
            $this->resendMessage = $result['message'];
        } else {
            $this->errorMessage = $result['message'];
        }
    }

    /**
     * Cancel 2FA and go back to login.
     */
    public function cancel2FA(): void
    {
        $this->requires2FA = false;
        $this->pendingUserId = null;
        $this->twoFactorCode = '';
        $this->errorMessage = null;
        $this->resendMessage = null;
        $this->password = '';
    }

    /**
     * Get validation rules for credential field based on mode.
     */
    protected function getCredentialValidationRules(string $mode): array
    {
        switch ($mode) {
            case 'email':
                return ['required', 'string', 'email', 'max:255'];
            case 'username':
                return ['required', 'string', 'max:255'];
            case 'both':
                return ['required', 'string', 'max:255'];
            default:
                return ['required', 'string', 'email', 'max:255'];
        }
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        if (view()->exists('synapps::components.layout.login')) {
            return view('synapps::components.layout.login')
                ->title(page_title(__('synauth::auth.login.title')));
        }

        return view('synauth::livewire.login')
            ->title(page_title(__('synauth::auth.login.title')));
    }
}
