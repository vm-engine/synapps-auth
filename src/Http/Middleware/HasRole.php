<?php

namespace VmEngine\SynAuth\Http\Middleware;

class HasRole
{
    /**
     * Handle an incoming request.
     */
    public function handle($request, \Closure $next, $roles)
    {
        $user = auth()->user();

        if (! $user) {
            return response()
                ->redirectToRoute(config('synapps.auth.routes.after_login'))
                ->with('error', __('auth::users.messages.permission_denied'));
        }

        $rolesArray = explode('|', $roles);

        foreach ($rolesArray as $role) {
            if (! $user->hasRole($role)) {
                return response()
                    ->redirectToRoute(config('synapps.auth.routes.after_login'))
                    ->with('error', __('auth::users.messages.permission_denied'));
            }
        }

        return $next($request);
    }
}
