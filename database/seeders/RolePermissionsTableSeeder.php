<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;

class RolePermissionsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get roles
        $adminRole = Role::where('slug', 'admin')->first();
        $userRole = Role::where('slug', 'user')->first();
        $guestRole = Role::where('slug', 'guest')->first();

        // Dev role has all permissions by default (handled in code), so we skip it

        if ($adminRole) {
            $this->seedAdminPermissions($adminRole);
        }

        if ($userRole) {
            $this->seedUserPermissions($userRole);
        }

        if ($guestRole) {
            $this->seedGuestPermissions($guestRole);
        }
    }

    /**
     * Seed admin role permissions with full CRUD access to auth module.
     */
    private function seedAdminPermissions(Role $role): void
    {
        $permissions = [
            // Full CRUD on users
            ['module_slug' => 'auth', 'feature_slug' => 'users', 'sub_feature_slug' => null, 'can_create' => true, 'can_read' => true, 'can_update' => true, 'can_delete' => true],

            // Full CRUD on roles
            ['module_slug' => 'auth', 'feature_slug' => 'roles', 'sub_feature_slug' => null, 'can_create' => true, 'can_read' => true, 'can_update' => true, 'can_delete' => true],

            // Read-only on login attempts
            ['module_slug' => 'auth', 'feature_slug' => 'login-attempts', 'sub_feature_slug' => null, 'can_create' => false, 'can_read' => true, 'can_update' => false, 'can_delete' => false],

            // Read-only on user activities
            ['module_slug' => 'auth', 'feature_slug' => 'user-activities', 'sub_feature_slug' => null, 'can_create' => false, 'can_read' => true, 'can_update' => false, 'can_delete' => false],

            // Read and update settings
            ['module_slug' => 'auth', 'feature_slug' => 'settings', 'sub_feature_slug' => null, 'can_create' => false, 'can_read' => true, 'can_update' => true, 'can_delete' => false],

            // Read and update profile
            ['module_slug' => 'auth', 'feature_slug' => 'profile', 'sub_feature_slug' => null, 'can_create' => false, 'can_read' => true, 'can_update' => true, 'can_delete' => false],
        ];

        foreach ($permissions as $permission) {
            RolePermission::firstOrCreate(
                [
                    'role_id' => $role->id,
                    'module_slug' => $permission['module_slug'],
                    'feature_slug' => $permission['feature_slug'],
                    'sub_feature_slug' => $permission['sub_feature_slug'],
                ],
                $permission
            );
        }
    }

    /**
     * Seed user role permissions (read and update own profile).
     */
    private function seedUserPermissions(Role $role): void
    {
        RolePermission::firstOrCreate(
            [
                'role_id' => $role->id,
                'module_slug' => 'auth',
                'feature_slug' => 'profile',
                'sub_feature_slug' => null,
            ],
            [
                'can_create' => false,
                'can_read' => true,
                'can_update' => true,
                'can_delete' => false,
            ]
        );
    }

    /**
     * Seed guest role permissions (read-only profile).
     */
    private function seedGuestPermissions(Role $role): void
    {
        RolePermission::firstOrCreate(
            [
                'role_id' => $role->id,
                'module_slug' => 'auth',
                'feature_slug' => 'profile',
                'sub_feature_slug' => null,
            ],
            [
                'can_create' => false,
                'can_read' => true,
                'can_update' => false,
                'can_delete' => false,
            ]
        );
    }
}
