<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Http\Middleware;

use Illuminate\Support\Facades\Auth;
use VmEngine\SynAuth\Models\User;

class Permission
{
    /**
     * Handle an incoming request.
     */
    public function handle($request, \Closure $next, $acl)
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            return response()
                ->redirectToRoute(backend_route(config('synapps.auth.routes.after_login'), nameOnly: true), ['msg' => 'unknown_user'])
                ->with('error', __('auth::users.messages.permission_denied'));
        }

        $permissions = explode('|', $acl);

        foreach ($permissions as $permission) {
            if ($user->can($permission)) {
                return $next($request);
            }
        }

        return response()
            ->redirectToRoute(backend_route(config('synapps.auth.routes.after_login'), nameOnly: true))
            ->with('error', __('auth::users.messages.permission_denied'));
    }
}
