<?php

namespace VmEngine\SynAuth\Http\Middleware;

class Permission
{
    /**
     * Handle an incoming request.
     */
    public function handle($request, \Closure $next, $acl)
    {
        $user = auth()->user();

        if (! $user) {
            return response()
                ->redirectToRoute(config('synapps.auth.routes.after_login'))
                ->with('error', __('auth::users.messages.permission_denied'));
        }

        $permissions = explode('|', $acl);

        foreach ($permissions as $permission) {
            if (! $user->can($permission)) {
                return response()
                    ->redirectToRoute(config('synapps.auth.routes.after_login'))
                    ->with('error', __('auth::users.messages.permission_denied'));
            }
        }

        return $next($request);
    }
}
