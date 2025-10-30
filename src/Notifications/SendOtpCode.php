<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SendOtpCode extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $code,
        public int $expiryMinutes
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
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Two-Factor Authentication Code')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('You have requested to log in to your account.')
            ->line('Your verification code is:')
            ->line('**'.$this->code.'**')
            ->line("This code will expire in {$this->expiryMinutes} minutes.")
            ->line('If you did not attempt to log in, please ignore this email and ensure your account is secure.')
            ->salutation('Thank you,<br>'.config('app.name'));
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
