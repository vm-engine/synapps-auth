<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use VmEngine\SynAuth\Services\AuthService;

#[Layout('synauth::layouts.guest')]
#[Title('Forgot Password')]
class ForgotPassword extends Component
{
    public string $email = '';

    public ?string $successMessage = null;

    public ?string $errorMessage = null;

    public function mount(): void
    {
        // Redirect if already authenticated
        if (auth()->check()) {
            $this->redirectRoute(backend_route(config('synapps.auth.routes.after_login'), nameOnly: true), navigate: true);
        }
    }

    /**
     * Send password reset link.
     */
    public function sendResetLink(AuthService $authService): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $this->successMessage = null;
        $this->errorMessage = null;

        $result = $authService->sendResetLink($this->email);

        if ($result['success']) {
            $this->successMessage = $result['message'];
            $this->email = '';
        } else {
            $this->errorMessage = $result['message'];
        }
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        if (view()->exists('synapps::components.layout.forgot-password')) {
            return view('synapps::components.layout.forgot-password');
        }

        return view('synauth::livewire.forgot-password');
    }
}
