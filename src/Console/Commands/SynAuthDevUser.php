<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Console\Commands;

use Illuminate\Console\Command;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class SynAuthDevUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'synauth:dev-user';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create Developer User';

    public function handle(): int
    {
        // Check if synapps directory exists
        if (! is_dir(synapps_path())) {
            $this->components->error('SynApps directory not found. Please run `php artisan synapse:setup` first.');

            return 1;
        }

        $devUserExists = User::whereHas('roles', function ($query) {
            $query->where('slug', 'dev');
        })->exists();
        if ($devUserExists) {
            $this->components->error('A developer user already exists. Aborting.');

            return 1;
        }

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

        $devUsername = text(
            label: 'Dev user username',
            default: 'vmdev',
            required: true,
            validate: fn ($value) => preg_match('/^[a-zA-Z0-9._-]+$/', $value) && strlen($value) >= 3
                ? null
                : 'Username must be at least 3 characters and contain only letters, numbers, dots, underscores, and dashes',
        );

        $devPassword = password(
            label: 'Dev user password',
            required: true,
            validate: function ($value) {
                if (strlen($value) < 8) {
                    return 'Password must be at least 8 characters';
                }
                if (! preg_match('/[A-Z]/', $value) || ! preg_match('/[a-z]/', $value)) {
                    return 'Password must contain both uppercase and lowercase letters';
                }
                if (! preg_match('/[0-9]/', $value)) {
                    return 'Password must contain at least one number';
                }
                if (! preg_match('/[^a-zA-Z0-9]/', $value)) {
                    return 'Password must contain at least one symbol';
                }

                return null;
            },
        );

        $this->components->info('Seeding');
        $this->callSilently('db:seed', [
            '--class' => '\\VmEngine\\SynAuth\\Database\\Seeders\\SynAuthSeeder',
        ]);

        // Create dev user
        $this->components->info('Creating dev user...');

        /** @var \VmEngine\SynAuth\Models\User $devUser */
        $devUser = User::create([
            'name' => $devName,
            'email' => $devEmail,
            'username' => $devUsername,
            'password' => $devPassword,
        ]);
        $devUser->email_verified_at = now();
        $devUser->save();

        // Assign dev role
        /** @var \VmEngine\SynAuth\Models\Role|null $devRole */
        $devRole = Role::where('slug', 'dev')->first();
        if ($devRole) {
            $devUser->roles()->attach($devRole->id);
            $this->components->info('Dev role assigned to user.');
        }
        $this->components->info('Developer user created successfully!');

        return 0;
    }
}
