<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use VmEngine\Synapse\Dashboard\WidgetRegistry;
use VmEngine\SynAuth\Models\LoginAttempt;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Widgets\LastActivityWidget;
use VmEngine\SynAuth\Widgets\LastLoginsWidget;
use VmEngine\SynAuth\Widgets\UsersWidget;

uses(RefreshDatabase::class);

it('declares valid widgets on the central and home dashboards', function () {
    $module = json_decode((string) file_get_contents(__DIR__.'/../../module.json'), true);
    $registry = new WidgetRegistry;
    $registry->loadFromConfig(['auth' => $module]);

    expect(array_keys($registry->all()))->toBe(['auth.users', 'auth.last_logins', 'auth.last_activity'])
        ->and(count($registry->forDashboard('central')))->toBe(3)
        ->and(count($registry->forDashboard('home')))->toBe(3);
});

it('has en and id labels for every widget string', function (string $locale) {
    $keys = ['users', 'users_verified', 'last_logins', 'last_activity', 'no_logins', 'no_activity', 'success', 'failed'];
    $lines = require __DIR__."/../../lang/{$locale}/widgets.php";

    expect(array_keys($lines))->toEqualCanonicalizing($keys);
})->with(['en', 'id']);

it('counts regular users with a verified sublabel and ignores API users', function () {
    User::factory()->count(2)->create();
    User::factory()->unverified()->create();
    User::factory()->create(['is_api_user' => true]);

    $widget = (new UsersWidget)->define('auth', 'users');

    expect($widget->data())->toMatchArray([
        'value' => '3',
        'sublabel' => __('synauth::widgets.users_verified', ['count' => 2]),
    ]);
});

it('lists the 8 newest login attempts without N+1 queries', function () {
    $user = User::factory()->create(['name' => 'Alice']);
    LoginAttempt::factory()->count(10)->create(['user_id' => $user->id, 'attempted_at' => now()->subDay()]);
    LoginAttempt::factory()->create(['user_id' => null, 'email' => 'ghost@example.test', 'successful' => false, 'attempted_at' => now()]);

    DB::enableQueryLog();
    $rows = (new LastLoginsWidget)->rows();
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($rows)->toHaveCount(8)
        ->and($rows[0]['title'])->toBe('ghost@example.test')
        ->and($rows[0]['badge'])->toBe(__('synauth::widgets.failed'))
        ->and($rows[1]['title'])->toBe('Alice')
        ->and($queries)->toBeLessThanOrEqual(2);
});

it('lists the 8 newest activity entries with translated actions', function () {
    $user = User::factory()->create(['name' => 'Bob']);
    UserActivity::factory()->count(9)->forUser($user->id)->withAction('login')->create();

    DB::enableQueryLog();
    $rows = (new LastActivityWidget)->rows();
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($rows)->toHaveCount(8)
        ->and($rows[0]['title'])->toBe(UserActivity::label('actions', 'login'))
        ->and($rows[0]['subtitle'])->toContain('Bob')
        ->and($queries)->toBeLessThanOrEqual(2);
});

it('shows empty text when there are no rows', function () {
    expect((new LastLoginsWidget)->rows())->toBe([])
        ->and((new LastActivityWidget)->rows())->toBe([]);
});
