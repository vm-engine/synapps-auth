<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use VmEngine\SynAuth\Services\AuthService;

#[Layout('synauth::layouts.guest')]
#[Title('Verify Email')]
class VerifyEmail extends Component
{
    public ?string $successMessage = null;

    public ?string $errorMessage = null;

    public bool $emailSent = false;

    public function mount(): void
    {
        // Redirect if not authenticated
        if (! auth()->check()) {
            $this->redirectRoute('auth.login', navigate: true);
        }

        // Redirect if email is already verified
        if (auth()->user()->hasVerifiedEmail()) {
            $this->redirectRoute(config('synapps.auth.routes.after_login'), navigate: true);
        }

        // Check if we should show the verification sent message
        if (session()->has('verification_sent')) {
            $this->successMessage = session('verification_sent');
            $this->emailSent = true;
        }
    }

    /**
     * Resend the email verification notification.
     */
    public function resendVerificationEmail(AuthService $authService): void
    {
        $this->successMessage = null;
        $this->errorMessage = null;

        $result = $authService->resendVerificationEmail(auth()->user()->email);

        if ($result['success']) {
            $this->successMessage = $result['message'];
            $this->emailSent = true;
        } else {
            $this->errorMessage = $result['message'];
        }
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('synauth::livewire.verify-email');
    }
}
