<?php

namespace VmEngine\SynAuth\Http\Middleware;

use Illuminate\Support\Facades\Auth;
use VmEngine\SynAuth\Models\User;

class HasRole
{
    /**
     * Handle an incoming request.
     */
    public function handle($request, \Closure $next, $roles)
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            return response()
                ->redirectToRoute(backend_route(config('synapps.auth.routes.after_login'), nameOnly: true))
                ->with('error', __('auth::users.messages.permission_denied'));
        }

        $rolesArray = explode('|', $roles);

        $pass = false;
        foreach ($rolesArray as $role) {
            if ($user->hasRole($role)) {
                $pass = true;
            }
        }
        if (! $pass) {
            return response()
                ->redirectToRoute(backend_route(config('synapps.auth.routes.after_login'), nameOnly: true))
                ->with('error', __('auth::users.messages.permission_denied'));
        }

        return $next($request);
    }
}
