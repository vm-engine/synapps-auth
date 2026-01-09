<?php

namespace VmEngine\SynAuth\Traits;

use Illuminate\Support\Facades\Auth;

trait HasUpdater
{
    protected static function bootHasUpdater(): void
    {
        static::updating(function ($model) {
            if (Auth::check()) {
                $model->updated_by = Auth::id();
            }
        });
    }
}