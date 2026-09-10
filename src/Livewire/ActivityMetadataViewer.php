<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Services\OtpProtectionService;
use VmEngine\SynAuth\Traits\WithOtpProtection;

/**
 * Shared, OTP-gated viewer for a UserActivity's encrypted before/after
 * metadata. Embedded once per page (backend activity log viewer and the
 * profile activity log), alongside <livewire:synauth-otp-verify-action />.
 */
class ActivityMetadataViewer extends Component
{
    use WithOtpProtection;

    public ?int $activityId = null;

    /** @var array<string, mixed>|null */
    public ?array $before = null;

    /** @var array<string, mixed>|null */
    public ?array $after = null;

    #[On('view-activity-metadata')]
    public function open(int $activityId): void
    {
        $activity = UserActivity::find($activityId);

        if (! $activity || $activity->metadata === null || ! $this->canView($activity)) {
            return;
        }

        $this->activityId = $activityId;
        $service = app(OtpProtectionService::class);

        if ($service->isPurposeVerified('view-activity-metadata', $service->getDefaultRememberMinutes())) {
            $this->reveal($activity);

            return;
        }

        $this->requireOtp('view-activity-metadata');
    }

    #[On('otp-verified')]
    public function handleOtpVerified(string $token, string $purpose): void
    {
        if ($purpose !== 'view-activity-metadata' || $this->activityId === null) {
            return;
        }

        if (! $this->validateOtpToken($token)) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::otp_protect.invalid_code'),
            ]);

            return;
        }

        app(OtpProtectionService::class)->markPurposeVerified('view-activity-metadata');

        $activity = UserActivity::find($this->activityId);

        if ($activity) {
            $this->reveal($activity);
        }
    }

    protected function canView(UserActivity $activity): bool
    {
        /** @var User $user */
        $user = Auth::user();

        return $user->can('auth.activity_log.read') || $activity->user_id === $user->id;
    }

    protected function reveal(UserActivity $activity): void
    {
        $this->before = $activity->metadata['before'] ?? null;
        $this->after = $activity->metadata['after'] ?? null;

        $this->dispatch('open-modal-activity-metadata-viewer');
    }

    public function render(): View
    {
        return view('synauth::livewire.activity-metadata-viewer');
    }
}
