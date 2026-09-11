<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Backend\UserPermissions;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserPermission;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->devRole = Role::factory()->dev()->create();
    $this->devUser = User::factory()->create();
    $this->devUser->roles()->attach($this->devRole);

    $this->userRole = Role::factory()->level(10)->create(['slug' => 'user']);
    $this->targetUser = User::factory()->create();
    $this->targetUser->roles()->attach($this->userRole);

    $this->actingAs($this->devUser, 'web');
});

it('loads existing direct permissions for the target user', function () {
    UserPermission::factory()->forUser($this->targetUser)->deny()->forModule('blog', 'posts')->withActions(['delete'])->create();

    Livewire::test(UserPermissions::class, ['userId' => $this->targetUser->id])
        ->assertSet('permissions', fn (array $permissions) => $permissions['blog.posts']['type'] === 'deny'
            && $permissions['blog.posts']['delete'] === true);
});

it('saves submitted permissions for the target user', function () {
    Livewire::test(UserPermissions::class, ['userId' => $this->targetUser->id])
        ->call('save', [
            'blog.posts' => ['type' => 'allow', 'create' => false, 'read' => true, 'update' => false, 'delete' => false],
        ]);

    expect(UserPermission::where('user_id', $this->targetUser->id)->where('feature_slug', 'posts')->first()->can_read)->toBeTrue();
});

it('loads an existing expiry and round-trips it on save', function () {
    $expiry = now()->addWeek()->startOfSecond();
    UserPermission::factory()->forUser($this->targetUser)->forModule('blog', 'posts')->withActions(['read'])->expiresAt($expiry)->create();

    Livewire::test(UserPermissions::class, ['userId' => $this->targetUser->id])
        ->assertSet('permissions', fn (array $permissions) => $permissions['blog.posts']['expires_at'] === $expiry->toDateTimeString())
        ->call('save', [
            'blog.posts' => ['type' => 'allow', 'create' => false, 'read' => true, 'update' => false, 'delete' => false, 'expires_at' => $expiry->toDateTimeString()],
        ]);

    $row = UserPermission::where('user_id', $this->targetUser->id)->first();
    expect($row->expires_at->equalTo($expiry))->toBeTrue();
});

it('redirects a non-authorized actor away without saving', function () {
    $peer = User::factory()->create();
    $peer->roles()->attach(Role::factory()->level(10)->create(['slug' => 'peer']));
    $this->actingAs($peer, 'web');

    Livewire::test(UserPermissions::class, ['userId' => $this->targetUser->id])
        ->assertRedirect();
});
