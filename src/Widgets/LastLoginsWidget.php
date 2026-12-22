<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Widgets;

use VmEngine\Synapse\Dashboard\ListWidget;
use VmEngine\SynAuth\Models\LoginAttempt;

/** Dashboard list: the newest login attempts with who, from where, and whether they succeeded. */
final class LastLoginsWidget extends ListWidget
{
    private const LIMIT = 8;

    public function label(): string
    {
        return __('synauth::widgets.last_logins');
    }

    public function acl(): string
    {
        return 'auth.login_attempts.read';
    }

    public function order(): int
    {
        return 20;
    }

    public function emptyText(): string
    {
        return __('synauth::widgets.no_logins');
    }

    public function rows(): array
    {
        return array_values(LoginAttempt::query()
            ->with('user:id,name')
            ->latest('attempted_at')
            ->latest('id')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (LoginAttempt $attempt): array => [
                'title' => (string) ($attempt->user->name ?? $attempt->email),
                'subtitle' => trim($attempt->ip_address.' · '.$attempt->attempted_at?->diffForHumans(), ' ·'),
                'badge' => (string) __($attempt->successful ? 'synauth::widgets.success' : 'synauth::widgets.failed'),
            ])
            ->all());
    }
}
