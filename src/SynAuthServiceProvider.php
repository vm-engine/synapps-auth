<?php

declare(strict_types=1);

namespace VmEngine\SynAuth;

use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Livewire;
use VmEngine\SynAuth\Components\RecaptchaWidget;
use VmEngine\SynAuth\Console\Commands\SynAuthDevUser;
use VmEngine\SynAuth\Console\Commands\SynAuthInstall;
use VmEngine\SynAuth\Http\Middleware\Authenticate;
use VmEngine\SynAuth\Http\Middleware\HasRole;
use VmEngine\SynAuth\Http\Middleware\Permission;
use VmEngine\SynAuth\Livewire\Backend\ActivityLogViewer;
use VmEngine\SynAuth\Livewire\Backend\BlockedLoginsList;
use VmEngine\SynAuth\Livewire\Backend\RoleCreate;
use VmEngine\SynAuth\Livewire\Backend\RoleEdit;
use VmEngine\SynAuth\Livewire\Backend\RoleList;
use VmEngine\SynAuth\Livewire\Backend\RolePermissions;
use VmEngine\SynAuth\Livewire\Backend\Settings;
use VmEngine\SynAuth\Livewire\Backend\UserForm;
use VmEngine\SynAuth\Livewire\Backend\UserList;
use VmEngine\SynAuth\Livewire\ForgotPassword;
use VmEngine\SynAuth\Livewire\Login;
use VmEngine\SynAuth\Livewire\Profile\ActivityLog;
use VmEngine\SynAuth\Livewire\Profile\EditProfile;
use VmEngine\SynAuth\Livewire\Profile\Security;
use VmEngine\SynAuth\Livewire\Register;
use VmEngine\SynAuth\Livewire\ResetPassword;
use VmEngine\SynAuth\Livewire\TwoFactorSettings;
use VmEngine\SynAuth\Livewire\VerifyEmail;
use VmEngine\SynAuth\Services\AuthService;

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

        // Load translations
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'synauth');

        // Configure guest middleware redirect
        $this->configureGuestRedirect();

        // Register Livewire Full Page Components
        $this->registerLivewireComponents();

        // Register Laravel Components
        $this->registerLaravelComponents();

        // Register custom middleware
        $this->registerMiddleware();

        // Register custom routes
        $this->registerRoutes();

        // Register Blade directives
        $this->registerBladeDirectives();
    }

    /**
     * Register any package services.
     */
    public function register(): void
    {
        // Register commands
        $this->commands([
            SynAuthInstall::class,
            SynAuthDevUser::class,
        ]);

        // Override auth user model
        config([
            'auth.providers.users.model' => \VmEngine\SynAuth\Models\User::class,
        ]);

        // Register SynAuth facade
        $this->app->singleton('synauth', function ($app) {
            return $app->make(AuthService::class);
        });
    }

    protected function registerLivewireComponents()
    {
        // Register Livewire components
        Livewire::component('synauth::login', Login::class);
        Livewire::component('synauth::register', Register::class);
        Livewire::component('synauth::verify-email', VerifyEmail::class);
        Livewire::component('synauth::forgot-password', ForgotPassword::class);
        Livewire::component('synauth::reset-password', ResetPassword::class);
        Livewire::component('synauth::two-factor-settings', TwoFactorSettings::class);
        Livewire::component('synauth::role-list', RoleList::class);
        Livewire::component('synauth::role-create', RoleCreate::class);
        Livewire::component('synauth::role-edit', RoleEdit::class);
        Livewire::component('synauth::role-permissions', RolePermissions::class);
        Livewire::component('synauth::backend.user-list', UserList::class);
        Livewire::component('synauth::backend.user-form', UserForm::class);
        Livewire::component('synauth::backend.activity-log-viewer', ActivityLogViewer::class);
        Livewire::component('synauth::backend.blocked-logins-list', BlockedLoginsList::class);

        // Profile management components
        Livewire::component('synauth::profile.edit-profile', EditProfile::class);
        Livewire::component('synauth::profile.security', Security::class);
        Livewire::component('synauth::profile.activity-log', ActivityLog::class);

        // Settings
        Livewire::component('synauth::backend.settings', Settings::class);
    }

    protected function registerLaravelComponents()
    {
        Blade::component('synauth-recaptcha-widget', RecaptchaWidget::class);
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
        $router->aliasMiddleware('can-access', Permission::class);
        $router->aliasMiddleware('has-role', HasRole::class);
    }

    protected function registerRoutes()
    {
        $modulePaths = config('synapse.module_path.general', []);

        $backendPrefix = config('synapps.auth.routes.backend_prefix', '/apps');
        $backendNamePrefix = config('synapps.auth.routes.backend_name_prefix', 'backend');

        if (strpos($backendPrefix, '/') !== 0) {
            $backendPrefix = '/'.$backendPrefix;
        }

        foreach ($modulePaths as $id => $path) {
            $modulePrefix = config(
                'synapps.modules.'.$id.'.url_prefix',
                Str::slug($id, '-')
            );
            $routesPath = rtrim($path, DS).DS.'routes'.DS;
            if (file_exists($routesPath.DS.'web.backend.php')) {
                Route::middleware(['web', 'auth'])
                    ->name($backendNamePrefix.'.'.$id.'.')
                    ->prefix($backendPrefix.'/'.$modulePrefix)
                    ->group($routesPath.'web.backend.php');

            }
        }
    }

    /**
     * Register custom Blade directives for authorization.
     */
    protected function registerBladeDirectives(): void
    {
        // @canAccess('module.feature', 'action')
        Blade::if('canAccess', function ($permission) {
            if (! auth()->check()) {
                return false;
            }

            /** @var \VmEngine\SynAuth\Models\User $user */
            $user = auth()->user();

            return $user->can($permission);
        });

        // @hasRole('role')
        Blade::if('hasRole', function ($role) {
            if (! auth()->check()) {
                return false;
            }

            /** @var \VmEngine\SynAuth\Models\User $user */
            $user = auth()->user();

            return $user->hasRole($role);
        });

        // @isDev - Check if user is dev/superuser
        Blade::if('isDev', function () {
            if (! auth()->check()) {
                return false;
            }

            /** @var \VmEngine\SynAuth\Models\User $user */
            $user = auth()->user();

            return $user->isDev();
        });

        // @isActive - Check if user is active
        Blade::if('isActive', function () {
            if (! auth()->check()) {
                return false;
            }

            /** @var \VmEngine\SynAuth\Models\User $user */
            $user = auth()->user();

            return $user->isActive();
        });

        // @isBanned - Check if user is banned
        Blade::if('isBanned', function () {
            if (! auth()->check()) {
                return false;
            }

            /** @var \VmEngine\SynAuth\Models\User $user */
            $user = auth()->user();

            return $user->isBanned();
        });

        // @isBlocked - Check if user is temporarily blocked
        Blade::if('isBlocked', function () {
            if (! auth()->check()) {
                return false;
            }

            /** @var \VmEngine\SynAuth\Models\User $user */
            $user = auth()->user();

            return $user->isBlocked();
        });

        // @emailVerified - Check if user's email is verified
        Blade::if('emailVerified', function () {
            if (! auth()->check()) {
                return false;
            }

            /** @var \VmEngine\SynAuth\Models\User $user */
            $user = auth()->user();

            return $user->hasVerifiedEmail();
        });

        // @has2FA - Check if user has 2FA enabled
        Blade::if('has2FA', function () {
            if (! auth()->check()) {
                return false;
            }

            /** @var \VmEngine\SynAuth\Models\User $user */
            $user = auth()->user();

            return $user->two_factor_enabled;
        });
    }

    /**
     * Configure guest middleware redirect.
     */
    protected function configureGuestRedirect(): void
    {
        RedirectIfAuthenticated::redirectUsing(function () {
            return backend_route(config('synapps.auth.routes.after_login'));
        });
    }
}
