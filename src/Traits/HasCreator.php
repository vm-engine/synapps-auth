<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Traits;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use VmEngine\SynAuth\Models\User;

trait HasCreator
{
    protected static function bootHasCreator(): void
    {
        static::creating(function ($model) {
            if (Auth::check() && ! $model->created_by) {
                $model->created_by = Auth::id();
            }
        });
    }

    /**
     * Get the user who created this model.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        /** @var class-string<User> $userModel */
        $userModel = config('auth.providers.users.model');

        return $this->belongsTo($userModel, 'created_by');
    }
}
