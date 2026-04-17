<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\OtpProtectionService;

class OtpChallenge extends Component
{
    public string $otpCode = '';

    public string $otpMethod = '';

    public bool $otpSent = false;

    public bool $showBackupCodeInput = false;

    public ?string $errorMessage = null;

    public ?string $successMessage = null;

    public ?string $intendedUrl = null;

    public ?string $backUrl = null;

    protected string $challengeLayout = 'guest';

    public function mount(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $service = app(OtpProtectionService::class);

        $this->otpMethod = $service->getUserOtpMethod($user);
        $this->intendedUrl = session('otp_protect.intended_url');
        $this->backUrl = session('otp_protect.back_url');
        $this->challengeLayout = session(
            'otp_protect.layout',
            $service->getDefaultChallengeLayout()
        );

        // If no intended URL, redirect to dashboard
        if (! $this->intendedUrl) {
            $this->redirect($this->defaultRedirectUrl());
        }
    }

    /**
     * Send OTP code via email.
     */
    public function sendOtp(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $service = app(OtpProtectionService::class);

        $result = $service->sendOtp($user);

        if ($result['success']) {
            $this->otpSent = true;
            $this->errorMessage = null;
            $this->successMessage = __('synauth::otp_protect.otp_sent');
        } else {
            $this->errorMessage = __('synauth::otp_protect.send_failed');
        }
    }

    /**
     * Verify the OTP code and redirect to the intended URL.
     */
    public function verifyOtp(): void
    {
        $this->validate([
            'otpCode' => $this->showBackupCodeInput
                ? ['required', 'string', 'min:6']
                : ['required', 'string', 'size:6'],
        ]);

        /** @var User $user */
        $user = Auth::user();

        $service = app(OtpProtectionService::class);

        if (! $service->verifyOtp($user, $this->otpCode)) {
            $this->errorMessage = __('synauth::otp_protect.invalid_code');
            $this->successMessage = null;

            return;
        }

        // Mark route as verified in session
        $rememberMinutes = (int) session('otp_protect.remember_minutes', $service->getDefaultRememberMinutes());

        if ($rememberMinutes > 0) {
            // We need to reconstruct the request to get the route hash
            // Store with the intended URL's route hash
            $intendedUrl = session('otp_protect.intended_url');
            $routeHash = md5(parse_url($intendedUrl, PHP_URL_PATH) ?? '');
            session(['otp_verified_at.'.$routeHash => now()->timestamp]);
        }

        // Log activity
        $service->logActivity($user->id, 'otp_challenge_verified', 'OTP challenge verified for route access');

        // Clean up session
        session()->forget([
            'otp_protect.intended_url',
            'otp_protect.remember_minutes',
            'otp_protect.layout',
            'otp_protect.back_url',
        ]);

        // Redirect to intended URL
        $this->redirect($this->intendedUrl ?? $this->defaultRedirectUrl());
    }

    /**
     * Toggle between backup code and regular code input.
     */
    public function toggleBackupCodeInput(): void
    {
        $this->showBackupCodeInput = ! $this->showBackupCodeInput;
        $this->otpCode = '';
        $this->errorMessage = null;
    }

    /**
     * Go back to the previous page.
     */
    public function goBack(): void
    {
        $backUrl = $this->backUrl;

        // Clean up session
        session()->forget([
            'otp_protect.intended_url',
            'otp_protect.remember_minutes',
            'otp_protect.layout',
            'otp_protect.back_url',
        ]);

        $this->redirect($this->resolveBackUrl($backUrl));
    }

    /**
     * Resolve a safe back URL, falling back to the default dashboard when
     * the referer is missing, off-origin, or points at the challenge itself.
     */
    protected function resolveBackUrl(?string $backUrl): string
    {
        if ($backUrl && str_starts_with($backUrl, url('/'))) {
            $challengeUrl = route('auth.otp-challenge');

            if (rtrim($backUrl, '/') !== rtrim($challengeUrl, '/')) {
                return $backUrl;
            }
        }

        return $this->defaultRedirectUrl();
    }

    /**
     * Build the default redirect URL using the `backend_route()` helper so the
     * configured `after_login` route name resolves with the backend prefix.
     */
    protected function defaultRedirectUrl(): string
    {
        $routeName = config('synapps.auth.routes.after_login', 'home.dashboard');

        return backend_route($routeName);
    }

    public function render(): View
    {
        $layout = $this->challengeLayout;

        return view('synauth::livewire.otp-challenge')
            ->layout(theme_service()->resolveThemeLayout($layout))
            ->title(page_title(__('synauth::otp_protect.page_title')));
    }
}
