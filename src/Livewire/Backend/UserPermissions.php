<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Backend;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\AuthService;
use VmEngine\SynAuth\Services\UserPermissionService;

class UserPermissions extends Component
{
    public User $targetUser;

    /** @var array<string, array{type: string, expires_at: string|null, create: bool, read: bool, update: bool, delete: bool}> */
    public array $permissions = [];

    /** @var array<string, mixed> */
    public array $moduleAcl = [];

    public function mount(int $userId, UserPermissionService $userPermissionService, AuthService $authService): void
    {
        $target = User::findOrFail($userId);

        /** @var User $actor */
        $actor = Auth::user();
        if (! $userPermissionService->canEditPermissions($actor, $target)) {
            session()->flash('error', __('synauth::user_permissions.messages.no_permission'));
            $this->redirectRoute(backend_route('auth.users.index', nameOnly: true), navigate: true);

            return;
        }

        $this->targetUser = $target;
        $this->moduleAcl = $authService->loadModuleAcl();
        $this->loadPermissions($userPermissionService);
    }

    protected function loadPermissions(UserPermissionService $userPermissionService): void
    {
        foreach ($userPermissionService->getPermissionsForUser($this->targetUser) as $permission) {
            $key = $permission->sub_feature_slug
                ? "{$permission->module_slug}.{$permission->feature_slug}.{$permission->sub_feature_slug}"
                : "{$permission->module_slug}.{$permission->feature_slug}";

            $this->permissions[$key] = [
                'type' => $permission->type->value,
                'expires_at' => $permission->expires_at?->toDateTimeString(),
                'create' => $permission->can_create,
                'read' => $permission->can_read,
                'update' => $permission->can_update,
                'delete' => $permission->can_delete,
            ];
        }
    }

    /**
     * @param  array<string, array{type: string, expires_at: string|null, create: bool, read: bool, update: bool, delete: bool}>|null  $permissions
     */
    public function save(UserPermissionService $userPermissionService, ?array $permissions = null): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        if (! $userPermissionService->canEditPermissions($actor, $this->targetUser)) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::user_permissions.messages.no_permission'),
            ]);

            return;
        }

        $permissions = $permissions ?? $this->permissions;
        $this->permissions = $permissions;

        $userPermissionService->syncPermissions($actor, $this->targetUser, $permissions);

        session()->flash('success', __('synauth::user_permissions.messages.updated', ['name' => $this->targetUser->name]));

        $this->redirectRoute(backend_route('auth.users.index', nameOnly: true), navigate: true);
    }

    public function cancel(): void
    {
        $this->redirectRoute(backend_route('auth.users.index', nameOnly: true), navigate: true);
    }

    public function render(): View
    {
        return view('synauth::livewire.backend.user-permissions')
            ->title(page_title(__('synauth::user_permissions.title', ['name' => $this->targetUser->name])));
    }
}
