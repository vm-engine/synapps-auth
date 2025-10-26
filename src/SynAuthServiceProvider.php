<?php

namespace VmEngine\SynAuth;

use Illuminate\Support\ServiceProvider;
use VmEngine\SynAuth\Console\Commands\SynAuthInstall;

class SynAuthServiceProvider extends ServiceProvider
{
    public function boot()
    {
        // TODO
    }

    public function register()
    {
        $this->commands([
            SynAuthInstall::class,
        ]);
    }
}
