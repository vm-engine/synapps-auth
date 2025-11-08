<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Backend\UserForm;
use VmEngine\SynAuth\Livewire\Backend\UserList;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    // Create dev role (level 0)
    $this->devRole = Role::factory()->create([
        'name' => 'Developer',
        'slug' => 'dev',
        'level' => 0,
    ]);

    // Create admin role (level 5)
    $this->adminRole = Role::factory()->create([
        'name' => 'Administrator',
        'slug' => 'admin',
        'level' => 5,
    ]);

    // Create user role (level 10)
    $this->userRole = Role::factory()->create([
        'name' => 'User',
        'slug' => 'user',
        'level' => 10,
    ]);

    // Create a dev user for testing (can manage everyone)
    $this->devUser = User::factory()->create([
        'name' => 'Dev User',
        'email' => 'dev@example.com',
        'password' => Hash::make('password'),
        'status' => User::STATUS_ACTIVE,
    ]);
    $this->devUser->roles()->attach($this->devRole);

    // Create an admin user for testing
    $this->adminUser = User::factory()->create([
        'name' => 'Admin User',
        'email' => 'admin@example.com',
        'password' => Hash::make('password'),
        'status' => User::STATUS_ACTIVE,
    ]);
    $this->adminUser->roles()->attach($this->adminRole);

    // Create a regular user for testing
    $this->testUser = User::factory()->create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => Hash::make('password'),
        'status' => User::STATUS_ACTIVE,
    ]);
    $this->testUser->roles()->attach($this->userRole);
});

// ============================================
// USER LIST TESTS
// ============================================

test('dev user can access user list page', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserList::class);

    $component->assertOk();
    expect($component->users)->not->toBeNull();
});

test('user list shows all users for dev', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserList::class);

    // Should see all 3 users (dev, admin, test)
    expect($component->users->total())->toBeGreaterThanOrEqual(3);
});

test('user list can be searched by name', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserList::class)
        ->set('search', 'Test User')
        ->assertSet('search', 'Test User');

    expect($component->users->total())->toBe(1);
    expect($component->users->first()->name)->toBe('Test User');
});

test('user list can be searched by email', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserList::class)
        ->set('search', 'admin@example.com');

    expect($component->users->total())->toBe(1);
    expect($component->users->first()->email)->toBe('admin@example.com');
});

test('user list can be filtered by role', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserList::class)
        ->set('filterRole', $this->userRole->id);

    expect($component->users->total())->toBe(1);
    expect($component->users->first()->id)->toBe($this->testUser->id);
});

test('user list can be filtered by status', function () {
    // Create a banned user
    $bannedUser = User::factory()->create([
        'status' => User::STATUS_BANNED,
    ]);
    $bannedUser->roles()->attach($this->userRole);

    $this->actingAs($this->devUser);

    $component = Livewire::test(UserList::class)
        ->set('filterStatus', (string) User::STATUS_BANNED);

    expect($component->users->total())->toBe(1);
    expect($component->users->first()->id)->toBe($bannedUser->id);
});

test('user list can be sorted by name', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserList::class)
        ->call('sortBy', 'name');

    expect($component->sortField)->toBe('name');
    expect($component->sortDirection)->toBe('asc');

    // Call again to toggle direction
    $component->call('sortBy', 'name');
    expect($component->sortDirection)->toBe('desc');
});

test('user list filters can be cleared', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserList::class)
        ->set('search', 'test')
        ->set('filterRole', $this->userRole->id)
        ->set('filterStatus', '0')
        ->call('clearFilters');

    expect($component->search)->toBe('');
    expect($component->filterRole)->toBeNull();
    expect($component->filterStatus)->toBeNull();
});

// ============================================
// USER CREATE TESTS
// ============================================

test('dev user can create a new user', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserForm::class)
        ->set('name', 'New User')
        ->set('email', 'newuser@example.com')
        ->set('password', 'SecurePass123!')
        ->set('password_confirmation', 'SecurePass123!')
        ->set('roles', [$this->userRole->id])
        ->set('status', User::STATUS_ACTIVE)
        ->call('save');

    $component->assertHasNoErrors();

    // Verify user was created
    $newUser = User::where('email', 'newuser@example.com')->first();
    expect($newUser)->not->toBeNull();
    expect($newUser->name)->toBe('New User');
    expect($newUser->status)->toBe(User::STATUS_ACTIVE);
    expect($newUser->roles->contains($this->userRole))->toBeTrue();
});

