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
                ->redirectToRoute(config('synapps.auth.routes.after_login'), ['msg' => 'unknown_user'])
                ->with('error', __('auth::users.messages.permission_denied'));
        }

        $permissions = explode('|', $acl);

        $pass = true;
        foreach ($permissions as $permission) {
            if ($user->can($permission)) {
                $pass = false;
            }
        }
        if ($pass) {
            return response()
                ->redirectToRoute(config('synapps.auth.routes.after_login'), ['msg' => $permission.':'.((int) $user->can($permission))])
                ->with('error', __('auth::users.messages.permission_denied'));
        }

        return $next($request);
    }
}
