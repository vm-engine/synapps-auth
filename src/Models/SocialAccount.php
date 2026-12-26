<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use VmEngine\Synapse\Traits\WithDeleteToken;

/**
 * A provider identity that may sign in as a user.
 *
 * @property int $id
 * @property int $user_id
 * @property string $provider
 * @property string $provider_user_id
 * @property Carbon|null $created_at
 */
class SocialAccount extends Model
{
    use WithDeleteToken;

    protected $fillable = ['user_id', 'provider', 'provider_user_id'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
