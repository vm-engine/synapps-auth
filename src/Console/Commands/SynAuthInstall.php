<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use VmEngine\SynAuth\Database\Seeders\SynAuthSeeder;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class SynAuthInstall extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'synauth:install';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Install Synapse Authentication Module';

    public function handle(): int
    {
        $this->components->info('Synapse Authentication Installation');
        $this->newLine();

        // Check if synapps directory exists
        if (! is_dir(synapps_path())) {
            $this->components->error('SynApps directory not found. Please run `php artisan synapse:setup` first.');

            return 1;
        }

        // Create config directory if it doesn't exist
        $configPath = synapps_path('config');
        if (! File::exists($configPath)) {
            File::makeDirectory($configPath, 0755, true);
        }

        // Gather configuration
        $this->components->info('Configuration');
        $this->newLine();

        $override = confirm(
            label: 'Use Synapse Auth as default (standard "auth" middleware)?',
            default: true,
            hint: 'If yes, Laravel\'s auth middleware will use Synapse Auth'
        );

        $registration = confirm(
            label: 'Enable user registration?',
            default: true,
        );

        $emailVerification = confirm(
            label: 'Enable email verification?',
            default: true,
            hint: 'Requires users to verify their email before full access'
        );

        $autoLogin = confirm(
            label: 'Auto-login users after registration?',
            default: false,
            hint: 'If disabled, users must login manually after registering'
        );

        $twoFactor = confirm(
            label: 'Enable Two-Factor Authentication?',
            default: true,
        );

        $rememberMe = confirm(
            label: 'Enable remember me?',
            default: true,
        );

        $passwordReset = confirm(
            label: 'Enable password reset?',
            default: true,
        );

        $this->newLine();
        $this->components->info('Security Settings');
        $this->newLine();

        $loginAttempts = (int) text(
            label: 'Max login attempts before blocking',
            default: '5',
            validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
        );

        $blockDuration = (int) text(
            label: 'Block duration in minutes',
            default: '30',
            validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
        );

        $devOtp = confirm(
            label: 'Require OTP for dev role users?',
            default: true,
            hint: 'Dev users will always need 2FA for security'
        );

        $otpExpiry = (int) text(
            label: 'OTP expiry time in minutes',
            default: '10',
            validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
        );

        $this->newLine();
        $this->components->info('Session Settings');
        $this->newLine();

        $sessionLifetime = (int) text(
            label: 'Session lifetime in minutes',
            default: '120',
            validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
        );

        $expireOnClose = confirm(
            label: 'Expire session on browser close?',
            default: false,
        );

        $this->newLine();
        $this->components->info('Session Settings');
        $this->newLine();

        $overridePath = text(
            label: 'Override non backend auth route',
            default: '',
            required: false,
        );

        $backendPath = text(
            label: 'Backend route path prefix',
            default: '/apps',
            required: false,
        );

        $backendNamePrefix = text(
            label: 'Backend route name prefix',
            default: 'backend',
            required: false,
        );

        $this->newLine();
        $this->components->info('Dev User Setup');
        $this->newLine();

        $devName = text(
            label: 'Dev user name',
            default: 'Developer',
            required: true,
        );

        $devEmail = text(
            label: 'Dev user email',
            required: true,
            validate: fn ($value) => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Invalid email address',
        );

        $devPassword = password(
            label: 'Dev user password',
            required: true,
            validate: fn ($value) => strlen($value) >= 8 ? null : 'Password must be at least 8 characters',
        );

        // Run migrations
        $this->newLine();
        $this->components->info('Running migrations...');

        $this->call('migrate', [
            '--path' => 'vendor/vm-engine/synapps-auth/database/migrations',
            '--force' => true,
        ]);

        // Run seeders
        $this->components->info('Seeding database...');
        $this->call('db:seed', [
            '--class' => SynAuthSeeder::class,
            '--force' => true,
        ]);

        // Create dev user
        $this->components->info('Creating dev user...');

        $devUser = User::create([
            'name' => $devName,
            'email' => $devEmail,
            'password' => $devPassword,
        ]);
        $devUser->email_verified_at = now();
        $devUser->save();

        // Assign dev role
        $devRole = Role::where('slug', 'dev')->first();
        if ($devRole) {
            $devUser->roles()->attach($devRole->id);
            $this->components->info('Dev role assigned to user.');
        }

        // Create auth config
        $authConfig = [
            'override_default_auth' => $override,
            'features' => [
                'registration' => $registration,
                'email_verification' => $emailVerification,
                'auto_login_after_registration' => $autoLogin,
                'two_factor' => $twoFactor,
                'remember_me' => $rememberMe,
                'password_reset' => $passwordReset,
            ],
            'security' => [
                'max_login_attempts' => $loginAttempts,
                'block_duration_minutes' => $blockDuration,
                'require_otp_for_dev' => $devOtp,
                'otp_expiry_minutes' => $otpExpiry,
            ],
            'session' => [
                'lifetime' => $sessionLifetime,
                'expire_on_close' => $expireOnClose,
            ],
            'routes' => [
                'override_prefix' => $overridePath,
                'backend_prefix' => $backendPath,
                'backend_name_prefix' => $backendNamePrefix,
                'after_login' => 'home.dashboard',
                'after_logout' => 'home.landing',
                'middleware' => ['web'],
            ],
        ];

        // Save config
        $configFile = synapps_path('config/auth.json');
        File::put($configFile, json_encode($authConfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $this->newLine();
        $this->components->info('Configuration saved to: '.$configFile);

        // Clear config cache
        $this->call('config:clear');

        $this->newLine();
        $this->components->success('✓ Synapse Authentication installed successfully!');
        $this->newLine();

        $this->components->info('Next steps:');
        $this->line('  • Run: php artisan synapse:discover');
        $this->line('  • Run: php artisan config:cache (to compile ACL)');
        $this->line('  • Dev user: '.$devEmail);
        $this->newLine();

        return 0;
    }
}
