<?php

namespace VmEngine\SynAuth\Traits;

trait NeedsGuestLayout
{
    public function layoutView(): string
    {
        if (view()->exists('synapps::layouts.guest')) {
            return 'synapps::layouts.guest';
        }

        return 'synauth::layouts.guest';
    }
}
