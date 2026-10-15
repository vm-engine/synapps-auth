<?php

declare(strict_types=1);

use VmEngine\SynAuth\Database\Seeders\RolePermissionsTableSeeder;
use VmEngine\SynAuth\Database\Seeders\RolesTableSeeder;
use VmEngine\SynAuth\Database\Seeders\TenantRoleSeeder;
use VmEngine\SynAuth\Models\Role;

it('seeds only the dev and admin roles for a tenant', function () {
    $this->seed(TenantRoleSeeder::class);

    expect(Role::orderBy('level')->pluck('slug')->all())->toBe(['dev', 'admin']);
});

it('can be run again without duplicating roles', function () {
    $this->seed(TenantRoleSeeder::class);
    $this->seed(TenantRoleSeeder::class);

    expect(Role::count())->toBe(2);
});

it('is declared as a tenant seeder in the module manifest', function () {
    $manifest = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/module.json'), true);

    // Roles first, then the permissions that attach to them.
    expect($manifest['tenancy']['seeders'] ?? [])->toBe([TenantRoleSeeder::class, RolePermissionsTableSeeder::class]);
});

it('keeps seeding all four central roles', function () {
    $this->seed(RolesTableSeeder::class);

    expect(Role::orderBy('level')->pluck('slug')->all())->toBe(['dev', 'admin', 'user', 'guest']);
});
