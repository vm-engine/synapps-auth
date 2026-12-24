<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use VmEngine\SynAuth\Models\User;

class SendOtpCode extends Notification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $code,
        public int $expiryMinutes,
        public bool $forLogin = true,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(User $notifiable): MailMessage
    {
        $brand = config('synapps.apps.app_name', config('app.name'));

        return (new MailMessage)
            ->subject($this->forLogin ? __('synauth::auth.email.otp_login_subject') : __('synauth::auth.email.otp_subject'))
            ->greeting(__('synauth::auth.email.otp_greeting', ['name' => $notifiable->name]))
            ->line($this->forLogin
                ? __('synauth::auth.email.otp_login_intro')
                : __('synauth::auth.email.otp_intro'))
            ->line(__('synauth::auth.email.otp_code_line'))
            ->line('**'.$this->code.'**')
            ->line(__('synauth::auth.email.otp_expiry', ['minutes' => $this->expiryMinutes]))
            ->line($this->forLogin
                ? __('synauth::auth.email.otp_login_ignore')
                : __('synauth::auth.email.otp_ignore'))
            ->salutation(__('synauth::auth.email.otp_salutation').'<br>'.$brand);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'code' => $this->code,
            'expires_at' => now()->addMinutes($this->expiryMinutes),
        ];
    }
}
