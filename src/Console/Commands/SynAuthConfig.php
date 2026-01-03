<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\text;

class SynAuthConfig extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'synauth:config {--no-prompts : Update missing/changed configuration keys using default values}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update Synapse Authentication configuration';

    public function handle(): int
    {
        $this->components->info('Synapse Authentication Configuration Update');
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

        // Load current config or use defaults
        $configFile = synapps_path('config/auth.json');
        $currentConfig = File::exists($configFile)
            ? json_decode(File::get($configFile), true)
            : [];

        // Default configuration
        $defaults = $this->getDefaultConfig();

        // Merge current config with defaults (current config takes precedence)
        $config = array_replace_recursive($defaults, $currentConfig);

        // If --no-prompts flag is set, just merge and save
        if ($this->option('no-prompts')) {
            $this->components->info('Updating configuration with defaults (no prompts)...');
            $this->saveConfig($config);
            $this->components->success('✓ Configuration updated successfully!');

            return 0;
        }

        // Interactive prompts with current values as defaults
        $this->components->info('Authentication Features');
        $this->newLine();

        $config['override_default_auth'] = confirm(
            label: 'Use Synapse Auth as default (standard "auth" middleware)?',
            default: $config['override_default_auth'] ?? true,
            hint: 'If yes, Laravel\'s auth middleware will use Synapse Auth'
        );

        $config['features']['registration'] = confirm(
            label: 'Enable user registration?',
            default: $config['features']['registration'] ?? true,
        );

        $config['features']['email_verification'] = confirm(
            label: 'Enable email verification?',
            default: $config['features']['email_verification'] ?? true,
            hint: 'Requires users to verify their email before full access'
        );

        $config['features']['auto_login_after_registration'] = confirm(
            label: 'Auto-login users after registration?',
            default: $config['features']['auto_login_after_registration'] ?? false,
            hint: 'If disabled, users must login manually after registering'
        );

        $config['features']['two_factor'] = confirm(
            label: 'Enable Two-Factor Authentication?',
            default: $config['features']['two_factor'] ?? true,
        );

        $config['features']['remember_me'] = confirm(
            label: 'Enable remember me?',
            default: $config['features']['remember_me'] ?? true,
        );

        $config['features']['password_reset'] = confirm(
            label: 'Enable password reset?',
            default: $config['features']['password_reset'] ?? true,
        );

        $this->newLine();
        $this->components->info('Login Credential Mode');
        $this->newLine();

        $loginCredential = $this->choice(
            'Login credential type',
            ['email', 'username', 'both'],
            $config['login_credential'] ?? 'email'
        );
        $config['login_credential'] = $loginCredential;

        // Username configuration (only if username or both mode)
        if (in_array($loginCredential, ['username', 'both'])) {
            $this->newLine();
            $this->components->info('Username Settings');
            $this->newLine();

            $config['username']['min_length'] = (int) text(
                label: 'Username minimum length',
                default: (string) ($config['username']['min_length'] ?? 3),
                validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
            );

            $config['username']['max_length'] = (int) text(
                label: 'Username maximum length',
                default: (string) ($config['username']['max_length'] ?? 20),
                validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
            );

            $config['username']['pattern'] = text(
                label: 'Username validation pattern (regex)',
                default: $config['username']['pattern'] ?? '^[a-zA-Z0-9_-]+$',
                hint: 'Regex pattern for valid usernames',
            );

            $config['username']['case_sensitive'] = confirm(
                label: 'Case-sensitive usernames?',
                default: $config['username']['case_sensitive'] ?? false,
                hint: 'If false, usernames are stored and matched in lowercase'
            );
        }

        $this->newLine();
        $this->components->info('Security Settings');
        $this->newLine();

        $config['security']['max_login_attempts'] = (int) text(
            label: 'Max login attempts before blocking',
            default: (string) ($config['security']['max_login_attempts'] ?? 5),
            validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
        );

        $config['security']['block_duration_minutes'] = (int) text(
            label: 'Block duration in minutes',
            default: (string) ($config['security']['block_duration_minutes'] ?? 30),
            validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
        );

        $config['security']['require_2fa_for_dev'] = confirm(
            label: 'Require 2FA for dev role users?',
            default: $config['security']['require_2fa_for_dev'] ?? true,
            hint: 'Dev users will always need 2FA for security'
        );

        $config['security']['otp_expiry_minutes'] = (int) text(
            label: 'OTP expiry time in minutes',
            default: (string) ($config['security']['otp_expiry_minutes'] ?? 10),
            validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
        );

        $this->newLine();
        $this->components->info('Session Settings');
        $this->newLine();

        $config['session']['lifetime'] = (int) text(
            label: 'Session lifetime in minutes',
            default: (string) ($config['session']['lifetime'] ?? 120),
            validate: fn ($value) => is_numeric($value) && $value > 0 ? null : 'Must be a positive number',
        );

        $config['session']['expire_on_close'] = confirm(
            label: 'Expire session on browser close?',
            default: $config['session']['expire_on_close'] ?? false,
        );

        $this->newLine();
        $this->components->info('Route Settings');
        $this->newLine();

        $config['routes']['override_prefix'] = text(
            label: 'Override non backend auth route prefix',
            default: $config['routes']['override_prefix'] ?? '',
            required: false,
        );

        $config['routes']['backend_prefix'] = text(
            label: 'Backend route path prefix',
            default: $config['routes']['backend_prefix'] ?? '/apps',
            required: false,
        );

        $config['routes']['backend_name_prefix'] = text(
            label: 'Backend route name prefix',
            default: $config['routes']['backend_name_prefix'] ?? 'backend',
            required: false,
        );

        // Save config
        $this->saveConfig($config);

        $this->newLine();
        $this->components->success('✓ Configuration updated successfully!');
        $this->newLine();

        $this->call('synapps:config');

        return 0;
    }

    /**
     * Get default configuration.
     */
    protected function getDefaultConfig(): array
    {
        return [
            'override_default_auth' => true,
            'login_credential' => 'email',
            'username' => [
                'min_length' => 3,
                'max_length' => 20,
                'pattern' => '^[a-zA-Z0-9_-]+$',
                'case_sensitive' => false,
            ],
            'features' => [
                'registration' => true,
                'email_verification' => true,
                'auto_login_after_registration' => false,
                'two_factor' => true,
                'remember_me' => true,
                'password_reset' => true,
            ],
            'security' => [
                'max_login_attempts' => 5,
                'block_duration_minutes' => 30,
                'require_2fa_for_dev' => true,
                'otp_expiry_minutes' => 10,
            ],
            'session' => [
                'lifetime' => 120,
                'expire_on_close' => false,
            ],
            'routes' => [
                'override_prefix' => '',
                'backend_prefix' => '/apps',
                'backend_name_prefix' => 'backend',
                'after_login' => 'home.dashboard',
                'after_logout' => 'home.landing',
                'middleware' => ['web'],
            ],
        ];
    }

    /**
     * Save configuration to file.
     */
    protected function saveConfig(array $config): void
    {
        $configFile = synapps_path('config/auth.json');
        File::put($configFile, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->components->info('Configuration saved to: '.$configFile);
    }
}
