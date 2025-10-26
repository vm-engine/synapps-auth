<?php

declare(strict_types=1);

namespace VmEngine\SynAuth;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use VmEngine\SynAuth\Console\Commands\SynAuthInstall;
use VmEngine\SynAuth\Livewire\Login;
use VmEngine\SynAuth\Livewire\Logout;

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

        // Publish views
        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/synauth'),
        ], 'synauth-views');

        // Publish config
        $this->publishes([
            __DIR__.'/../config/synauth.php' => config_path('synauth.php'),
        ], 'synauth-config');

        // Publish migrations
        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'synauth-migrations');

        // Register Livewire components
        Livewire::component('synauth::login', Login::class);
        Livewire::component('synauth::logout', Logout::class);

        // Register routes
        $this->registerRoutes();
    }

    /**
     * Register any package services.
     */
    public function register(): void
    {
        // Merge config
        $this->mergeConfigFrom(
            __DIR__.'/../config/synauth.php',
            'synauth'
        );

        // Register commands
        $this->commands([
            SynAuthInstall::class,
        ]);
    }

    /**
     * Register the package routes.
     */
    protected function registerRoutes(): void
    {
        Route::group($this->routeConfiguration(), function () {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        });
    }

    /**
     * Get the route group configuration array.
     *
     * @return array<string, mixed>
     */
    protected function routeConfiguration(): array
    {
        return [
            'middleware' => ['web'],
        ];
    }
}
