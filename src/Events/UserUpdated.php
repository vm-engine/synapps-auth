<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Events;

use Illuminate\Foundation\Events\Dispatchable;
use VmEngine\SynAuth\Models\User;

/**
 * UserUpdated Event
 *
 * Fired after a user has been updated.
 *
 * @package VmEngine\SynAuth\Events
 */
class UserUpdated
{
    use Dispatchable;

    /**
     * The updated user
     *
     * @var User
     */
    public User $user;

    /**
     * Create a new event instance.
     *
     * @param User $user
     */
    public function __construct(User $user)
    {
        $this->user = $user;
    }
}
