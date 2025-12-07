<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use VmEngine\SynAuth\Rules\RecaptchaRule;
use VmEngine\SynAuth\Services\AuthService;
use VmEngine\SynAuth\Services\RecaptchaService;

#[Layout('synauth::layouts.guest')]
#[Title('Register')]
class Register extends Component
{
    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $showPassword = false;

    public ?string $errorMessage = null;

    public string $recaptchaToken = '';

    public function mount(): void
    {
        // Redirect if already authenticated
        if (auth()->check()) {
            $this->redirectRoute(backend_route(config('synapps.auth.routes.after_login'), nameOnly: true), navigate: true);
        }

        // Check if registration is enabled
        if (! config('synapps.auth.features.registration', true)) {
            abort(404);
        }
    }

    /**
     * Handle user registration.
     */
    public function register(AuthService $authService, RecaptchaService $recaptchaService): void
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
        ];

        // Add reCAPTCHA validation if enabled
        if ($recaptchaService->isEnabledForPage('register')) {
            $rules['recaptchaToken'] = [
                'required',
                new RecaptchaRule($recaptchaService, 'register'),
            ];
        }

        $this->validate($rules);

        // Reset reCAPTCHA token after validation
        $this->recaptchaToken = '';

        $this->errorMessage = null;

        $result = $authService->register([
            'name' => $this->name,
            'email' => $this->email,
            'password' => $this->password,
        ]);

        if ($result['success']) {
            session()->flash('success', $result['message']);

            // Redirect based on configuration
            if (
                ! config('synapps.auth.features.email_verification', true) &&
                config('synapps.auth.features.auto_login_after_registration', true)
            ) {
                $this->redirectRoute(backend_route(config('synapps.auth.routes.after_login'), nameOnly: true), navigate: true);
            } else {
                $this->redirectRoute('auth.login', navigate: true);
            }

            return;
        }

        // Handle errors
        $this->errorMessage = $result['message'];
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        if (view()->exists('synapps::components.layout.register')) {
            return view('synapps::components.layout.register');
        }

        return view('synauth::livewire.register');
    }
}
