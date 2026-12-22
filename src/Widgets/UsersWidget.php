<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Widgets;

use VmEngine\Synapse\Dashboard\StatWidget;
use VmEngine\SynAuth\Models\User;

/** Dashboard tile: back-office (non-API) user count, with how many have a verified email. */
final class UsersWidget extends StatWidget
{
    public function label(): string
    {
        return __('synauth::widgets.users');
    }

    public function icon(): string
    {
        return 'ph ph-users';
    }

    public function color(): string
    {
        return 'blue';
    }

    public function acl(): string
    {
        return 'auth.users.read';
    }

    public function order(): int
    {
        return 10;
    }

    public function href(): string
    {
        return backend_route('auth.users.index', absolute: false);
    }

    /** @return array{total: int, verified: int} */
    private function counts(): array
    {
        $row = User::query()->regularUsers()
            ->selectRaw('COUNT(*) as total, COUNT(email_verified_at) as verified')
            ->toBase()
            ->first();

        return ['total' => (int) ($row->total ?? 0), 'verified' => (int) ($row->verified ?? 0)];
    }

    public function value(): int
    {
        return $this->counts()['total'];
    }

    public function sublabel(): string
    {
        return __('synauth::widgets.users_verified', ['count' => number_format($this->counts()['verified'])]);
    }
}
