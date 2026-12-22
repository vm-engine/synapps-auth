<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Widgets;

use VmEngine\Synapse\Dashboard\ListWidget;
use VmEngine\SynAuth\Models\UserActivity;

/** Dashboard list: the newest activity-log entries (user, action, time). */
final class LastActivityWidget extends ListWidget
{
    private const LIMIT = 8;

    public function label(): string
    {
        return __('synauth::widgets.last_activity');
    }

    public function acl(): string
    {
        return 'auth.activity_log.read';
    }

    public function order(): int
    {
        return 30;
    }

    public function emptyText(): string
    {
        return __('synauth::widgets.no_activity');
    }

    public function rows(): array
    {
        return array_values(UserActivity::query()
            ->with('user:id,name')
            ->latest()
            ->latest('id')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (UserActivity $activity): array => [
                'title' => ($activity->user->name ?? __('synauth::activity.system')).' · '.UserActivity::label('actions', $activity->action),
                'subtitle' => (string) $activity->created_at?->diffForHumans(),
            ])
            ->all());
    }
}
