<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Backend\ActivityLogViewer;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

it('falls back to a safe sort field instead of using an unrecognized sortField value', function () {
    $role = Role::factory()
        ->has(RolePermission::factory()->forModule('auth', 'activity_log')->readOnly())
        ->level(5)
        ->create(['slug' => 'admin']);

    $user = User::factory()->create();
    $user->roles()->attach($role);
    $this->actingAs($user);

    // paginate() skips the main SELECT entirely when the count is 0.
    $user->activities()->create([
        'action' => 'login',
        'module' => 'auth',
        'description' => 'Test activity',
    ]);

    DB::enableQueryLog();

    $component = Livewire::test(ActivityLogViewer::class)
        ->set('sortField', 'id`) UNION SELECT password,2,3 FROM users-- -');

    $component->activities;

    $activitiesQuery = collect(DB::getQueryLog())
        ->pluck('query')
        ->last(fn (string $query) => str_contains($query, 'from "user_activities"') && str_contains($query, 'order by'));

    expect($activitiesQuery)->toContain('order by "id" desc')
        ->and($activitiesQuery)->not->toContain('UNION SELECT');
});
