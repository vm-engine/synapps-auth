<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Backend\BlockedLoginsList;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

it('falls back to a safe sort field instead of using an unrecognized sortField value', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    // paginate() skips the main SELECT entirely when the count is 0, so at least
    // one row matching the base filter (blocked or has failed attempts) is required.
    User::factory()->create(['failed_login_attempts' => 1]);

    DB::enableQueryLog();

    $component = Livewire::test(BlockedLoginsList::class)
        ->set('sortField', 'id`) UNION SELECT password,2,3 FROM users-- -');

    $component->users;

    $usersQuery = collect(DB::getQueryLog())
        ->pluck('query')
        ->last(fn (string $query) => str_contains($query, 'from "users"') && str_contains($query, 'order by'));

    expect($usersQuery)->toContain('order by "id" desc')
        ->and($usersQuery)->not->toContain('UNION SELECT');
});

it('still applies the blocked_until special-case ordering after validation', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $blockedUser = User::factory()->create([
        'blocked_until' => now()->addHour(),
        'failed_login_attempts' => 3,
    ]);

    $component = Livewire::test(BlockedLoginsList::class)
        ->set('sortField', 'blocked_until');

    $ids = $component->users->pluck('id')->all();

    expect($ids)->toContain($blockedUser->id);
});
