<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Profile;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\TwoFactorService;
use VmEngine\SynAuth\Services\UserService;

class Security extends Component
{
    // Password Change
    public string $newPassword = '';

    public string $newPassword_confirmation = '';

    public string $passwordOtp = '';

    public bool $passwordOtpSent = false;

    // Two-Factor Authentication
    public bool $twoFactorEnabled = false;

    public bool $twoFactorRequired = false;

    public string $twoFactorOtp = '';

    public bool $twoFactorOtpSent = false;

    public function mount(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $this->twoFactorEnabled = $user->two_factor_enabled;
        $this->twoFactorRequired = $user->isDev();
    }

    // ============================================
    // PASSWORD CHANGE METHODS
    // ============================================

    /**
     * Send OTP for password change.
     */
    public function sendPasswordOtp(TwoFactorService $twoFactorService): void
    {
        /** @var User $user */
        $user = Auth::user();

        try {
            $twoFactorService->generateAndSendOTP($user->email);

            $this->passwordOtpSent = true;

            session()->flash('password_otp_sent', __('synauth::profile.password.otp_sent'));
        } catch (\Exception $e) {
            $this->addError('passwordOtp', __('synauth::profile.password.otp_failed'));
        }
    }

    /**
     * Update password with OTP verification.
     */
    public function updatePassword(UserService $userService): void
    {
        $this->validate([
            'newPassword' => [
                'required',
                'string',
                'confirmed',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
            'passwordOtp' => ['required', 'digits:6'],
        ]);

        /** @var User $user */
        $user = Auth::user();

        try {
            $result = $userService->updatePassword($user, $this->newPassword, $this->passwordOtp);

            if ($result) {
                session()->flash('success', __('synauth::profile.password.updated'));

                // Reset form
                $this->reset(['newPassword', 'newPassword_confirmation', 'passwordOtp', 'passwordOtpSent']);
            } else {
                $this->addError('passwordOtp', __('synauth::profile.password.invalid_otp'));
            }
        } catch (\Exception $e) {
            $this->addError('password', __('synauth::profile.password.update_failed'));
        }
    }

    // ============================================
    // TWO-FACTOR AUTHENTICATION METHODS
    // ============================================

    /**
     * Show enable 2FA modal.
     */
    public function showEnable2faModal(): void
    {
        $this->reset(['twoFactorOtp', 'twoFactorOtpSent']);
        $this->dispatch('open-modal-enable-2fa');
    }

    /**
     * Show disable 2FA modal.
     */
    public function showDisable2faModal(): void
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->isDev()) {
            session()->flash('error', __('synauth::profile.2fa.disable_dev_warning'));

            return;
        }

        $this->reset(['twoFactorOtp', 'twoFactorOtpSent']);
        $this->dispatch('open-modal-disable-2fa');
    }

    /**
     * Cancel 2FA modals.
     */
    public function cancel2faModal(): void
    {
        $this->reset(['twoFactorOtp', 'twoFactorOtpSent']);
    }

    /**
     * Send OTP for 2FA enable/disable.
     */
    public function send2faOtp(TwoFactorService $twoFactorService): void
    {
        /** @var User $user */
        $user = Auth::user();

        try {
            $twoFactorService->generateAndSendOTP($user->email);

            $this->twoFactorOtpSent = true;

            session()->flash('2fa_otp_sent', __('synauth::profile.password.otp_sent'));
        } catch (\Exception $e) {
            $this->addError('twoFactorOtp', __('synauth::profile.password.otp_failed'));
        }
    }

    /**
     * Enable two-factor authentication.
     */
    public function enable2fa(UserService $userService): void
    {
        $this->validate([
            'twoFactorOtp' => ['required', 'digits:6'],
        ]);

        /** @var User $user */
        $user = Auth::user();

        try {
            $result = $userService->enableTwoFactor($user, $this->twoFactorOtp);

            if ($result) {
                session()->flash('success', __('synauth::profile.2fa.enable_success'));

                $this->dispatch('close-modal-enable-2fa');
                $this->twoFactorEnabled = true;
                $this->reset(['twoFactorOtp', 'twoFactorOtpSent']);
            } else {
                $this->addError('twoFactorOtp', __('synauth::profile.password.invalid_otp'));
            }
        } catch (\Exception $e) {
            $this->addError('twoFactorOtp', __('synauth::profile.2fa.enable_failed'));
        }
    }

    /**
     * Disable two-factor authentication.
     */
    public function disable2fa(UserService $userService): void
    {
        $this->validate([
            'twoFactorOtp' => ['required', 'digits:6'],
        ]);

        /** @var User $user */
        $user = Auth::user();

        try {
            $result = $userService->disableTwoFactor($user, $this->twoFactorOtp);

            if ($result) {
                session()->flash('success', __('synauth::profile.2fa.disable_success'));

                $this->dispatch('close-modal-disable-2fa');
                $this->twoFactorEnabled = false;
                $this->reset(['twoFactorOtp', 'twoFactorOtpSent']);
            } else {
                $this->addError('twoFactorOtp', __('synauth::profile.password.invalid_otp'));
            }
        } catch (\Exception $e) {
            $this->addError('twoFactorOtp', __('synauth::profile.2fa.disable_failed'));
        }
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('synauth::livewire.profile.security')
            ->title(page_title(__('synauth::profile.security')));
    }
}
