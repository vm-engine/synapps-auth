<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use VmEngine\SynAuth\Models\User;

/**
 * Security notice: a social provider was connected to, or disconnected from, the account.
 */
class SocialAccountChanged extends Notification
{
    public function __construct(
        public string $providerLabel,
        public bool $connected,
        public ?string $ipAddress,
        public ?string $userAgent,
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
        $key = 'synauth::social.mail.'.($this->connected ? 'connected' : 'disconnected');

        return (new MailMessage)
            ->subject(__($key.'.subject', ['app' => $brand]))
            ->greeting(__('synauth::social.mail.greeting', ['name' => $notifiable->name]))
            ->line(__($key.'.intro', ['provider' => $this->providerLabel]))
            ->line(__('synauth::social.mail.details', [
                'time' => now()->toDayDateTimeString(),
                'ip' => $this->ipAddress ?? '-',
                'browser' => $this->userAgent ?? '-',
            ]))
            ->action(__('synauth::social.mail.action'), route('auth.profile.security'))
            ->line(__($key.'.warning'));
    }
}
