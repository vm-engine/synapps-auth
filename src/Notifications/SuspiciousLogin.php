<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use VmEngine\SynAuth\Models\User;

/**
 * Security notice: a sign-in from a new device or location.
 */
class SuspiciousLogin extends Notification
{
    public function __construct(
        public ?string $ipAddress,
        public ?string $countryCode,
        public ?string $userAgent,
        public int $attemptId,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $brand = (string) config('synapps.apps.app_name', config('app.name'));

        return (new MailMessage)
            ->subject(__('synauth::suspicious_login.subject', ['app' => $brand]))
            ->greeting(__('synauth::suspicious_login.greeting', ['name' => $notifiable->name]))
            ->line(__('synauth::suspicious_login.intro'))
            ->line(__('synauth::suspicious_login.details', [
                'time' => now()->isoFormat('llll'),
                'ip' => $this->ipAddress ?? '-',
                'country' => $this->countryCode ?? '-',
                'browser' => $this->userAgent ?? '-',
            ]))
            ->action(__('synauth::suspicious_login.action'), URL::temporarySignedRoute('auth.login.report', now()->addDays(7), ['attempt' => $this->attemptId]))
            ->line(__('synauth::suspicious_login.warning'));
    }
}
