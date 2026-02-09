<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Backend;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Livewire\Component;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Services\AuthService;
use VmEngine\SynAuth\Services\RoleService;

class RolePermissions extends Component
{
    public Role $role;

    public array $permissions = [];

    public array $moduleAcl = [];

    private $authService;

    public function mount(Role $role, RoleService $roleService, AuthService $authService): void
    {
        $this->authService = $authService;

        // Check permission
        if (! $roleService->canEdit(Auth::user(), $role)) {
            session()->flash('error', __('synauth::roles.messages.no_permission_permissions'));
            $this->redirectRoute(backend_route('auth.roles.index', nameOnly: true), navigate: true);
        }

        $this->role = $role;

        // Load compiled ACL from all modules
        $this->loadModuleAcl();

        // Load existing permissions
        $this->loadRolePermissions();
    }

    protected function loadModuleAcl(): void
    {
        $this->moduleAcl = $this->authService->loadModuleAcl();
    }

    protected function loadAclFromModules(): array
    {
        $acl = [];
        $modulePaths = config('synapse.module_path.general', []);

        foreach ($modulePaths as $moduleId => $modulePath) {
            $moduleJsonPath = rtrim($modulePath, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'module.json';

            if (File::exists($moduleJsonPath)) {
                $moduleData = json_decode(File::get($moduleJsonPath), true);

                if (isset($moduleData['acl']) && is_array($moduleData['acl'])) {
                    $acl[$moduleId] = $moduleData['acl'];
                }
            }
        }

        return $acl;
    }

    protected function loadRolePermissions(): void
    {
        $existingPermissions = $this->role->permissions()->get();

        foreach ($existingPermissions as $permission) {
            $key = $this->getPermissionKey(
                $permission->module_slug,
                $permission->feature_slug,
                $permission->sub_feature_slug
            );

            $this->permissions[$key] = [
                'create' => $permission->can_create,
                'read' => $permission->can_read,
                'update' => $permission->can_update,
                'delete' => $permission->can_delete,
            ];
        }
    }

    protected function getPermissionKey(string $module, string $feature, ?string $subFeature = null): string
    {
        return $subFeature
            ? "{$module}.{$feature}.{$subFeature}"
            : "{$module}.{$feature}";
    }

    public function save(): void
    {
        try {
            // Delete all existing permissions for this role
            $this->role->permissions()->delete();

            // Create new permissions
            foreach ($this->permissions as $key => $actions) {
                $parts = explode('.', $key);
                $module = $parts[0];
                $feature = $parts[1];
                $subFeature = $parts[2] ?? null;

                // Only save if at least one action is enabled
                if ($actions['create'] || $actions['read'] || $actions['update'] || $actions['delete']) {
                    RolePermission::create([
                        'role_id' => $this->role->id,
                        'module_slug' => $module,
                        'feature_slug' => $feature,
                        'sub_feature_slug' => $subFeature,
                        'can_create' => $actions['create'],
                        'can_read' => $actions['read'],
                        'can_update' => $actions['update'],
                        'can_delete' => $actions['delete'],
                    ]);
                }
            }

            session()->flash('success', __('synauth::roles.messages.permissions_updated', ['name' => $this->role->name]));

            $this->redirectRoute(backend_route('auth.roles.index', nameOnly: true), navigate: true);
        } catch (\Exception $e) {
            session()->flash('error', __('synauth::roles.messages.error'));
        }
    }

    public function cancel(): void
    {
        $this->redirectRoute(backend_route('auth.roles.index', nameOnly: true), navigate: true);
    }

    public function render()
    {
        return view('synauth::livewire.backend.role-permissions', [
            'userCount' => $this->role->users()->count(),
        ])->title(page_title(__('synauth::roles.permissions_title', ['name' => $this->role->name])));
    }
}
