<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Database\Seeders;

use Illuminate\Database\Seeder;
use VmEngine\SynAuth\Models\Role;

class RolesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create dev role (level 0 - superuser)
        Role::firstOrCreate(
            ['slug' => 'dev'],
            [
                'name' => 'Developer',
                'level' => 0,
                'based_on_id' => null,
                'description' => 'Developer/Superuser role with full access to all features',
                'can_access_frontend' => true,
                'can_access_backend' => true,
            ]
        );

        // Create admin role (level 5)
        Role::firstOrCreate(
            ['slug' => 'admin'],
            [
                'name' => 'Administrator',
                'level' => 5,
                'based_on_id' => null,
                'description' => 'Administrator role with elevated privileges',
                'can_access_frontend' => true,
                'can_access_backend' => true,
            ]
        );

        // Create user role (level 10)
        Role::firstOrCreate(
            ['slug' => 'user'],
            [
                'name' => 'User',
                'level' => 10,
                'based_on_id' => null,
                'description' => 'Standard user role with basic permissions',
                'can_access_frontend' => true,
                'can_access_backend' => false,
            ]
        );

        // Create guest role (level 15)
        Role::firstOrCreate(
            ['slug' => 'guest'],
            [
                'name' => 'Guest',
                'level' => 15,
                'based_on_id' => null,
                'description' => 'Guest role with minimal permissions',
                'can_access_frontend' => true,
                'can_access_backend' => false,
            ]
        );
    }
}
