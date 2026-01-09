<?php

namespace VmEngine\SynAuth\Traits;

use Illuminate\Support\Facades\Auth;

trait HasCreator
{
    protected static function bootHasCreator(): void
    {
        static::creating(function ($model) {
            if (Auth::check()) {
                $model->created_by = Auth::id();
            }
        });
    }
}
