<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use VmEngine\SynAuth\Services\AuthService;

#[Layout('synauth::layouts.guest')]
class ForgotPassword extends Component
{
    public string $credential = '';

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
        $mode = config('synapps.auth.login_credential', 'email');

        $rules = [
            'credential' => $this->getCredentialValidationRules($mode),
        ];

        $this->validate($rules);

        $this->successMessage = null;
        $this->errorMessage = null;

        $result = $authService->sendResetLink($this->credential);

        if ($result['success']) {
            $this->successMessage = $result['message'];
            $this->credential = '';
        } else {
            $this->errorMessage = $result['message'];
        }
    }

    /**
     * Get validation rules for credential field based on mode.
     */
    protected function getCredentialValidationRules(string $mode): array
    {
        switch ($mode) {
            case 'username':
            case 'both':
                return ['required', 'string', 'max:255'];
            case 'email':
            default:
                return ['required', 'string', 'email', 'max:255'];
        }
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        if (view()->exists('synapps::components.layout.forgot-password')) {
            return view('synapps::components.layout.forgot-password')
                ->title(page_title(__('synauth::auth.password_reset.request_title')));
        }

        return view('synauth::livewire.forgot-password')
            ->title(page_title(__('synauth::auth.password_reset.request_title')));
    }
}
