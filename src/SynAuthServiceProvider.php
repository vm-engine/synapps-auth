<?php

declare(strict_types=1);

namespace VmEngine\SynAuth;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use VmEngine\SynAuth\Console\Commands\SynAuthInstall;
use VmEngine\SynAuth\Http\Middleware\Authenticate;
use VmEngine\SynAuth\Livewire\Login;

class SynAuthServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any package services.
     */
    public function boot(): void
    {
        // Load migrations
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        // Load views
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'synauth');

        // Register Livewire components
        Livewire::component('synauth::login', Login::class);

        // Register custom middleware
        $this->registerMiddleware();
    }

    /**
     * Register any package services.
     */
    public function register(): void
    {
        // Register commands
        $this->commands([
            SynAuthInstall::class,
        ]);
    }

    /**
     * Register custom middleware.
     */
    protected function registerMiddleware(): void
    {
        $router = $this->app->make(Router::class);

        // Register the custom authenticate middleware
        $router->aliasMiddleware('synauth:auth', Authenticate::class);

        // Override Laravel's default auth middleware if configured
        if (config('synapps.auth.override_default_auth', false)) {
            $router->aliasMiddleware('auth', Authenticate::class);
        }
    }
}
