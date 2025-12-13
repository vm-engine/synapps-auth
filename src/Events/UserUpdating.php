<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Events;

use Illuminate\Foundation\Events\Dispatchable;
use VmEngine\SynAuth\Models\User;

/**
 * UserUpdating Event
 *
 * Fired before a user is updated.
 * Listeners can modify the data array by reference.
 *
 * @package VmEngine\SynAuth\Events
 */
class UserUpdating
{
    use Dispatchable;

    /**
     * The user being updated
     *
     * @var User
     */
    public User $user;

    /**
     * User data array (modifiable by reference)
     *
     * @var array
     */
    public array $data;

    /**
     * Create a new event instance.
     *
     * @param User $user
     * @param array $data User data (passed by reference)
     */
    public function __construct(User $user, array &$data)
    {
        $this->user = $user;
        $this->data = &$data;
    }
}