test('user creation requires name', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserForm::class)
        ->set('name', '')
        ->set('email', 'newuser@example.com')
        ->set('password', 'SecurePass123!')
        ->set('password_confirmation', 'SecurePass123!')
        ->set('roles', [$this->userRole->id])
        ->call('save')
        ->assertHasErrors(['name' => 'required']);
});

test('user creation requires valid email', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserForm::class)
        ->set('name', 'New User')
        ->set('email', 'invalid-email')
        ->set('password', 'SecurePass123!')
        ->set('password_confirmation', 'SecurePass123!')
        ->set('roles', [$this->userRole->id])
        ->call('save')
        ->assertHasErrors(['email' => 'email']);
});

test('user creation requires unique email', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserForm::class)
        ->set('name', 'New User')
        ->set('email', 'test@example.com') // Already exists
        ->set('password', 'SecurePass123!')
        ->set('password_confirmation', 'SecurePass123!')
        ->set('roles', [$this->userRole->id])
        ->call('save')
        ->assertHasErrors(['email' => 'unique']);
});

test('user creation requires strong password', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserForm::class)
        ->set('name', 'New User')
        ->set('email', 'newuser@example.com')
        ->set('password', 'weak')
        ->set('password_confirmation', 'weak')
        ->set('roles', [$this->userRole->id])
        ->call('save')
        ->assertHasErrors(['password']);
});

test('user creation requires password confirmation', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserForm::class)
        ->set('name', 'New User')
        ->set('email', 'newuser@example.com')
        ->set('password', 'SecurePass123!')
        ->set('password_confirmation', 'DifferentPass123!')
        ->set('roles', [$this->userRole->id])
        ->call('save')
        ->assertHasErrors(['password' => 'confirmed']);
});

test('user creation requires at least one role', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserForm::class)
        ->set('name', 'New User')
        ->set('email', 'newuser@example.com')
        ->set('password', 'SecurePass123!')
        ->set('password_confirmation', 'SecurePass123!')
        ->set('roles', [])
        ->call('save')
        ->assertHasErrors(['roles' => 'required']);
});

test('user creation logs activity', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserForm::class)
        ->set('name', 'New User')
        ->set('email', 'newuser@example.com')
        ->set('password', 'SecurePass123!')
        ->set('password_confirmation', 'SecurePass123!')
        ->set('roles', [$this->userRole->id])
        ->call('save');

    $newUser = User::where('email', 'newuser@example.com')->first();

    $activity = UserActivity::where('user_id', $this->devUser->id)
        ->where('action', 'user.created')
        ->latest()
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->description)->toContain('Created user: New User');
});

// ============================================
// USER UPDATE TESTS
// ============================================

test('dev user can update an existing user', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserForm::class, ['userId' => $this->testUser->id])
        ->set('name', 'Updated Name')
        ->set('email', 'updated@example.com')
        ->set('roles', [$this->adminRole->id])
        ->set('status', User::STATUS_ACTIVE)
        ->call('save');

    $component->assertHasNoErrors();

    $this->testUser->refresh();
    expect($this->testUser->name)->toBe('Updated Name');
    expect($this->testUser->email)->toBe('updated@example.com');
    expect($this->testUser->roles->contains($this->adminRole))->toBeTrue();
});

test('user update does not require password', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserForm::class, ['userId' => $this->testUser->id])
        ->set('name', 'Updated Name')
        ->set('email', 'test@example.com')
        ->set('password', '')
        ->set('password_confirmation', '')
        ->set('roles', [$this->userRole->id])
        ->call('save');

    $component->assertHasNoErrors();

    $this->testUser->refresh();
    expect($this->testUser->name)->toBe('Updated Name');
});

