<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Backend;

use Livewire\Component;
use VmEngine\Synapse\Services\Helper\Breadcrumbs;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Services\RoleService;

class RoleList extends Component
{
    public string $search = '';

    public ?int $roleToDelete = null;

    protected $queryString = ['search'];

    public function mount(RoleService $roleService): void
    {
        // Check permission
        if (! $roleService->canManage(auth()->user())) {
            session()->flash('error', __('synauth::roles.messages.no_permission_manage'));
            $this->redirectRoute('backend.auth.roles.index', navigate: true);
        }
    }

    public function confirmDelete(int $roleId): void
    {
        $this->roleToDelete = $roleId;
    }

    public function cancelDelete(): void
    {
        $this->roleToDelete = null;
    }

    public function deleteRole(RoleService $roleService): void
    {
        if (! $this->roleToDelete) {
            session()->flash('error', __('synauth::roles.messages.error'));

            return;
        }

        $role = Role::find($this->roleToDelete);

        if (! $role) {
            session()->flash('error', __('synauth::roles.errors.role_not_found'));
            $this->roleToDelete = null;

            return;
        }

        $result = $roleService->delete($role);

        if ($result['success']) {
            session()->flash('success', __('synauth::roles.messages.deleted', ['name' => $role->name]));
            $this->roleToDelete = null;
        } else {
            session()->flash('error', $result['message']);
        }
    }

    public function render(RoleService $roleService)
    {
        $roles = empty($this->search)
            ? $roleService->getRoleList()
            : $roleService->searchRoles($this->search);

        $statistics = $roleService->getStatistics();

        synav()->setActiveMenu('auth.roles');

        $breadcrumbs = Breadcrumbs::make(
            label: __('auth::menu.be.auth'),
            icon: 'fa-solid fa-users-gear',
        )->add(
            label: __('auth::menu.be.roles'),
            icon: 'fa-solid fa-user-group',
        );

        return view('synauth::livewire.backend.role-list', [
            'roles' => $roles,
            'statistics' => $statistics,
            'breadcrumbs' => $breadcrumbs,
        ]);
    }
}
