<?php

declare(strict_types=1);

use VmEngine\SynAuth\Models\User;

if (! function_exists('auth_user')) {
    /**
     * Get the currently authenticated user.
     */
    function auth_user(): ?User
    {
        return auth()->user();
    }
}

if (! function_exists('has_permission')) {
    /**
     * Check if the authenticated user has a specific permission.
     *
     * @param  string  $permission  Permission in format 'module.feature' or 'module.feature.sub_feature'
     * @param  string  $action  Action to check (create, read, update, delete)
     */
    function has_permission(string $permission, string $action = 'read'): bool
    {
        if (! auth()->check()) {
            return false;
        }

        $user = auth()->user();

        // Dev users (level 0) have all permissions
        if ($user->isDev()) {
            return true;
        }

        // Parse permission string
        $parts = explode('.', $permission);
        $module = $parts[0] ?? null;
        $feature = $parts[1] ?? null;
        $subFeature = $parts[2] ?? null;

        if (! $module || ! $feature) {
            return false;
        }

        // Check user's roles for this permission
        foreach ($user->roles as $role) {
            $permissions = $role->permissions()
                ->where('module_slug', $module)
                ->where('feature_slug', $feature);

            if ($subFeature) {
                $permissions->where('sub_feature_slug', $subFeature);
            } else {
                $permissions->whereNull('sub_feature_slug');
            }

            $permission = $permissions->first();

            if ($permission) {
                // Check the specific action
                $actionColumn = 'can_'.strtolower($action);
                if (isset($permission->{$actionColumn}) && $permission->{$actionColumn}) {
                    return true;
                }
            }
        }

        return false;
    }
}

if (! function_exists('has_role')) {
    /**
     * Check if the authenticated user has a specific role.
     *
     * @param  string|int  $role  Role slug or ID
     */
    function has_role(string|int $role): bool
    {
        if (! auth()->check()) {
            return false;
        }

        $user = auth()->user();

        if (is_int($role)) {
            return $user->roles->contains('id', $role);
        }

        return $user->roles->contains('slug', $role);
    }
}

if (! function_exists('is_dev')) {
    /**
     * Check if the authenticated user is a dev/superuser (role level 0).
     */
    function is_dev(): bool
    {
        if (! auth()->check()) {
            return false;
        }

        return auth()->user()->isDev();
    }
}

if (! function_exists('is_admin')) {
    /**
     * Check if the authenticated user has the admin role.
     */
    function is_admin(): bool
    {
        return has_role('admin');
    }
}

if (! function_exists('user_can')) {
    /**
     * Alias for has_permission() - more Laravel-like syntax.
     *
     * @param  string  $permission  Permission in format 'module.feature'
     * @param  string  $action  Action to check (create, read, update, delete)
     */
    function user_can(string $permission, string $action = 'read'): bool
    {
        return has_permission($permission, $action);
    }
}
