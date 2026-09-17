<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Traits;

trait NeedsGuestLayout
{
    public function layoutView(): string
    {
        $themeLayout = theme_service()->resolveThemeLayout('guest');

        if (view()->exists($themeLayout)) {
            return $themeLayout;
        }

        if (view()->exists('synapps::layouts.guest')) {
            return 'synapps::layouts.guest';
        }

        return 'synauth::layouts.guest';
    }
}
