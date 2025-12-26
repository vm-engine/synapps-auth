<?php

namespace VmEngine\SynAuth\Traits;

trait HasUpdater
{
    protected static function bootHasUpdater(): void
    {
        static::updating(function ($model) {
            if (auth()->check()) {
                $model->updated_by = auth()->id();
            }
        });
    }
}
