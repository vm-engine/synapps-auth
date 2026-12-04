<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Livewire\Livewire;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Traits\GuardsBackendPermission;

uses(RefreshDatabase::class);

/**
 * A named component: Livewire's finder cannot resolve an anonymous class (its name holds a null byte).
 * `$mode` picks guardPermission() (denies with a redirect) or guardAction() (denies without one).
 */
class GuardsBackendPermissionProbe extends Component
{
    use GuardsBackendPermission;

    public bool $granted = true;

    public string $mode = 'permission';

    public function checkGuard(): void
    {
        $this->granted = $this->mode === 'action'
            ? $this->guardAction('anything.at.all')
            : $this->guardPermission('anything.at.all');
    }

    public function render(): string
    {
        return '<div></div>';
    }
}

it('denies, dispatches a notify toast, and redirects to the dashboard when the permission is missing', function () {

    $component = Livewire::test(GuardsBackendPermissionProbe::class, ['granted' => true, 'mode' => 'permission'])->call('checkGuard');

    expect($component->get('granted'))->toBeFalse();
    $component->assertRedirect(backend_route('home.dashboard'));
    $component->assertDispatched(
        'notify',
        variant: 'danger',
        title: __('synauth::auth.permission_denied_title'),
        message: __('synauth::auth.permission_denied'),
    );
});

it('returns true and does not redirect or dispatch a toast when the permission is granted', function () {
    $user = User::factory()->has(Role::factory()->dev())->create();

    $component = Livewire::actingAs($user)
        ->test(GuardsBackendPermissionProbe::class, ['granted' => false, 'mode' => 'permission'])
        ->call('checkGuard');

    expect($component->get('granted'))->toBeTrue();
    $component->assertNotDispatched('notify');
    $component->assertNoRedirect();
});

it('guardAction denies with a notify toast but does NOT redirect when the permission is missing', function () {

    $component = Livewire::test(GuardsBackendPermissionProbe::class, ['granted' => true, 'mode' => 'action'])->call('checkGuard');

    expect($component->get('granted'))->toBeFalse();
    $component->assertNoRedirect();
    $component->assertDispatched(
        'notify',
        variant: 'danger',
        title: __('synauth::auth.permission_denied_title'),
        message: __('synauth::auth.permission_denied'),
    );
});

it('guardAction returns true and does not dispatch a toast when the permission is granted', function () {
    $user = User::factory()->has(Role::factory()->dev())->create();

    $component = Livewire::actingAs($user)
        ->test(GuardsBackendPermissionProbe::class, ['granted' => false, 'mode' => 'action'])
        ->call('checkGuard');

    expect($component->get('granted'))->toBeTrue();
    $component->assertNotDispatched('notify');
    $component->assertNoRedirect();
});
