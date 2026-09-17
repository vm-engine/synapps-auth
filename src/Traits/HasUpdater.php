<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Traits;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait HasUpdater
{
    protected static function bootHasUpdater(): void
    {
        static::updating(function ($model) {
            if (Auth::check() && ! $model->updated_by) {
                $model->updated_by = Auth::id();
            }
        });
    }

    /**
     * Get the user who last updated this division.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'updated_by');
    }
}
