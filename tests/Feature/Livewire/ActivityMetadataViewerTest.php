<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\ActivityMetadataViewer;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Services\OtpProtectionService;

uses(RefreshDatabase::class);

function makeActivityViewerAdmin(): User
{
    $role = Role::factory()->create(['level' => 1, 'slug' => 'admin-'.uniqid()]);
    RolePermission::factory()->create([
        'role_id' => $role->id,
        'module_slug' => 'auth',
        'feature_slug' => 'activity_log',
        'can_create' => true,
        'can_read' => true,
        'can_update' => true,
        'can_delete' => true,
    ]);

    $user = User::factory()->create();
    $user->roles()->attach($role->id);

    return $user;
}

test('opening metadata requires OTP the first time', function () {
    $admin = makeActivityViewerAdmin();
    $subject = User::factory()->create();
    $activity = UserActivity::create([
        'user_id' => $subject->id,
        'action' => 'user.updated',
        'module' => 'auth',
        'feature' => 'auth.users',
        'description' => 'Updated user: Test',
        'metadata' => ['before' => ['name' => 'Old'], 'after' => ['name' => 'New']],
    ]);

    $this->actingAs($admin);

    Livewire::test(ActivityMetadataViewer::class)
        ->call('open', $activity->id)
        ->assertDispatched('request-otp-verification', purpose: 'view-activity-metadata')
        ->assertSet('before', null)
        ->assertSet('after', null);
});

test('opening metadata reveals it immediately once the purpose is already verified', function () {
    $admin = makeActivityViewerAdmin();
    $subject = User::factory()->create();
    $activity = UserActivity::create([
        'user_id' => $subject->id,
        'action' => 'user.updated',
        'module' => 'auth',
        'feature' => 'auth.users',
        'description' => 'Updated user: Test',
        'metadata' => ['before' => ['name' => 'Old'], 'after' => ['name' => 'New']],
    ]);

    $this->actingAs($admin);
    app(OtpProtectionService::class)->markPurposeVerified('view-activity-metadata');

    Livewire::test(ActivityMetadataViewer::class)
        ->call('open', $activity->id)
        ->assertDispatched('open-modal-activity-metadata-viewer')
        ->assertSet('before', ['name' => 'Old'])
        ->assertSet('after', ['name' => 'New']);
});

test('a non-admin user cannot open another users activity metadata', function () {
    $viewer = User::factory()->create();
    $subject = User::factory()->create();
    $activity = UserActivity::create([
        'user_id' => $subject->id,
        'action' => 'user.updated',
        'module' => 'auth',
        'feature' => 'auth.users',
        'description' => 'Updated user: Test',
        'metadata' => ['before' => ['name' => 'Old'], 'after' => ['name' => 'New']],
    ]);

    $this->actingAs($viewer);

    Livewire::test(ActivityMetadataViewer::class)
        ->call('open', $activity->id)
        ->assertNotDispatched('request-otp-verification')
        ->assertNotDispatched('open-modal-activity-metadata-viewer');
});

test('a user can open their own activity metadata without the backend permission', function () {
    $subject = User::factory()->create();
    $activity = UserActivity::create([
        'user_id' => $subject->id,
        'action' => 'profile.updated',
        'module' => 'auth',
        'feature' => 'auth.profile',
        'description' => 'Updated profile',
        'metadata' => ['before' => ['name' => 'Old'], 'after' => ['name' => 'New']],
    ]);

    $this->actingAs($subject);
    app(OtpProtectionService::class)->markPurposeVerified('view-activity-metadata');

    Livewire::test(ActivityMetadataViewer::class)
        ->call('open', $activity->id)
        ->assertSet('before', ['name' => 'Old'])
        ->assertSet('after', ['name' => 'New']);
});
