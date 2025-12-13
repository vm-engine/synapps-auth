<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use VmEngine\SynAuth\Facades\SynAuthExtension;
use VmEngine\SynAuth\Rules\RecaptchaRule;
use VmEngine\SynAuth\Services\AuthService;
use VmEngine\SynAuth\Services\RecaptchaService;
use VmEngine\SynAuth\Traits\HasExtensibleProperties;

#[Layout('synauth::layouts.guest')]
#[Title('Register')]
class Register extends Component
{
    use HasExtensibleProperties;

    public string $name = '';

    public string $email = '';

    public string $username = '';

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
        $mode = config('synapps.auth.login_credential', 'email');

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

        // Add username validation if required by mode
        if (in_array($mode, ['username', 'both'], true)) {
            $rules['username'] = [
                'required',
                'string',
                new \VmEngine\SynAuth\Rules\UsernameRule(),
                'unique:users,username',
            ];
        }

        // Merge extension validation rules
        $extensionRules = SynAuthExtension::getValidationRules(static::class);
        $rules = array_merge($rules, $extensionRules);

        // Add reCAPTCHA validation if enabled
        if ($recaptchaService->isEnabledForPage('register')) {
            $rules['recaptchaToken'] = [
                'required',
                new RecaptchaRule($recaptchaService, 'register'),
            ];
        }

        // Get extension validation messages
        $messages = SynAuthExtension::getValidationMessages(static::class);

        $this->validate($rules, $messages);

        // Reset reCAPTCHA token after validation
        $this->recaptchaToken = '';

        $this->errorMessage = null;

        $data = [
            'name' => $this->name,
            'email' => $this->email,
            'password' => $this->password,
        ];

        // Add username if provided
        if (! empty($this->username)) {
            $data['username'] = $this->username;
        }

        // Merge extension data
        $data = array_merge($data, $this->getExtensionData());

        $result = $authService->register($data);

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
