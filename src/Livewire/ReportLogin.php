<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use VmEngine\SynAuth\Models\LoginAttempt;
use VmEngine\SynAuth\Services\SuspiciousLoginService;
use VmEngine\SynAuth\Traits\NeedsGuestLayout;

/**
 * "Not me" page for a sign-in named in the suspicious sign-in email. The route's signature is what
 * authorises it; the id is locked so a later request cannot point it at another sign-in.
 */
class ReportLogin extends Component
{
    use NeedsGuestLayout;

    #[Locked]
    public int $attempt;

    public bool $reported = false;

    public function mount(int $attempt): void
    {
        $this->attempt = $attempt;
        $this->reported = ! $this->loginAttempt()->successful;
    }

    public function report(SuspiciousLoginService $suspicious): void
    {
        $suspicious->report($this->loginAttempt());
        $this->reported = true;
    }

    public function loginAttempt(): LoginAttempt
    {
        return LoginAttempt::findOrFail($this->attempt);
    }

    public function render(): View
    {
        return view('synauth::livewire.report-login', ['login' => $this->loginAttempt()])
            ->layout($this->layoutView())
            ->title(__('synauth::suspicious_login.report.title'));
    }
}
