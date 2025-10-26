<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire;

use Livewire\Component;
use VmEngine\SynAuth\Services\AuthService;

class Logout extends Component
{
    /**
     * Log the user out.
     */
    public function logout(AuthService $authService): void
    {
        $authService->logout();

        session()->flash('success', 'You have been logged out successfully.');

        $this->redirect(config('synapps.auth.redirect_after_logout', '/login'), navigate: true);
    }

    /**
     * Render the component.
     */
    public function render(): string
    {
        return <<<'HTML'
        <button wire:click="logout" {{ $attributes->merge(['class' => 'text-gray-700 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white']) }}>
            Logout
        </button>
        HTML;
    }
}