test('user update can change password', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserForm::class, ['userId' => $this->testUser->id])
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->set('password', 'NewPassword123!')
        ->set('password_confirmation', 'NewPassword123!')
        ->set('roles', [$this->userRole->id])
        ->call('save');

    $this->testUser->refresh();
    expect(Hash::check('NewPassword123!', $this->testUser->password))->toBeTrue();
});

test('user update logs activity', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserForm::class, ['userId' => $this->testUser->id])
        ->set('name', 'Updated Name')
        ->set('email', 'test@example.com')
        ->set('roles', [$this->userRole->id])
        ->call('save');

    $activity = UserActivity::where('user_id', $this->devUser->id)
        ->where('action', 'user.updated')
        ->latest()
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->description)->toContain('Updated user');
});

// ============================================
// BAN/UNBAN TESTS
// ============================================

test('dev user can ban a user', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserList::class)
        ->call('confirmBan', $this->testUser->id)
        ->set('banReason', 'Test ban reason')
        ->call('banUser');

    $this->testUser->refresh();
    expect($this->testUser->status)->toBe(User::STATUS_BANNED);
    expect($this->testUser->status_reason)->toBe('Test ban reason');
    expect($this->testUser->status_changed_by)->toBe($this->devUser->id);
});

test('dev user can unban a user', function () {
    // Ban the user first
    $this->testUser->update([
        'status' => User::STATUS_BANNED,
        'status_reason' => 'Test ban',
    ]);

    $this->actingAs($this->devUser);

    Livewire::test(UserList::class)
        ->call('unbanUser', $this->testUser->id);

    $this->testUser->refresh();
    expect($this->testUser->status)->toBe(User::STATUS_ACTIVE);
    expect($this->testUser->status_reason)->toBeNull();
});

test('cannot ban dev user', function () {
    $this->actingAs($this->devUser);

    // Create another dev user to try banning
    $otherDev = User::factory()->create();
    $otherDev->roles()->attach($this->devRole);

    $component = Livewire::test(UserList::class)
        ->call('confirmBan', $otherDev->id)
        ->call('banUser');

    $otherDev->refresh();
    expect($otherDev->status)->not->toBe(User::STATUS_BANNED);
});

test('ban logs activity', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserList::class)
        ->call('confirmBan', $this->testUser->id)
        ->set('banReason', 'Spam')
        ->call('banUser');

    $activity = UserActivity::where('user_id', $this->devUser->id)
        ->where('action', 'user.banned')
        ->latest()
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->description)->toContain('Banned user');
});

test('user can toggle status between active and inactive', function () {
    $this->actingAs($this->devUser);

    // Toggle to inactive
    Livewire::test(UserList::class)
        ->call('toggleStatus', $this->testUser->id);

    $this->testUser->refresh();
    expect($this->testUser->status)->toBe(User::STATUS_INACTIVE);

    // Toggle back to active
    Livewire::test(UserList::class)
        ->call('toggleStatus', $this->testUser->id);

    $this->testUser->refresh();
    expect($this->testUser->status)->toBe(User::STATUS_ACTIVE);
});

// ============================================
// DELETE TESTS
// ============================================

test('dev user can delete a user', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserList::class)
        ->call('confirmDelete', $this->testUser->id)
        ->call('deleteUser');

    expect(User::find($this->testUser->id))->toBeNull();
});

test('cannot delete dev user', function () {
    $this->actingAs($this->devUser);

    // Create another dev user to try deleting
    $otherDev = User::factory()->create();
    $otherDev->roles()->attach($this->devRole);

    $component = Livewire::test(UserList::class)
        ->call('confirmDelete', $otherDev->id)
        ->call('deleteUser');

    expect(User::find($otherDev->id))->not->toBeNull();
});

test('cannot delete self', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserList::class)
        ->call('confirmDelete', $this->devUser->id)
        ->call('deleteUser');

    expect(User::find($this->devUser->id))->not->toBeNull();
});

test('delete logs activity', function () {
    $this->actingAs($this->devUser);

    $userName = $this->testUser->name;

    Livewire::test(UserList::class)
        ->call('confirmDelete', $this->testUser->id)
        ->call('deleteUser');

    $activity = UserActivity::where('user_id', $this->devUser->id)
        ->where('action', 'user.deleted')
        ->latest()
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->description)->toContain('Deleted user');
});
