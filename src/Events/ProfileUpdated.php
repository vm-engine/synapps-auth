<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Events;

use Illuminate\Foundation\Events\Dispatchable;
use VmEngine\SynAuth\Models\User;

/**
 * ProfileUpdated Event
 *
 * Fired after a user's profile has been updated.
 *
 * @package VmEngine\SynAuth\Events
 */
class ProfileUpdated
{
    use Dispatchable;

    /**
     * The user whose profile was updated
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
